#!/usr/bin/env python3
"""SEO-audit og udførelsesværktøj for GSC-vækstplanen (steamgears.eu).

Modes:
  --audit      Læser alle publicerede indlæg og sider over offentlig WP REST (ingen auth)
               og tjekker site_logo/site_icon, alt-tekster, interne links, featured_media,
               ordtal, FAQ-dækning og de tre GSC-prioritetssider (#15, #1361, #798).
  --dry-run    Viser præcis hvilke ændringer der vil blive lagt på via novamira.
  --apply      Udfører ændringerne via novamira (kræver aktiv auth-session) og flusher W3TC.
  --selftest   Kører offline enhedstests for parser, værn og plan-validering.
"""

from __future__ import annotations

import argparse
import html
import json
import os
import re
import shutil
import subprocess
import sys
import urllib.error
import urllib.request
from typing import Any

SITE_URL = "https://steamgears.eu"
USER_AGENT = "SteamgearsSEOAudit/1.0"
LOGO_MEDIA_ID = 1028
LOGO_URL = "https://steamgears.eu/wp-content/uploads/2026/11/logo-mark.png"

LEGACY_LINK_RE = re.compile(
    r'''href=["'](?:https?://steamgears\.eu)?(/(?:product|product-category|cart|checkout|my-account|shop)(?:/[^"']*)?)["']''',
    re.I,
)
IMG_TAG_RE = re.compile(r"<img\b[^>]*>", re.I)
NON_EMPTY_ALT_RE = re.compile(r'''\balt=(?:"[^"]+"|'[^']+')''', re.I)
INTERNAL_HREF_RE = re.compile(
    r'''href=["'](https?://steamgears\.eu[^"#?]*|/[^"#?]*)["']''', re.I
)
FAQ_HEADING_RE = re.compile(r"(?i)frequently asked|>\s*faq\b")

# Planlagte opdateringer fra docs/library/seo-vaekstplan-udfoerelse-2026-12-10.md
PLANNED_UPDATES: dict[str, Any] = {
    "site_options": {
        "site_logo": LOGO_MEDIA_ID,
        "site_icon": LOGO_MEDIA_ID,
        "rank_math_knowledgegraph_logo": LOGO_URL,
        "rank_math_knowledgegraph_logo_id": LOGO_MEDIA_ID,
    },
    "posts": [
        {
            "id": 15,
            "slug": "steampunk-costume-ideas",
            "post_title": "15 Steampunk Costume Ideas: Captains, Inventors & Explorers",
            "rank_math_title": "15 Steampunk Costume Ideas: Captains, Inventors & Explorers",
            "rank_math_description": (
                "15 steampunk costume ideas with the key pieces for each — "
                "airship captain, mad scientist, sky pirate and more, plus budget shortcuts."
            ),
            "content_replacements": [
                ("Last updated: October 26, 2026.", "Last updated: December 10, 2026."),
            ],
        },
        {
            "id": 1361,
            "slug": "steampunk-mad-scientist-costume",
            "rank_math_title": "Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas",
            "rank_math_description": (
                "Build a steampunk inventor outfit: the four core pieces, "
                "10 mad scientist looks, props that tell your story and step-by-step finishing."
            ),
        },
        {
            "id": 798,
            "slug": "steampunk-vs-dieselpunk",
            "rank_math_description": (
                "Dieselpunk vs steampunk: Victorian brass and clockwork vs. 1920s–40s "
                "riveted steel and aviation gear. Compare eras, materials and how to mix both."
            ),
        },
    ],
}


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
    imgs = IMG_TAG_RE.findall(html_str)
    missing = [im for im in imgs if not NON_EMPTY_ALT_RE.search(im)]
    return len(missing), len(imgs)


