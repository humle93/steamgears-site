#!/usr/bin/env python3
"""SEO-audit og udførelsesværktøj for GSC-vækstplanen (steamgears.eu).

Modes:
  --audit      Læser alle publicerede indlæg og sider over offentlig WP REST (ingen auth)
               og tjekker site_logo/site_icon, alt-tekster, interne links, featured_media,
               ordtal, FAQ-dækning og de tre GSC-prioritetssider (#15, #1361, #798).
  --dry-run    Viser præcis hvilke ændringer der vil blive lagt på via novamira.
  --apply      Preflight, privat backup, ændringer via Novamira og verificeret WordPress-readback.
  --selftest   Kører offline enhedstests for parser, værn og plan-validering.
"""

from __future__ import annotations

import argparse
import base64
import copy
from datetime import datetime
import hashlib
import html
from html.parser import HTMLParser
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile
import urllib.error
import urllib.parse
import urllib.request
from typing import Any
from zoneinfo import ZoneInfo

SITE_URL = "https://steamgears.eu"
USER_AGENT = "SteamgearsSEOAudit/1.0"
ROOT = Path(__file__).resolve().parent.parent
DEFAULT_PLAN = ROOT / "data/seo-growth-plan.json"
META_KEYS = ("rank_math_title", "rank_math_description", "rank_math_canonical_url")

FAQ_HEADING_RE = re.compile(r"(?i)frequently asked|>\s*faq\b")

class SEOError(RuntimeError):
    """En kontrolleret fejl, der aldrig må meldes som en vellykket udrulning."""


class ContentParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.images: list[dict[str, str | None]] = []
        self.links: list[str] = []
        self.headings: list[str] = []
        self.heading_tag: str | None = None
        self.heading_text: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        values = dict(attrs)
        if tag == "img":
            self.images.append(values)
        if tag == "a" and values.get("href"):
            self.links.append(str(values["href"]))
        if tag in ("h2", "h3", "h4"):
            self.heading_tag, self.heading_text = tag, []

    def handle_data(self, data: str) -> None:
        if self.heading_tag:
            self.heading_text.append(data)

    def handle_endtag(self, tag: str) -> None:
        if tag == self.heading_tag:
            self.headings.append("".join(self.heading_text).strip())
            self.heading_tag = None


def parse_content(value: str) -> ContentParser:
    parser = ContentParser()
    parser.feed(value)
    return parser


def http_get_json(url: str, timeout: int = 20) -> tuple[Any, dict[str, str]]:
    req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        headers = {k.lower(): v for k, v in resp.headers.items()}
        return json.loads(resp.read().decode("utf-8")), headers


def fetch_paginated(endpoint: str, fields: str) -> list[dict[str, Any]]:
    items: list[dict[str, Any]] = []
    page = 1
    while True:
        url = f"{SITE_URL}/wp-json/wp/v2/{endpoint}?per_page=100&page={page}&_fields={fields}"
        data, headers = http_get_json(url)
        if not data:
            break
        items.extend(data)
        total_pages = int(headers.get("x-wp-totalpages", "1"))
        if page >= total_pages:
            break
        page += 1
    return items


def count_missing_alt(html_str: str) -> tuple[int, int]:
    imgs = parse_content(html_str).images
    # alt="" er gyldig for dekorative billeder; det kræver visuel vurdering.
    missing = [im for im in imgs if "alt" not in im or im["alt"] is None]
    return len(missing), len(imgs)


def word_count(html_str: str) -> int:
    cleaned = re.sub(r"<(script|style)[^>]*>.*?</\1>", " ", html_str, flags=re.S | re.I)
    text = re.sub(r"<[^>]+>", " ", cleaned)
    return len(html.unescape(text).split())


def internal_path(href: str, base: str = SITE_URL + "/") -> str | None:
    url = urllib.parse.urlsplit(urllib.parse.urljoin(base, href))
    if url.scheme not in ("http", "https") or url.hostname != "steamgears.eu":
        return None
    path = url.path or "/"
    return path if path.endswith("/") else path + "/"


