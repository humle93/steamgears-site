#!/usr/bin/env python3
"""Læsende offentlig efterkontrol for issue #19; skriver kun et godkendt manifest.

    python3 tools/seo_growth_verify.py
    python3 tools/seo_growth_verify.py --manifest /privat/udrulning/manifest.json

JSON skrives til stdout. Exit 0 = kontroller bestået, 1 = konkrete afvigelser,
2 = ufuldstændig måling/fejl. WAF-svar er aldrig bevis for korrekt HTML.
"""

from __future__ import annotations

import argparse
import copy
from datetime import datetime, timezone
import hashlib
import html
from html.parser import HTMLParser
import json
import os
from pathlib import Path
import re
import struct
import tempfile
from typing import Any
import urllib.error
import urllib.parse
import urllib.request
import zlib
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parent.parent
DEFAULT_PLAN = ROOT / "data/seo-growth-plan.json"
SITE_URL = "https://steamgears.eu"
USER_AGENT = "SteamgearsSEOVerification/1.0"
MAX_BYTES = 2_000_000
RETIRED_PATHS = ("/shop/", "/product-category/steampunk-goggles/", "/product-category/accessories/")
ORGANIZATION_TYPES = {"Organization", "OnlineBusiness", "OnlineStore", "Corporation", "LocalBusiness"}
VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"}
BLOCK_TAGS = {"p", "div", "section", "article", "li", "br", "h1", "h2", "h3", "h4", "h5", "h6", "summary", "dt"}


def normalized(value: str) -> str:
    return re.sub(r"\s+", " ", html.unescape(value)).strip()


def digest(plan: dict[str, Any]) -> str:
    # Samme serialisering som seo_growth_apply.py's plan_sha256.
    return hashlib.sha256(json.dumps(plan, sort_keys=True, ensure_ascii=False).encode()).hexdigest()


class Document(HTMLParser):
    def __init__(self, value: str):
        super().__init__(convert_charrefs=True)
        self.stack: list[tuple[str, bool]] = []
        self.visible: list[str] = []
        self.titles: list[str] = []
        self.descriptions: list[str] = []
        self.robots: list[str] = []
        self.canonicals: list[str] = []
        self.headings: list[tuple[str, str]] = []
        self.images: list[dict[str, Any]] = []
        self.capture: tuple[str, list[str]] | None = None
        self.script: tuple[dict[str, Any], list[str]] | None = None
        self.jsonld: list[dict[str, Any]] = []
        self.jsonld_errors: list[str] = []
        self.feed(value)
        self.close()

    def hidden(self) -> bool:
        return any(flag for _, flag in self.stack)

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        attrs = dict(attrs)
        in_head = any(name == "head" for name, _ in self.stack)
        hidden = (tag in {"script", "style", "template", "noscript"} or "hidden" in attrs
                  or attrs.get("aria-hidden") == "true"
                  or bool(re.search(r"display\s*:\s*none|visibility\s*:\s*hidden", attrs.get("style") or "", re.I)))
        if tag == "link" and "canonical" in (attrs.get("rel") or "").lower().split():
            self.canonicals.append(attrs.get("href") or "")
        if tag == "meta" and (attrs.get("name") or "").lower() == "description":
            self.descriptions.append(attrs.get("content") or "")
        if tag == "meta" and (attrs.get("name") or "").lower() in {"robots", "googlebot"}:
            self.robots.append(attrs.get("content") or "")
        if tag == "script" and (attrs.get("type") or "").lower().split(";", 1)[0].strip() == "application/ld+json":
            self.script = (attrs, [])
        if tag == "title" and in_head:
            self.capture = (tag, [])
        elif tag in {"h1", "h2", "h3", "h4", "h5", "h6", "summary", "dt"} and not self.hidden() and not hidden:
            self.capture = (tag, [])
        if tag == "img" and not self.hidden() and not hidden:
            self.images.append(attrs)
        if tag in BLOCK_TAGS:
            self.visible.append(" ")
        if tag not in VOID_TAGS:
            self.stack.append((tag, hidden))

    def handle_startendtag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        self.handle_starttag(tag, attrs)
        if tag not in VOID_TAGS:
            self.handle_endtag(tag)

    def handle_data(self, data: str) -> None:
        if self.script is not None:
            self.script[1].append(data)
        if self.capture is not None and not self.hidden():
            self.capture[1].append(data)
        if not self.hidden() and not any(tag == "head" for tag, _ in self.stack):
            self.visible.append(data)

    def handle_endtag(self, tag: str) -> None:
        if tag == "script" and self.script is not None:
            attrs, chunks = self.script
            source = {"index": len(self.jsonld) + len(self.jsonld_errors), "id": attrs.get("id"), "class": attrs.get("class")}
            try:
                value = json.loads("".join(chunks))
                if not isinstance(value, (dict, list)):
                    raise ValueError("JSON-LD skal være objekt eller liste")
                self.jsonld.append({"source": source, "value": value})
            except (ValueError, json.JSONDecodeError):
                self.jsonld_errors.append(f"JSON-LD source {source['index']} er ugyldig")
            self.script = None
        if self.capture is not None and self.capture[0] == tag:
            text = normalized("".join(self.capture[1]))
            if tag == "title":
                self.titles.append(text)
            else:
                self.headings.append((tag, text))
            self.capture = None
        for index in range(len(self.stack) - 1, -1, -1):
            if self.stack[index][0] == tag:
                del self.stack[index:]
                break
        if tag in BLOCK_TAGS:
            self.visible.append(" ")

    @property
    def text(self) -> str:
        return normalized("".join(self.visible))