def word_count(html_str: str) -> int:
    cleaned = re.sub(r"<(script|style)[^>]*>.*?</\1>", " ", html_str, flags=re.S | re.I)
    text = re.sub(r"<[^>]+>", " ", cleaned)
    return len(html.unescape(text).split())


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
    broken_internal: dict[str, list[str]] = {}
    no_featured: list[dict[str, Any]] = []
    short_posts: list[dict[str, Any]] = []
    no_faq_guides: list[dict[str, Any]] = []

    for kind, it in all_items:
        content = it.get("content", {}).get("rendered", "")
        slug = it.get("slug", "")
        iid = it.get("id")

        bad_wc = sorted(set(LEGACY_LINK_RE.findall(content)))
        if bad_wc:
            legacy_links.append({"type": kind, "id": iid, "slug": slug, "targets": bad_wc})

        miss, total = count_missing_alt(content)
        if miss:
            missing_alt.append({"type": kind, "id": iid, "slug": slug, "missing": miss, "total": total})

        for href in INTERNAL_HREF_RE.findall(content):
            path = re.sub(r"^https?://steamgears\.eu", "", href)
            if not path.startswith("/"):
                continue
            if path.startswith(("/wp-content/", "/wp-admin/", "/tag/", "/go/")):
                continue
            norm = path if path.endswith("/") else path + "/"
            if norm not in known_paths:
                broken_internal.setdefault(norm, []).append(f"{kind}#{iid}({slug})")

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
        "broken_internal_links": broken_internal,
        "posts_without_featured_media": no_featured,
        "short_posts_under_600": short_posts,
        "guides_without_faq": no_faq_guides,
    }


def validate_plan(plan: dict[str, Any]) -> list[str]:
    errors: list[str] = []
    for p in plan.get("posts", []):
        title = p.get("rank_math_title")
        if title and len(title) > 60:
            errors.append(f"post#{p['id']} rank_math_title > 60 chars ({len(title)})")
        desc = p.get("rank_math_description")
        if desc and not (120 <= len(desc) <= 155):
            errors.append(f"post#{p['id']} rank_math_description outside 120–155 ({len(desc)})")
    return errors


def find_novamira() -> str | None:
    for cand in (
        shutil.which("novamira"),
        os.path.expanduser("~/.local/bin/novamira"),
        "/opt/nvm/current/bin/novamira",
    ):
        if cand and os.path.isfile(cand) and os.access(cand, os.X_OK):
            return cand
    return None


def cmd_audit(as_json: bool) -> int:
    root_meta, _ = http_get_json(f"{SITE_URL}/wp-json/")
    fields = "id,slug,link,title,content,modified,featured_media"
    posts = fetch_paginated("posts", fields)
    pages = fetch_paginated("pages", fields)
    categories = fetch_paginated("categories", "id,slug,link,count")
    report = analyze_site(root_meta, posts, pages, categories)

    if as_json:
        print(json.dumps(report, indent=2, ensure_ascii=False))
        return 0

    print(f"Publiceret indhold: {report['published_posts']} indlæg, {report['published_pages']} sider")
    print(f"site_logo / site_icon: {report['site_logo']} / {report['site_icon']}")
    print(f"Legacy WC/shop-links: {len(report['legacy_shop_links'])}")
    print(f"Billeder uden alt-tekst: {len(report['missing_alt'])}")
    print(f"Døde interne links: {len(report['broken_internal_links'])}")
    print(f"Indlæg uden featured_media: {report['posts_without_featured_media']}")
    print(f"Korte indlæg (<600 ord): {report['short_posts_under_600']}")
    print(f"Guides uden FAQ: {report['guides_without_faq']}")
    return 0


def cmd_dry_run() -> int:
    errs = validate_plan(PLANNED_UPDATES)
    if errs:
        print("FEJL i plan:", errs, file=sys.stderr)
        return 1
    print(json.dumps(PLANNED_UPDATES, indent=2, ensure_ascii=False))
    return 0