def analyze_site(
    root_meta: dict[str, Any],
    posts: list[dict[str, Any]],
    pages: list[dict[str, Any]],
    categories: list[dict[str, Any]],
) -> dict[str, Any]:
    all_items = [("post", p) for p in posts] + [("page", p) for p in pages]
    known_paths = {"/", "/journal/", "/feed/", "/sitemap_index.xml"}
    for _, it in all_items:
        p = re.sub(r"^https?://steamgears\.eu", "", it.get("link", ""))
        if p:
            known_paths.add(p if p.endswith("/") else p + "/")
    for c in categories:
        p = re.sub(r"^https?://steamgears\.eu", "", c.get("link", ""))
        if p:
            known_paths.add(p if p.endswith("/") else p + "/")

    legacy_links: list[dict[str, Any]] = []
    missing_alt: list[dict[str, Any]] = []
    unresolved_internal: dict[str, list[str]] = {}
    empty_alt: list[dict[str, Any]] = []
    no_featured: list[dict[str, Any]] = []
    short_posts: list[dict[str, Any]] = []
    no_faq_guides: list[dict[str, Any]] = []

    for kind, it in all_items:
        content = it.get("content", {}).get("rendered", "")
        slug = it.get("slug", "")
        iid = it.get("id")

        parsed = parse_content(content)
        paths = {path for href in parsed.links
                 if (path := internal_path(href, it.get("link", SITE_URL + "/"))) is not None}
        bad_wc = sorted(path for path in paths if re.match(
            r"^/(?:product|product-category|cart|checkout|my-account|shop)(?:/|$)", path))
        if bad_wc:
            legacy_links.append({"type": kind, "id": iid, "slug": slug, "targets": bad_wc})

        miss, total = count_missing_alt(content)
        if miss:
            missing_alt.append({"type": kind, "id": iid, "slug": slug, "missing": miss, "total": total})
        empty = sum(1 for image in parsed.images if image.get("alt") == "")
        if empty:
            empty_alt.append({"type": kind, "id": iid, "slug": slug, "empty": empty})

        for path in paths:
            if path.startswith(("/wp-content/", "/wp-admin/", "/tag/", "/go/")):
                continue
            if path not in known_paths:
                unresolved_internal.setdefault(path, []).append(f"{kind}#{iid}({slug})")

        if kind == "post":
            if not it.get("featured_media"):
                no_featured.append({"id": iid, "slug": slug})
            wc = word_count(content)
            if wc < 600:
                short_posts.append({"id": iid, "slug": slug, "words": wc})
            if not slug.endswith("-short-story") and not FAQ_HEADING_RE.search(content):
                no_faq_guides.append({"id": iid, "slug": slug})

    return {
        "site_logo": root_meta.get("site_logo", 0),
        "site_icon": root_meta.get("site_icon", 0),
        "published_posts": len(posts),
        "published_pages": len(pages),
        "legacy_shop_links": legacy_links,
        "missing_alt": missing_alt,
        "empty_alt_for_visual_review": empty_alt,
        "unresolved_internal_links": unresolved_internal,
        "posts_without_featured_media": no_featured,
        "short_posts_under_600": short_posts,
        "guides_without_faq": no_faq_guides,
    }