def nodes(value: Any):
    if isinstance(value, dict):
        yield value
        for child in value.values():
            yield from nodes(child)
    elif isinstance(value, list):
        for child in value:
            yield from nodes(child)


def types(node: dict[str, Any]) -> set[str]:
    value = node.get("@type", [])
    if not isinstance(value, list):
        value = [value]
    return {str(item).rsplit("/", 1)[-1].rsplit("#", 1)[-1] for item in value}


def check(name: str, passed: bool, **details: Any) -> dict[str, Any]:
    return {"name": name, "status": "passed" if passed else "failed", **details}


def png_dimensions(raw: bytes) -> tuple[int, int] | None:
    """Kontrollér PNG-chunks, CRC og fuld pixelstrøm før mål accepteres."""
    if not isinstance(raw, bytes) or not raw.startswith(b"\x89PNG\r\n\x1a\n"):
        return None
    offset, header, palette, payload = 8, None, None, bytearray()
    data_started = data_ended = ended = False
    while offset + 12 <= len(raw):
        size = struct.unpack(">I", raw[offset:offset + 4])[0]
        kind = raw[offset + 4:offset + 8]
        stop = offset + 12 + size
        if stop > len(raw) or not re.fullmatch(b"[A-Za-z]{4}", kind):
            return None
        data = raw[offset + 8:offset + 8 + size]
        checksum = struct.unpack(">I", raw[offset + 8 + size:stop])[0]
        if zlib.crc32(kind + data) & 0xFFFFFFFF != checksum:
            return None
        if header is None and kind != b"IHDR":
            return None
        if kind == b"IHDR":
            if header is not None or size != 13:
                return None
            header = struct.unpack(">IIBBBBB", data)
        elif kind == b"PLTE":
            if data_started or palette is not None or not 3 <= size <= 768 or size % 3:
                return None
            palette = size // 3
        elif kind == b"IDAT":
            if data_ended:
                return None
            data_started = True
            payload.extend(data)
        elif kind == b"IEND":
            if size or not data_started:
                return None
            ended = True
        elif kind[:1].isupper():
            return None  # Ukendt kritisk chunk kan ikke valideres.
        if data_started and kind not in {b"IDAT", b"IEND"}:
            data_ended = True
        offset = stop
        if ended:
            break
    if not ended or offset != len(raw) or header is None:
        return None
    width, height, depth, color, compression, filtering, interlace = header
    depths = {0: {1, 2, 4, 8, 16}, 2: {8, 16}, 3: {1, 2, 4, 8}, 4: {8, 16}, 6: {8, 16}}
    if (not width or not height or depth not in depths.get(color, set())
            or compression or filtering or interlace not in {0, 1}
            or (color == 3 and (palette is None or palette > 2 ** depth))
            or (color in {0, 4} and palette is not None)):
        return None
    channels = {0: 1, 2: 3, 3: 1, 4: 2, 6: 4}[color]
    passes = [(0, 0, 1, 1)] if not interlace else [(0, 0, 8, 8), (4, 0, 8, 8), (0, 4, 4, 8),
                                                          (2, 0, 4, 4), (0, 2, 2, 4), (1, 0, 2, 2), (0, 1, 1, 2)]
    rows = []
    for x, y, dx, dy in passes:
        pass_width, pass_height = max(0, (width - x + dx - 1) // dx), max(0, (height - y + dy - 1) // dy)
        if pass_width and pass_height:
            rows.append((pass_height, 1 + (pass_width * channels * depth + 7) // 8))
    expected_size = sum(count * stride for count, stride in rows)
    if expected_size > 32_000_000:
        return None  # Billedbombers dekomprimerede størrelse begrænses.
    try:
        decoder = zlib.decompressobj()
        pixels = decoder.decompress(payload, expected_size + 1)
    except zlib.error:
        return None
    if len(pixels) != expected_size or not decoder.eof or decoder.unused_data or decoder.unconsumed_tail:
        return None
    offset = 0
    for count, stride in rows:
        for _ in range(count):
            if pixels[offset] > 4:
                return None
            offset += stride
    return width, height


def organization_check(doc: Document, expected_logo: str) -> dict[str, Any]:
    entries = [(node, block["source"]) for block in doc.jsonld for node in nodes(block["value"])]
    by_id: dict[str, list[dict[str, Any]]] = {}
    for node, _ in entries:
        if isinstance(node.get("@id"), str):
            by_id.setdefault(urllib.parse.urljoin(SITE_URL + "/", node["@id"]), []).append(node)

    def urls(value: Any, seen: frozenset[str] = frozenset()) -> set[str]:
        if isinstance(value, list):
            return set().union(*(urls(item, seen) for item in value)) if value else set()
        if isinstance(value, str):
            address = urllib.parse.urljoin(SITE_URL + "/", value)
            if address in by_id:
                if address in seen:
                    return set()
                return set().union(*(urls(item, seen | {address}) for item in by_id[address]))
            return {address} if urllib.parse.urlsplit(address).scheme in {"http", "https"} else set()
        if isinstance(value, dict):
            result = set()
            for key in ("contentUrl", "url"):
                if key in value:
                    result.update(urls(value[key], seen))
            ref = value.get("@id")
            if isinstance(ref, str):
                address = urllib.parse.urljoin(SITE_URL + "/", ref)
                if address in by_id and address not in seen:
                    for target in by_id[address]:
                        result.update(urls(target, seen | {address}))
                elif address == expected_logo:
                    result.add(address)
            return result
        return set()

    organizations: dict[str, list[tuple[dict[str, Any], dict[str, Any]]]] = {}
    ignored = 0
    for node, source in entries:
        if not types(node) & ORGANIZATION_TYPES:
            continue
        identity = urllib.parse.urljoin(SITE_URL + "/", str(node.get("@id", ""))) if node.get("@id") else ""
        site_entity = (identity.startswith(SITE_URL + "/") or str(node.get("url", "")).rstrip("/") == SITE_URL
                       or normalized(str(node.get("name", ""))).casefold() == "steamgears")
        if not site_entity:
            ignored += 1
            continue
        identity = identity or normalized(str(node.get("name", ""))) + "|" + str(node.get("url", ""))
        organizations.setdefault(identity, []).append((node, source))
    evidence = []
    for identity, definitions in organizations.items():
        logo_values = [node["logo"] for node, _ in definitions if "logo" in node]
        resolved = [urls(value) for value in logo_values]
        valid = bool(resolved) and all(value == {expected_logo} for value in resolved)
        evidence.append({"id": identity, "logo_urls": sorted(set().union(*resolved) if resolved else set()),
                         "consistent": valid, "source_indexes": sorted({source["index"] for _, source in definitions}),
                         "definition_count": len(definitions)})
    return check("organization_logo", bool(evidence) and all(item["consistent"] for item in evidence),
                 expected=expected_logo, entities=evidence, unrelated_organizations=ignored,
                 duplicate_note="Gentagelser med samme @id og ens logo er samlet; modstridende eller uløste logoer fejler.",
                 multiple_site_entities=len(evidence) > 1)


def schema_expectations_check(doc: Document, expected_logo: str, expectations: dict[str, Any]) -> dict[str, Any]:
    """Kontrollér at site-Organization og WebSite kun findes som de forventede definitioner."""
    def site_entity(node: dict[str, Any]) -> bool:
        identity = urllib.parse.urljoin(SITE_URL + "/", str(node.get("@id", ""))) if node.get("@id") else ""
        return (identity.startswith(SITE_URL + "/") or str(node.get("url", "")).rstrip("/") == SITE_URL
                or normalized(str(node.get("name", ""))).casefold() == "steamgears")

    organization_definitions: list[dict[str, Any]] = []
    website_definitions: list[dict[str, Any]] = []
    forbidden_ids = {urllib.parse.urljoin(SITE_URL + "/", item)
                     for item in expectations.get("forbidden_organization_ids", [])}
    forbidden_found: set[str] = set()
    for block in doc.jsonld:
        for node in nodes(block["value"]):
            node_types = types(node)
            if node_types & ORGANIZATION_TYPES and site_entity(node):
                organization_definitions.append(node)
            if "WebSite" in node_types and site_entity(node):
                website_definitions.append(node)
            if isinstance(node.get("@id"), str):
                address = urllib.parse.urljoin(SITE_URL + "/", node["@id"])
                if address in forbidden_ids:
                    forbidden_found.add(address)

    def node_ids(items: list[dict[str, Any]]) -> list[str | None]:
        return [urllib.parse.urljoin(SITE_URL + "/", item["@id"]) if isinstance(item.get("@id"), str) else None
                for item in items]

    expected_organization = urllib.parse.urljoin(SITE_URL + "/", expectations["organization_id"])
    expected_website = urllib.parse.urljoin(SITE_URL + "/", expectations["website_id"])
    org_ids, web_ids = node_ids(organization_definitions), node_ids(website_definitions)
    logo_result = organization_check(doc, expected_logo)
    passed = (logo_result["status"] == "passed"
              and len(organization_definitions) == expectations["organization_definitions"]
              and org_ids == [expected_organization] * expectations["organization_definitions"]
              and len(website_definitions) == expectations["website_definitions"]
              and web_ids == [expected_website] * expectations["website_definitions"]
              and not forbidden_found)
    return check("schema_expectations", passed, expected=expectations,
                 organization_definitions=len(organization_definitions), organization_ids=org_ids,
                 website_definitions=len(website_definitions), website_ids=web_ids,
                 organization_logo_passed=logo_result["status"] == "passed",
                 forbidden_organization_ids_found=sorted(forbidden_found))


class Redirects(urllib.request.HTTPRedirectHandler):
    def __init__(self):
        self.chain: list[dict[str, Any]] = []

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        target = urllib.parse.urljoin(req.full_url, newurl)
        self.chain.append({"from": req.full_url, "status": code, "to": target})
        parsed = urllib.parse.urlsplit(target)
        if parsed.scheme != "https" or parsed.hostname != "steamgears.eu" or parsed.username or parsed.password:
            raise urllib.error.HTTPError(req.full_url, code, "Redirect uden for sitet", headers, fp)
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def fetch(url: str, timeout: int = 20) -> dict[str, Any]:
    recorder = Redirects()
    result: dict[str, Any] = {"requested_url": url, "final_url": url, "redirects": recorder.chain,
                              "status_code": None, "headers": {}, "body": b"", "error": None}
    request = urllib.request.Request(url, headers={"User-Agent": USER_AGENT, "Accept": "text/html,image/png;q=0.9,*/*;q=0.1"})
    try:
        response = urllib.request.build_opener(recorder).open(request, timeout=timeout)
    except urllib.error.HTTPError as exc:
        response = exc
    except (urllib.error.URLError, OSError, ValueError) as exc:
        result["error"] = type(exc).__name__
        return result
    try:
        with response:
            result.update(status_code=response.status, final_url=response.geturl(),
                          headers={key.lower(): value for key, value in response.headers.items()})
            # Gentagne HTTP-direktiver må ikke forsvinde i dict-konverteringen.
            robot_headers = response.headers.get_all("X-Robots-Tag", [])
            if robot_headers:
                result["headers"]["x-robots-tag"] = ", ".join(robot_headers)
            result["body"] = response.read(MAX_BYTES + 1)
            if len(result["body"]) > MAX_BYTES:
                result["error"] = "response_too_large"
    except (OSError, ValueError) as exc:
        result["error"] = type(exc).__name__
    return result


def post_checks(doc: Document, target: dict[str, Any], date_text: str | None) -> list[dict[str, Any]]:
    checks = []
    for key, actual in (("rank_math_title", doc.titles), ("rank_math_description", doc.descriptions)):
        if key in target:
            checks.append(check(key, actual == [normalized(target[key])], expected=target[key], actual=actual))
    if "post_title" in target:
        actual = [text for tag, text in doc.headings if tag == "h1"]
        checks.append(check("post_h1", actual == [normalized(target["post_title"])], actual=actual, expected=target["post_title"]))
    if "expected_numbered_headings" in target:
        actual = [int(match.group(1)) for _, text in doc.headings if (match := re.match(r"^(\d+)[.)]\s+", text))]
        checks.append(check("numbered_ideas", actual == list(range(1, target["expected_numbered_headings"] + 1)), actual=actual))
    question_names = [normalized(str(node.get("name", ""))) for block in doc.jsonld
                      for node in nodes(block["value"]) if "Question" in types(node)]
    for index, replacement in enumerate(target.get("content_replacements", [])):
        old, new = replacement[:2]
        old_text, new_text = Document(old).text, Document(new).text
        if "{{updated_date}}" in new_text:
            if date_text is None:
                pattern = re.escape(new_text).replace(re.escape("{{updated_date}}"), r"[A-Z][a-z]+ \d{1,2}, \d{4}")
                found = bool(re.search(pattern, doc.text))
            else:
                new_text = new_text.replace("{{updated_date}}", date_text)
                found = new_text in doc.text
        else:
            found = new_text in doc.text if new_text else old_text not in doc.text
        # Et gammelt fragment kan legitimt være del af den nye tekst.
        old_gone = not old_text or old_text in new_text or old_text not in doc.text
        checks.append(check(f"content_replacement_{index + 1}", found and old_gone,
                            expected=new_text, old_fragment_absent=old_gone))
        if new_text.endswith("?") and old_text != new_text:
            visible_count = sum(text == new_text for _, text in doc.headings)
            schema_count = question_names.count(new_text)
            checks.append(check(f"faq_question_{index + 1}", visible_count == 1 and schema_count == 1,
                                question=new_text, visible_count=visible_count, schema_count=schema_count,
                                old_schema_count=question_names.count(old_text)))
            if question_names.count(old_text):
                checks.append(check(f"faq_old_question_{index + 1}", False, question=old_text))
    append = target.get("content_append")
    if append:
        expected = Document(append["html"]).text
        checks.append(check("content_append", bool(expected) and expected in doc.text, expected=expected))
    return checks


def inspect_page(response: dict[str, Any], kind: str, target: dict[str, Any] | None = None,
                 date_text: str | None = None, expected_logo: str = "",
                 schema_expectations: dict[str, Any] | None = None) -> dict[str, Any]:
    body = response.get("body", b"")
    value = body.decode("utf-8", errors="replace") if isinstance(body, bytes) else body
    result = {key: copy.deepcopy(item) for key, item in response.items() if key not in {"body", "headers"}}
    result.update(kind=kind, readable=False, checks=[])
    title_match = re.search(r"<title[^>]*>(.*?)</title>", value, re.S | re.I)
    title = normalized(title_match.group(1)) if title_match else ""
    waf = bool(re.search(r"checking your browser|just a moment|verify you are human|access denied", title, re.I))
    h1_match = re.search(r"<h1[^>]*>(.*?)</h1>", value, re.S | re.I)
    if h1_match:
        waf = waf or bool(re.fullmatch(r"(?:checking your browser|just a moment|verify you are human|access denied)[.!…\s]*",
                                      Document(h1_match.group(1)).text, re.I))
    waf = waf or response.get("status_code") in {401, 403, 429, 454, 455, 503}
    if response.get("error") or response.get("status_code") != 200 or waf:
        result.update(status="incomplete", reason="blocked_or_http_error" if waf else "http_or_transport_error")
        return result
    content_type = response.get("headers", {}).get("content-type", "").lower()
    if "html" not in content_type or not re.search(r"<html\b", value, re.I):
        result.update(status="incomplete", reason="not_html_document")
        return result
    doc = Document(value)
    result.update(readable=True, canonical=doc.canonicals, title=doc.titles,
                  schema_types=sorted({kind for block in doc.jsonld for node in nodes(block["value"]) for kind in types(node)}),
                  jsonld_sources=[block["source"] for block in doc.jsonld])
    checks = result["checks"]
    checks.append(check("document_title", len(doc.titles) == 1 and bool(doc.titles[0]), actual=doc.titles))
    checks.append(check("jsonld_valid", not doc.jsonld_errors, errors=doc.jsonld_errors))
    robot_directives = doc.robots + [response.get("headers", {}).get("x-robots-tag", "")]
    blocking_robots = [value for value in robot_directives
                       if re.search(r"(?:^|[\s,:;])(?:noindex|none)(?:$|[\s,;])", value, re.I)]
    checks.append(check("indexability_directives", not blocking_robots,
                        meta_robots=doc.robots, x_robots_tag=response.get("headers", {}).get("x-robots-tag"),
                        blocking_directives=blocking_robots))
    expected_url = SITE_URL + "/" if kind in {"home", "retired"} else SITE_URL + "/" + target["slug"] + "/"
    checks.append(check("final_url", response.get("final_url") == expected_url, expected=expected_url, actual=response.get("final_url")))
    canonical = [urllib.parse.urljoin(response["final_url"], address) for address in doc.canonicals]
    checks.append(check("canonical", bool(doc.canonicals) and all(doc.canonicals) and canonical == [expected_url],
                        expected=expected_url, actual=canonical))
    missing = sum(1 for image in doc.images if "alt" not in image or image["alt"] is None)
    checks.append(check("image_alt_attributes", missing == 0, missing=missing, images=len(doc.images),
                        decorative_empty=sum(image.get("alt") == "" for image in doc.images)))
    if kind == "post":
        checks.extend(post_checks(doc, target, date_text))
        if schema_expectations:
            checks.append(schema_expectations_check(doc, expected_logo, schema_expectations))
    elif kind == "home":
        checks.append(organization_check(doc, expected_logo))
        if schema_expectations:
            checks.append(schema_expectations_check(doc, expected_logo, schema_expectations))
    elif kind == "retired":
        checks.append(check("redirect_present", bool(response.get("redirects")), chain=response.get("redirects", [])))
        commercial = sorted(set(result["schema_types"]) & {"Product", "Offer", "AggregateOffer"})
        checks.append(check("closed_shop_no_commercial_schema", not commercial, found=commercial))
    result["status"] = "passed" if all(item["status"] == "passed" for item in checks) else "failed"
    return result


def verify(plan: dict[str, Any], fetcher=fetch, baseline: dict[str, Any] | None = None,
           date_text: str | None = None) -> dict[str, Any]:
    if not isinstance(plan, dict) or plan.get("schema_version") != 1 or plan.get("site_url") != SITE_URL or not plan.get("posts"):
        raise ValueError("Planen skal være issue #19's Steamgears-plan")
    if baseline is not None and (not isinstance(baseline, dict) or baseline.get("site_url") != SITE_URL):
        raise ValueError("Baseline skal være en offentlig Steamgears-rapport")
    logo = plan["logo"]
    if (logo.get("media_id") != 1028 or urllib.parse.urlsplit(logo["url"]).netloc != "steamgears.eu"
            or urllib.parse.urlsplit(logo["url"]).scheme != "https"):
        raise ValueError("Planens logo skal være Steamgears media 1028")
    schema_expectations = plan.get("schema_expectations")
    if schema_expectations is not None and not isinstance(schema_expectations, dict):
        raise ValueError("Planens schema_expectations skal være et objekt")
    requests = [(SITE_URL + "/", "home", None)]
    for target in plan["posts"]:
        if not re.fullmatch(r"[a-z0-9-]+", target.get("slug", "")):
            raise ValueError("Ugyldig slug")
        requests.append((SITE_URL + "/" + target["slug"] + "/", "post", target))
    requests.extend((SITE_URL + path, "retired", None) for path in RETIRED_PATHS)
    pages = [inspect_page(fetcher(url), kind, target, date_text, logo["url"], schema_expectations)
             for url, kind, target in requests]
    if baseline is not None:
        previous = {item.get("requested_url"): item for item in baseline.get("pages", []) if item.get("readable") is True}
        for page in pages:
            old = previous.get(page["requested_url"])
            if old and page["readable"]:
                same = (old.get("redirects") == page.get("redirects") and old.get("final_url") == page.get("final_url")
                        and old.get("canonical") == page.get("canonical"))
                page["checks"].append(check("baseline_url_preservation", same))
                if not same:
                    page["status"] = "failed"
    asset = fetcher(logo["url"])
    raw = asset.get("body", b"")
    dimensions = png_dimensions(raw)
    asset_ok = (asset.get("status_code") == 200 and not asset.get("error") and dimensions is not None
                and asset.get("final_url") == logo["url"] and "image/png" in asset.get("headers", {}).get("content-type", "")
                and dimensions[0] >= logo["min_width"] and dimensions[1] >= logo["min_height"]
                and not re.search(r"(?:^|[\s,:;])(?:noindex|none)(?:$|[\s,;])",
                                  asset.get("headers", {}).get("x-robots-tag", ""), re.I))
    logo_result = {key: value for key, value in asset.items() if key not in {"body", "headers"}}
    logo_result.update(status="passed" if asset_ok else ("incomplete" if asset.get("status_code") != 200 or asset.get("error") else "failed"),
                       dimensions=list(dimensions) if dimensions else None,
                       check="logo_accessible_png_and_minimum_dimensions", minimum=[logo["min_width"], logo["min_height"]])
    statuses = [item["status"] for item in pages] + [logo_result["status"]]
    status = "incomplete" if "incomplete" in statuses else "failed" if "failed" in statuses else "passed"
    return {"schema_version": 1, "site_url": SITE_URL, "issue": 19, "plan_sha256": digest(plan),
            "checked_at": datetime.now(timezone.utc).isoformat(), "status": status,
            "verification": {"public_html": status == "passed"}, "pages": pages, "logo": logo_result,
            "baseline_supplied": baseline is not None,
            "notes": ["Kun offentlige GET-forespørgsler; ingen WordPress-ændringer.",
                      "Shop og gamle kategorier forventes at ende på forsiden, observeret 11/12 2026.",
                      "Uden læsbar baseline er redirectkædens historiske lighed ikke dokumenteret.",
                      "Tom alt er tilladt for dekorative billeder; motivbeskrivelse og CSS-synlighed kræver visuel kontrol."]}


def certify(manifest: dict[str, Any], report: dict[str, Any], plan: dict[str, Any]) -> dict[str, Any]:
    if not isinstance(manifest, dict) or not isinstance(report, dict):
        raise ValueError("Manifest og rapport skal være objekter")
    verification = manifest.get("verification", {})
    pages = report.get("pages", [])
    expected_urls = {SITE_URL + "/", *(SITE_URL + path for path in RETIRED_PATHS),
                     *(SITE_URL + "/" + target["slug"] + "/" for target in plan["posts"])}
    complete_pages = (isinstance(pages, list) and all(isinstance(page, dict) for page in pages) and len(pages) == len(expected_urls)
                      and {page.get("requested_url") for page in pages} == expected_urls
                      and all(page.get("readable") is True and page.get("status") == "passed"
                              and page.get("checks") and all(item.get("status") == "passed" for item in page["checks"])
                              for page in pages))
    if complete_pages:
        for page in pages:
            required = {"document_title", "jsonld_valid", "final_url", "canonical", "image_alt_attributes", "indexability_directives"}
            if page["requested_url"] == SITE_URL + "/":
                required.add("organization_logo")
                if plan.get("schema_expectations"):
                    required.add("schema_expectations")
            elif page["requested_url"] in {SITE_URL + path for path in RETIRED_PATHS}:
                required |= {"redirect_present", "closed_shop_no_commercial_schema"}
            else:
                target = next(item for item in plan["posts"] if SITE_URL + "/" + item["slug"] + "/" == page["requested_url"])
                required |= {key for key in ("rank_math_title", "rank_math_description") if key in target}
                if plan.get("schema_expectations"):
                    required.add("schema_expectations")
                if "post_title" in target:
                    required.add("post_h1")
                if "expected_numbered_headings" in target:
                    required.add("numbered_ideas")
                required |= {f"content_replacement_{index + 1}" for index in range(len(target.get("content_replacements", [])))}
            if not required <= {item.get("name") for item in page["checks"]}:
                complete_pages = False
    if (manifest.get("schema_version") != 1 or manifest.get("site_url") != SITE_URL
            or manifest.get("issue") != 19 or manifest.get("status") != "applied_verified"
            or not isinstance(verification, dict) or verification.get("wordpress_readback") is not True
            or manifest.get("plan_sha256") != digest(plan) or not complete_pages
            or report.get("logo", {}).get("status") != "passed"
            or report.get("site_url") != SITE_URL or report.get("schema_version") != 1 or report.get("issue") != 19
            or report.get("plan_sha256") != digest(plan) or report.get("status") != "passed"
            or report.get("verification", {}).get("public_html") is not True):
        raise ValueError("Manifest kræver apply, WordPress-readback, samme plan og bestået offentlig kontrol")
    instants = []
    for key, value in (("applied_at", manifest.get("applied_at")), ("verified_at", manifest.get("verified_at")),
                       ("checked_at", report.get("checked_at"))):
        instant = datetime.fromisoformat(str(value).replace("Z", "+00:00"))
        if instant.utcoffset() is None:
            raise ValueError(f"{key} mangler tidszone")
        instants.append(instant)
    if not instants[0] <= instants[1] <= instants[2] <= datetime.now(timezone.utc):
        raise ValueError("Manifestets tidsrækkefølge er ugyldig")
    result = copy.deepcopy(manifest)
    result["verification"]["public_html"] = True
    result["live_verified_at"] = report["checked_at"]
    return result


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--plan", type=Path, default=DEFAULT_PLAN)
    parser.add_argument("--baseline", type=Path, help="Tidligere JSON fra dette værktøj; kun læsbar URL-evidens sammenlignes")
    parser.add_argument("--manifest", type=Path, help="Certificér kun efter alle offentlige checks er bestået")
    parser.add_argument("--timeout", type=int, default=20)
    args = parser.parse_args(argv)
    try:
        if not 1 <= args.timeout <= 60:
            raise ValueError("Timeout skal være 1–60 sekunder")
        plan = json.loads(args.plan.read_text(encoding="utf-8"))
        baseline = json.loads(args.baseline.read_text(encoding="utf-8")) if args.baseline else None
        original = args.manifest.read_text(encoding="utf-8") if args.manifest else None
        manifest = json.loads(original) if original else None
        if manifest is not None and not isinstance(manifest, dict):
            raise ValueError("Manifest skal være et JSON-objekt")
        date_text = None
        if manifest and manifest.get("applied_at"):
            instant = datetime.fromisoformat(manifest["applied_at"].replace("Z", "+00:00"))
            if instant.utcoffset() is None:
                raise ValueError("applied_at mangler tidszone")
            date_text = instant.astimezone(ZoneInfo("Europe/Copenhagen")).strftime("%B %d, %Y").replace(" 0", " ")
        report = verify(plan, lambda url: fetch(url, args.timeout), baseline, date_text)
        if manifest is not None:
            report["manifest_updated"] = False
            try:
                certified = certify(manifest, report, plan)
                if args.manifest.read_text(encoding="utf-8") != original:
                    raise ValueError("Manifestet blev ændret under målingen; intet overskrevet")
                fd, temporary = tempfile.mkstemp(prefix=".seo-public-", dir=args.manifest.parent)
                try:
                    with os.fdopen(fd, "w", encoding="utf-8") as handle:
                        json.dump(certified, handle, ensure_ascii=False, indent=2)
                        handle.write("\n")
                    os.replace(temporary, args.manifest)
                    args.manifest.chmod(0o600)
                finally:
                    if os.path.exists(temporary):
                        os.unlink(temporary)
                report["manifest_updated"] = True
            except (ValueError, TypeError, KeyError) as exc:
                report["manifest_error"] = str(exc)
                if report["status"] == "passed":
                    report["status"] = "failed"
        print(json.dumps(report, ensure_ascii=False, indent=2))
        return {"passed": 0, "failed": 1, "incomplete": 2}[report["status"]]
    except (OSError, ValueError, TypeError, KeyError) as exc:
        print(json.dumps({"status": "incomplete", "verification": {"public_html": False}, "error": str(exc)}, ensure_ascii=False))
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