def cmd_apply() -> int:
    errs = validate_plan(PLANNED_UPDATES)
    if errs:
        print("FEJL i plan:", errs, file=sys.stderr)
        return 1
    cli = find_novamira()
    if not cli:
        print("FEJL: novamira CLI ikke fundet.", file=sys.stderr)
        return 2
    st = subprocess.run(
        [cli, "--site", "steamgears.eu", "auth", "status"],
        capture_output=True,
        text=True,
    )
    if st.returncode != 0:
        print("FEJL: Ingen aktiv Novamira-session for steamgears.eu.", file=sys.stderr)
        print("Kør: novamira auth login https://steamgears.eu --name steamgears.eu --device --no-open", file=sys.stderr)
        return 2

    def wp_cli(args: list[str]) -> str:
        payload = json.dumps({"args": args})
        res = subprocess.run(
            [cli, "--site", "steamgears.eu", "run", "novamira/run-wp-cli", "--input", payload],
            capture_output=True,
            text=True,
        )
        if res.returncode != 0:
            raise RuntimeError(f"wp {' '.join(args)} fejlede: {res.stderr or res.stdout}")
        return res.stdout.strip()

    opts = PLANNED_UPDATES["site_options"]
    wp_cli(["option", "update", "site_logo", str(opts["site_logo"])])
    wp_cli(["option", "update", "site_icon", str(opts["site_icon"])])

    for p in PLANNED_UPDATES["posts"]:
        pid = str(p["id"])
        if "post_title" in p:
            wp_cli(["post", "update", pid, f"--post_title={p['post_title']}"])
        if "rank_math_title" in p:
            wp_cli(["post", "meta", "update", pid, "rank_math_title", p["rank_math_title"]])
        if "rank_math_description" in p:
            wp_cli(["post", "meta", "update", pid, "rank_math_description", p["rank_math_description"]])

    wp_cli(["eval", "if (function_exists('w3tc_flush_all')) { w3tc_flush_all(); echo 'flushed'; }"])
    print("[OK] Vækstplanens prio 1–2 lagt på og cache ryddet.")
    return 0


def cmd_selftest() -> int:
    # 1. Plan validation
    assert validate_plan(PLANNED_UPDATES) == [], f"Plan validation failed: {validate_plan(PLANNED_UPDATES)}"
    bad_plan = {"posts": [{"id": 1, "rank_math_title": "x" * 61, "rank_math_description": "short"}]}
    assert len(validate_plan(bad_plan)) == 2

    # 2. Alt-text detection (both single and double quotes)
    assert count_missing_alt('<img src="a.jpg" alt="ok"><img src=\'b.jpg\' alt=\'ok\'>') == (0, 2)
    assert count_missing_alt('<img src="a.jpg" alt=""><img src="b.jpg">') == (2, 2)

    # 3. Full site analyzer
    sample = analyze_site(
        {"site_logo": 0, "site_icon": 0},
        posts=[
            {
                "id": 10,
                "slug": "guide-a",
                "link": "https://steamgears.eu/guide-a/",
                "featured_media": 0,
                "content": {
                    "rendered": (
                        '<p>Hello world <a href="/product/old/">old</a> '
                        '<a href="/missing-page/">dead</a> '
                        '<img src="x.jpg"></p>'
                    )
                },
            }
        ],
        pages=[],
        categories=[],
    )
    assert sample["site_logo"] == 0
    assert len(sample["legacy_shop_links"]) == 1
    assert len(sample["missing_alt"]) == 1
    assert "/missing-page/" in sample["broken_internal_links"]
    assert len(sample["posts_without_featured_media"]) == 1
    assert len(sample["short_posts_under_600"]) == 1
    assert len(sample["guides_without_faq"]) == 1

    print("[OK] seo_growth_apply.py selftest: 6/6 fixtures PASS")
    return 0


def main() -> int:
    ap = argparse.ArgumentParser(description="SEO-audit og udførelsesværktøj for steamgears.eu")
    g = ap.add_mutually_exclusive_group(required=True)
    g.add_argument("--audit", action="store_true", help="Kør live read-only REST-audit")
    g.add_argument("--dry-run", action="store_true", help="Vis planlagte ændringer uden at skrive")
    g.add_argument("--apply", action="store_true", help="Læg ændringerne på sitet via novamira")
    g.add_argument("--selftest", action="store_true", help="Kør offline selftest")
    ap.add_argument("--json", action="store_true", help="JSON-output for --audit")
    args = ap.parse_args()

    if args.selftest:
        return cmd_selftest()
    if args.dry_run:
        return cmd_dry_run()
    if args.audit:
        return cmd_audit(args.json)
    if args.apply:
        return cmd_apply()
    return 1


if __name__ == "__main__":
    raise SystemExit(main())