def validate_plan(plan: dict[str, Any]) -> list[str]:
    errors: list[str] = []
    if not isinstance(plan, dict):
        return ["Planen skal være et JSON-objekt"]
    if plan.get("schema_version") != 1 or plan.get("site_url") != SITE_URL:
        errors.append("Planen kræver schema_version=1 og det præcise Steamgears-site")
    status = plan.get("status")
    if status is not None and status not in ("draft", "active"):
        errors.append("Planens status skal være 'draft' eller 'active'")
    logo = plan.get("logo")
    if not isinstance(logo, dict) or type(logo.get("media_id")) is not int or logo["media_id"] <= 0:
        errors.append("Logo kræver et positivt media_id")
    elif urllib.parse.urlsplit(str(logo.get("url", ""))).netloc != "steamgears.eu":
        errors.append("Logo-URL skal tilhøre steamgears.eu")
    if isinstance(logo, dict):
        for key in ("min_width", "min_height"):
            if type(logo.get(key)) is not int or logo[key] < 112:
                errors.append(f"Logo {key} skal være mindst 112")
    expectations = plan.get("schema_expectations")
    if expectations is not None:
        if not isinstance(expectations, dict):
            errors.append("schema_expectations skal være et objekt")
        else:
            allowed_schema = {"organization_id", "organization_definitions", "website_id",
                              "website_definitions", "forbidden_organization_ids"}
            if set(expectations) - allowed_schema:
                errors.append("schema_expectations har ukendte felter")
            for key in ("organization_id", "website_id"):
                value = expectations.get(key)
                parsed = urllib.parse.urlsplit(value) if isinstance(value, str) else None
                if (not isinstance(value, str) or parsed.scheme != "https"
                        or parsed.netloc != "steamgears.eu" or not parsed.fragment):
                    errors.append(f"schema_expectations.{key} skal være en HTTPS-adresse på steamgears.eu med #-id")
            for key in ("organization_definitions", "website_definitions"):
                if type(expectations.get(key)) is not int or expectations[key] < 1:
                    errors.append(f"schema_expectations.{key} skal være et positivt heltal")
            forbidden = expectations.get("forbidden_organization_ids", [])
            if (not isinstance(forbidden, list)
                    or any(not isinstance(item, str) or not item for item in forbidden)):
                errors.append("schema_expectations.forbidden_organization_ids skal være en liste af tekst")
    posts = plan.get("posts")
    if not isinstance(posts, list) or not posts:
        return errors + ["Planen skal indeholde indlæg"]
    seen: set[int] = set()
    allowed = {
        "id", "slug", "post_title", "rank_math_title", "rank_math_description",
        "expected_numbered_headings", "content_replacements", "content_append",
    }
    for p in posts:
        if not isinstance(p, dict):
            errors.append("Hvert indlæg skal være et objekt")
            continue
        pid = p.get("id")
        if type(pid) is not int or pid <= 0 or pid in seen:
            errors.append("Ugyldigt eller gentaget post-id")
        else:
            seen.add(pid)
        if not isinstance(p.get("slug"), str) or not re.fullmatch(r"[a-z0-9-]+", p["slug"]):
            errors.append(f"post#{pid}: ugyldig slug")
        if set(p) - allowed:
            errors.append(f"post#{pid}: ukendte eller forbudte skrivefelter")
        for key in ("post_title", "rank_math_title"):
            value = p.get(key)
            if value is not None and (not isinstance(value, str) or not value.strip() or len(value) > 60):
                errors.append(f"post#{pid}: {key} skal være 1–60 tegn")
        desc = p.get("rank_math_description")
        if desc is not None and (not isinstance(desc, str) or not 120 <= len(desc) <= 155):
            errors.append(f"post#{pid}: rank_math_description skal være 120–155 tegn")
        count = p.get("expected_numbered_headings")
        if count is not None and (type(count) is not int or count < 1):
            errors.append(f"post#{pid}: ugyldigt antal nummererede overskrifter")
        if type(count) is int and count > 0:
            for key in ("post_title", "rank_math_title"):
                value = p.get(key)
                if isinstance(value, str):
                    promises = [int(n) for n in re.findall(r"\b([1-9]\d{0,2})\b", value)]
                    if promises and promises != [count]:
                        errors.append(f"post#{pid}: {key} lover et andet antal end indholdet")
        replacements = p.get("content_replacements", [])
        if not isinstance(replacements, list):
            errors.append(f"post#{pid}: content_replacements skal være en liste")
        else:
            for replacement in replacements:
                if (not isinstance(replacement, (list, tuple)) or len(replacement) not in (2, 3)
                        or not isinstance(replacement[0], str) or not replacement[0]
                        or not isinstance(replacement[1], str)
                        or (len(replacement) == 3 and (
                            type(replacement[2]) is not int or replacement[2] < 1))):
                    errors.append(f"post#{pid}: ugyldig teksterstatning")
        append = p.get("content_append")
        if append is not None and (
            not isinstance(append, dict)
            or append.get("marker") != f"<!-- sg-seo-growth-19:{p.get('slug')} -->"
            or not isinstance(append.get("html"), str) or not append["html"].strip()
            or re.search(r"<script\b", append.get("html", ""), re.I)
        ):
            errors.append(f"post#{pid}: tilføjelse kræver unik markør og HTML uden script/schema")
    return errors


def load_plan(path: Path = DEFAULT_PLAN, require_active: bool = False) -> dict[str, Any]:
    plan = json.loads(path.read_text(encoding="utf-8"))
    errors = validate_plan(plan)
    if require_active and isinstance(plan, dict) and plan.get("status") == "draft":
        errors.append("Planen har status draft; --apply kræver status active")
    if errors:
        raise SEOError("; ".join(errors))
    return plan


def find_novamira() -> str | None:
    for cand in (
        shutil.which("novamira"), os.path.expanduser("~/.local/bin/novamira"),
        "/opt/nvm/current/bin/novamira",
    ):
        if cand and os.path.isfile(cand) and os.access(cand, os.X_OK):
            return cand
    return None


def unwrap_response(value: Any) -> Any:
    """Læs de dokumenterede CLI/MCP-indpakninger og afvis alle fejlflag."""
    if isinstance(value, str):
        try:
            return unwrap_response(json.loads(value))
        except json.JSONDecodeError as exc:
            raise SEOError("Novamira svarede med tekst i stedet for JSON") from exc
    if not isinstance(value, dict):
        raise SEOError("Uventet Novamira-svar")
    if (value.get("ok") is False or value.get("success") is False
            or value.get("isError") is True
            or ("exit_code" in value and value["exit_code"] != 0)
            or value.get("error")):
        # Et serversvar kan indeholde credentials. Skriv kun fejlkoden.
        error = value.get("error")
        code = error.get("code", "remote_error") if isinstance(error, dict) else "remote_error"
        raise SEOError(f"Novamira afviste kaldet ({code})")
    if "return_value" in value:
        result = value["return_value"]
        if not isinstance(result, dict):
            raise SEOError("PHP-kaldet returnerede ikke et objekt")
        return unwrap_response(result)
    if "data" in value:
        return unwrap_response(value["data"])
    if "result" in value:
        return unwrap_response(value["result"])
    if "structuredContent" in value:
        return unwrap_response(value["structuredContent"])
    if "content" in value and isinstance(value["content"], list):
        blocks = [b.get("text") for b in value["content"]
                  if isinstance(b, dict) and b.get("type") == "text"]
        if len(blocks) != 1:
            raise SEOError("MCP-svaret har ikke én entydig JSON-tekst")
        return unwrap_response(blocks[0])
    return value


class Novamira:
    """Ingen shell, ingen tokens i argv/log og ingen automatisk gentagelse af writes."""

    def __init__(self, executable: str, timeout: int = 60):
        self.executable, self.timeout = executable, timeout

    def execute(self, php: str) -> dict[str, Any]:
        # Privat, kortlivet payload: raw post_content kan indeholde upublicerede edits.
        with tempfile.TemporaryDirectory(prefix="steamgears-seo-") as directory:
            payload = Path(directory) / "input.json"
            payload.write_text(json.dumps({"code": php}), encoding="utf-8")
            payload.chmod(0o600)
            try:
                result = subprocess.run(
                    [self.executable, "--site", "steamgears.eu", "--json", "--yes",
                     "run", "novamira/execute-php", "--input", "@" + str(payload)],
                    capture_output=True, text=True, timeout=self.timeout, check=False,
                )
            except subprocess.TimeoutExpired as exc:
                raise SEOError("Novamira timeout; udfaldet er ukendt, kontrollér readback før genkørsel") from exc
        if result.returncode:
            raise SEOError(f"Novamira-processen fejlede (exit {result.returncode})")
        try:
            value = json.loads(result.stdout)
        except json.JSONDecodeError as exc:
            raise SEOError("Novamira returnerede ikke gyldig JSON") from exc
        return unwrap_response(value)


def php_json(value: Any) -> str:
    encoded = base64.b64encode(json.dumps(value, ensure_ascii=False).encode("utf-8")).decode("ascii")
    return f"json_decode(base64_decode('{encoded}'), true)"


# Det er kun disse ikke-hemmelige felter, der læses og gemmes.
SNAPSHOT_PHP = r"""
$collect = function($plan) {
    if (!current_user_can('manage_options')) {
        throw new RuntimeException('seo_growth_manage_options_required');
    }
    $titles = get_option('rank-math-options-titles', array());
    if (!is_array($titles)) {
        throw new RuntimeException('seo_growth_invalid_rank_math_titles');
    }
    $posts = array();
    foreach ($plan['posts'] as $target) {
        $p = get_post((int)$target['id']);
        if (!$p || !current_user_can('edit_post', $p->ID)) {
            throw new RuntimeException('seo_growth_post_unavailable');
        }
        $meta = array();
        foreach (array('rank_math_title','rank_math_description','rank_math_canonical_url') as $key) {
            $meta[$key] = array(
                'exists' => metadata_exists('post', $p->ID, $key),
                'value' => get_post_meta($p->ID, $key, true),
            );
        }
        $posts[] = array(
            'id' => (int)$p->ID, 'slug' => $p->post_name,
            'status' => $p->post_status, 'type' => $p->post_type,
            'title' => $p->post_title, 'content' => $p->post_content,
            'modified_gmt' => $p->post_modified_gmt,
            'permalink' => get_permalink($p->ID), 'meta' => $meta,
        );
    }
    $media_id = (int)$plan['logo']['media_id'];
    $media = get_post($media_id);
    $dimensions = wp_get_attachment_metadata($media_id);
    return array(
        'site_url' => untrailingslashit(home_url('/')),
        'rank_math_active' => defined('RANK_MATH_VERSION'),
        'site_logo' => get_option('site_logo', 0),
        'site_icon' => get_option('site_icon', 0),
        'logo' => array(
            'url_exists' => array_key_exists('knowledgegraph_logo', $titles),
            'url' => $titles['knowledgegraph_logo'] ?? '',
            'id_exists' => array_key_exists('knowledgegraph_logo_id', $titles),
            'id' => $titles['knowledgegraph_logo_id'] ?? '',
        ),
        'media' => array(
            'id' => $media_id,
            'type' => $media ? $media->post_type : null,
            'mime' => $media ? $media->post_mime_type : null,
            'url' => wp_get_attachment_url($media_id),
            'width' => is_array($dimensions) ? (int)($dimensions['width'] ?? 0) : 0,
            'height' => is_array($dimensions) ? (int)($dimensions['height'] ?? 0) : 0,
        ),
        'posts' => $posts,
    );
};
"""


def snapshot_php(plan: dict[str, Any]) -> str:
    return SNAPSHOT_PHP + "\nreturn $collect(" + php_json(plan) + ");"


def updated_date() -> str:
    return datetime.now(ZoneInfo("Europe/Copenhagen")).strftime("%B %d, %Y").replace(" 0", " ")


def transform_content(raw: str, target: dict[str, Any], date_text: str) -> str:
    content = raw
    deferred_dates: list[tuple[str, str]] = []
    expected = target.get("expected_numbered_headings")
    if expected is not None:
        numbers = [
            int(match.group(1))
            for heading in parse_content(raw).headings
            if (match := re.match(r"^(\d+)[.)]\s+", heading))
        ]
        if numbers != list(range(1, expected + 1)):
            raise SEOError(f"post#{target['id']}: indholdet underbygger ikke {expected} nummererede idéer")
    for replacement in target.get("content_replacements", []):
        old, new = replacement[:2]
        expected_matches = replacement[2] if len(replacement) == 3 else 1
        if "{{updated_date}}" in new:
            deferred_dates.append((old, new))
            continue
        variants = {old, html.unescape(old)}
        matches = {(match.start(), match.end()) for variant in variants
                   for match in re.finditer(re.escape(variant), content)}
        if len(matches) == expected_matches:
            for start, end in sorted(matches, reverse=True):
                content = content[:start] + new + content[end:]
        elif not matches:
            if not new:
                # En tilsigtet sletning er allerede udført, når kilden er væk.
                continue
            replacement_matches = {
                (match.start(), match.end())
                for variant in {new, html.unescape(new)}
                for match in re.finditer(re.escape(variant), content)
            }
            if len(replacement_matches) == expected_matches:
                continue
            raise SEOError(f"post#{target['id']}: den nye tekst findes ikke i det forventede antal")
        else:
            raise SEOError(f"post#{target['id']}: forventet tekst er ændret eller tvetydig")
    append = target.get("content_append")
    if append:
        marker, section = append["marker"], append["html"].strip()
        if marker in content:
            if content.count(marker) != 1 or section not in content:
                raise SEOError(f"post#{target['id']}: eksisterende SEO-sektion afviger fra planen")
        else:
            content = content.rstrip() + f"\n\n<!-- wp:html -->\n{marker}\n{section}\n<!-- /wp:html -->\n"
    # En datolinje kan samtidig indeholde redaktionel tekst, der skal rettes.
    # Sammenlign resten uden selve datoen, så en ren datoændring ikke tæller.
    date_pattern = r"(?:January|February|March|April|May|June|July|August|September|October|November|December) \d{1,2}, \d{4}"
    has_material_date_edit = any(
        old in content and re.sub(date_pattern, "", old) != new.replace("{{updated_date}}", "")
        for old, new in deferred_dates
    )
    if content != raw or has_material_date_edit:
        for old, new in deferred_dates:
            replacement = new.replace("{{updated_date}}", date_text)
            if content.count(old) == 1:
                content = content.replace(old, replacement, 1)
            else:
                previous = re.escape(new).replace(re.escape("{{updated_date}}"), date_pattern)
                matches = list(re.finditer(previous, content))
                if len(matches) != 1:
                    raise SEOError(f"post#{target['id']}: datolinjen kan ikke opdateres entydigt")
                match = matches[0]
                content = content[:match.start()] + replacement + content[match.end():]
    return content


def build_changes(plan: dict[str, Any], before: dict[str, Any], date_text: str) -> dict[str, Any]:
    if before.get("site_url") != plan["site_url"] or before.get("rank_math_active") is not True:
        raise SEOError("Forkert site eller Rank Math er ikke aktiv")
    posts = before.get("posts")
    if not isinstance(posts, list) or len(posts) != len(plan["posts"]):
        raise SEOError("Preflight mangler indlæg")
    changes: dict[str, Any] = {"posts": [], "logo": {}, "notes": []}
    by_id = {p["id"]: p for p in posts}
    for target in plan["posts"]:
        p = by_id.get(target["id"])
        if (not p or p.get("slug") != target["slug"] or p.get("status") != "publish"
                or p.get("type") != "post"
                or p.get("permalink") != f"{SITE_URL}/{target['slug']}/"):
            raise SEOError(f"post#{target['id']}: id/slug/status/permalink matcher ikke")
        if not isinstance(p.get("content"), str) or not isinstance(p.get("meta"), dict):
            raise SEOError(f"post#{target['id']}: raw indhold eller metadata mangler")
        for key in META_KEYS:
            if key not in p["meta"] or not isinstance(p["meta"][key], dict):
                raise SEOError(f"post#{target['id']}: ufuldstændig metadata-preflight")
        desired = {"id": target["id"], "fields": {}, "meta": {}}
        content = transform_content(p["content"], target, date_text)
        if content != p["content"]:
            desired["fields"]["post_content"] = content
        if "post_title" in target and target["post_title"] != p["title"]:
            desired["fields"]["post_title"] = target["post_title"]
        for key in ("rank_math_title", "rank_math_description"):
            if key in target and p["meta"][key]["value"] != target[key]:
                desired["meta"][key] = target[key]
        if desired["fields"] or desired["meta"]:
            changes["posts"].append(desired)
    logo, current = plan["logo"], before.get("logo", {})
    current_url = current.get("url")
    if current_url and current_url != logo["url"]:
        changes["notes"].append("Eksisterende Knowledge Graph-logo bevaret; skal kontrolleres live.")
    else:
        media = before.get("media", {})
        if (media.get("id") != logo["media_id"] or media.get("type") != "attachment"
                or not str(media.get("mime", "")).startswith("image/")
                or media.get("url") != logo["url"]
                or media.get("width", 0) < logo["min_width"]
                or media.get("height", 0) < logo["min_height"]):
            raise SEOError("Logo-mediet matcher ikke URL, billedtype eller minimumsmål")
        if current_url != logo["url"]:
            changes["logo"]["knowledgegraph_logo"] = logo["url"]
        if str(current.get("id", "")) != str(logo["media_id"]):
            changes["logo"]["knowledgegraph_logo_id"] = logo["media_id"]
    return changes


def apply_php(plan: dict[str, Any], before: dict[str, Any], changes: dict[str, Any]) -> str:
    payload = {"plan": plan, "expected": before, "changes": changes}
    return SNAPSHOT_PHP + "\n$payload = " + php_json(payload) + r""";
$lock = 'sg_seo_growth_issue_19_lock';
$lock_value = wp_generate_uuid4();
if (!add_option($lock, $lock_value, '', false)) {
    throw new RuntimeException('seo_growth_another_run_holds_lock');
}
try {
    if ($collect($payload['plan']) !== $payload['expected']) {
        throw new RuntimeException('seo_growth_preflight_changed_no_writes');
    }
    foreach ($payload['changes']['posts'] as $change) {
        $id = (int)$change['id'];
        if (!empty($change['fields'])) {
            $fields = $change['fields'];
            $fields['ID'] = $id;
            $result = wp_update_post(wp_slash($fields), true);
            if (is_wp_error($result) || (int)$result !== $id) {
                throw new RuntimeException('seo_growth_post_write_failed');
            }
        }
        foreach ($change['meta'] as $key => $value) {
            update_post_meta($id, $key, wp_slash($value));
            if (get_post_meta($id, $key, true) !== $value) {
                throw new RuntimeException('seo_growth_meta_write_failed');
            }
        }
    }
    if (!empty($payload['changes']['logo'])) {
        $titles = get_option('rank-math-options-titles', array());
        foreach ($payload['changes']['logo'] as $key => $value) {
            $titles[$key] = $value;
        }
        update_option('rank-math-options-titles', $titles);
    }
    $flushed = false;
    if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
        $flushed = true;
    }
    return array('applied' => true, 'cache_flushed' => $flushed);
} finally {
    if (get_option($lock) === $lock_value) {
        delete_option($lock);
    }
}
"""


def verify_snapshot(before: dict[str, Any], after: dict[str, Any], changes: dict[str, Any]) -> None:
    expected = copy.deepcopy(before)
    by_id = {p["id"]: p for p in expected["posts"]}
    for change in changes["posts"]:
        p = by_id[change["id"]]
        for key, value in change["fields"].items():
            p[{"post_title": "title", "post_content": "content"}[key]] = value
        for key, value in change["meta"].items():
            p["meta"][key] = {"exists": True, "value": value}
    for key, value in changes["logo"].items():
        name = {"knowledgegraph_logo": "url", "knowledgegraph_logo_id": "id"}[key]
        expected["logo"][name] = value
        expected["logo"][name + "_exists"] = True
    actual = copy.deepcopy(after)
    for p in expected["posts"]:
        p.pop("modified_gmt", None)
    for p in actual.get("posts", []):
        p.pop("modified_gmt", None)
    # WordPress-options kan læse heltals-id'er tilbage som strenge.
    for obj in (expected, actual):
        if isinstance(obj.get("logo"), dict):
            obj["logo"]["id"] = str(obj["logo"].get("id", ""))
    if expected != actual:
        raise SEOError("Efterkontrol afviger: ændringer, canonical, permalink eller bevaret indhold matcher ikke")


def utc_now() -> str:
    return datetime.now(ZoneInfo("UTC")).isoformat(timespec="seconds")


def write_private_json(path: Path, value: Any) -> None:
    path.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    descriptor, temporary = tempfile.mkstemp(prefix=".seo-", dir=path.parent)
    try:
        with os.fdopen(descriptor, "w", encoding="utf-8") as handle:
            json.dump(value, handle, ensure_ascii=False, indent=2)
            handle.write("\n")
        os.replace(temporary, path)
        path.chmod(0o600)
    finally:
        if os.path.exists(temporary):
            os.unlink(temporary)


def run_apply(client: Any, plan: dict[str, Any], output_dir: Path) -> dict[str, Any]:
    if isinstance(plan, dict) and plan.get("status") == "draft":
        raise SEOError("Planen har status draft; apply er afvist uden site-læsning eller -skrivning")
    errors = validate_plan(plan)
    if errors:
        raise SEOError("; ".join(errors))
    # Alle læsninger/plan-valideringer afsluttes før den første site-skrivning.
    before = client.execute(snapshot_php(plan))
    changes = build_changes(plan, before, updated_date())
    output_dir.mkdir(parents=True, exist_ok=False, mode=0o700)
    write_private_json(output_dir / "backup.json", before)
    digest = hashlib.sha256(json.dumps(plan, sort_keys=True, ensure_ascii=False).encode()).hexdigest()
    manifest: dict[str, Any] = {
        "schema_version": 1, "site_url": SITE_URL, "issue": 19,
        "plan_sha256": digest, "started_at": utc_now(), "status": "preflight_passed",
        "backup": "backup.json", "changes": changes,
        "verification": {"wordpress_readback": False, "public_html": False},
        "notes": changes["notes"] + [
            "Offentlig HTML/schema, redirects og 28-dages GSC-resultater kræver særskilt måling.",
            "Shop, produkter, slugs, canonical, site_logo og site_icon ændres ikke.",
        ],
    }
    manifest_path = output_dir / "manifest.json"
    write_private_json(manifest_path, manifest)
    changed = bool(changes["posts"] or changes["logo"])
    try:
        if changed:
            # Et timeout må ikke genprøves blindt. Backup + manifest bevarer kendt tilstand.
            manifest["status"] = "applying"
            manifest["attempted_at"] = utc_now()
            write_private_json(manifest_path, manifest)
            result = client.execute(apply_php(plan, before, changes))
            if result.get("applied") is not True:
                raise SEOError("Serveren har ikke bekræftet apply")
            # Første mulige write er starten på forsøget. Et kald kan krydse
            # GSC-midnat; slut-tidspunktet må ikke flytte før-perioden frem.
            manifest["applied_at"] = manifest["attempted_at"]
            manifest["apply_completed_at"] = utc_now()
            manifest["cache_flushed"] = result.get("cache_flushed") is True
        after = client.execute(snapshot_php(plan))
        verify_snapshot(before, after, changes)
        write_private_json(output_dir / "after.json", after)
        manifest["verification"]["wordpress_readback"] = True
        manifest["verified_at"] = utc_now()
        manifest["status"] = "applied_verified" if changed else "unchanged_verified"
    except (SEOError, OSError, ValueError, KeyError) as exc:
        manifest["status"] = "verification_failed" if "applied_at" in manifest else "failed"
        manifest["error"] = str(exc)
        manifest["failure_at"] = utc_now()
        write_private_json(manifest_path, manifest)
        raise
    write_private_json(manifest_path, manifest)
    return manifest


def cmd_audit(as_json: bool) -> int:
    root_meta, _ = http_get_json(f"{SITE_URL}/wp-json/")
    fields = "id,slug,link,title,content,modified,featured_media"
    posts = fetch_paginated("posts", fields)
    pages = fetch_paginated("pages", fields)
    categories = fetch_paginated("categories", "id,slug,link,count")
    report = analyze_site(root_meta, posts, pages, categories)
    report["limitations"] = [
        "REST-indhold dækker ikke tema, navigation, renderet JSON-LD eller HTTP-status på linkmål.",
        "Ukendte interne mål er kandidater til kontrol, ikke dokumenterede døde links.",
        "Tom alt-tekst kan være korrekt for dekoration; billedets indhold er ikke visuelt vurderet.",
    ]
    if as_json:
        print(json.dumps(report, indent=2, ensure_ascii=False))
    else:
        print(f"Publiceret: {len(posts)} indlæg, {len(pages)} sider")
        print(f"site_logo / site_icon: {report['site_logo']} / {report['site_icon']}")
        print(f"Legacy shop-links: {len(report['legacy_shop_links'])}")
        print(f"Sider med manglende alt-attribut: {len(report['missing_alt'])}")
        print(f"Ukendte interne linkmål: {len(report['unresolved_internal_links'])}")
        for note in report["limitations"]:
            print("Bemærkning: " + note)
    return 0


def cmd_selftest() -> int:
    import unittest
    suite = unittest.defaultTestLoader.discover(str(ROOT / "tools"), pattern="test_seo_growth_apply.py")
    result = unittest.TextTestRunner(verbosity=2).run(suite)
    return 0 if result.wasSuccessful() and result.testsRun else 1


def main() -> int:
    parser = argparse.ArgumentParser(description="SEO-vækstplan for Steamgears, issue #19")
    group = parser.add_mutually_exclusive_group(required=True)
    group.add_argument("--audit", action="store_true", help="Read-only audit af offentlig WP REST")
    group.add_argument("--dry-run", action="store_true", help="Vis hele planen, uden site-skrivning")
    group.add_argument("--apply", action="store_true", help="Preflight, backup, apply og WordPress-readback")
    group.add_argument("--selftest", action="store_true", help="Offline regressionstests")
    parser.add_argument("--json", action="store_true", help="JSON-output til --audit")
    parser.add_argument("--plan", type=Path, default=DEFAULT_PLAN)
    parser.add_argument("--output-dir", type=Path, help="Ny privat mappe til backup og manifest")
    args = parser.parse_args()
    try:
        if args.selftest:
            return cmd_selftest()
        if args.audit:
            return cmd_audit(args.json)
        plan = load_plan(args.plan, require_active=args.apply)
        if args.dry_run:
            print(json.dumps(plan, ensure_ascii=False, indent=2))
            return 0
        cli = find_novamira()
        if not cli:
            raise SEOError("Novamira CLI findes ikke; ingen site-ændring udført")
        output = args.output_dir or (
            Path.home() / ".local/state/steamgears-seo" /
            datetime.now(ZoneInfo("UTC")).strftime("%Y%m%dT%H%M%S.%fZ")
        )
        manifest = run_apply(Novamira(cli), plan, output)
        print(f"[OK] {manifest['status']}: WordPress-readback verificeret. Manifest: {output / 'manifest.json'}")
        print("Offentlig schema-/HTML-kontrol og 28-dages effektmåling er ikke udført af denne kommando.")
        return 0
    except (SEOError, OSError, ValueError, KeyError, urllib.error.URLError) as exc:
        print("FEJL: " + str(exc), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
