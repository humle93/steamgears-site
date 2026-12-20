"""Offline-regressioner: schema-referencer, WAF og falske live-godkendelser."""

import copy
from datetime import datetime, timedelta, timezone
import html
import io
import json
from pathlib import Path
import struct
import tempfile
import unittest
from unittest.mock import patch
import zlib

from seo_growth_verify import Document, RETIRED_PATHS, SITE_URL, certify, digest, inspect_page, main, organization_check, png_dimensions, schema_expectations_check, verify


LOGO = SITE_URL + "/wp-content/uploads/2026/11/logo-mark.png"
PLAN = {"schema_version": 1, "site_url": SITE_URL,
        "logo": {"media_id": 1028, "url": LOGO, "min_width": 112, "min_height": 112},
        "posts": [{"id": 15, "slug": "guide", "post_title": "2 Costume Ideas",
                   "rank_math_title": "2 Costume Ideas", "rank_math_description": "Two useful costume ideas.",
                   "expected_numbered_headings": 2,
                   "content_replacements": [["Old introduction.", "A useful introduction."],
                                            ["Old question?", "New question?"]]}]}
SCHEMA_EXPECTATIONS = {
    "organization_id": SITE_URL + "/#organization", "organization_definitions": 1,
    "website_id": SITE_URL + "/#website", "website_definitions": 1,
    "forbidden_organization_ids": [SITE_URL + "/#editorial-organization"],
}
PLAN_V2 = copy.deepcopy(PLAN)
PLAN_V2["schema_expectations"] = SCHEMA_EXPECTATIONS


def ld(value, **attrs):
    attributes = " ".join(f'{key}="{html.escape(value)}"' for key, value in attrs.items())
    return f'<script type="application/ld+json" {attributes}>{json.dumps(value)}</script>'


def document(url=SITE_URL + "/", body="", schemas="", title="Steamgears", description="Guide"):
    return (f'<html><head><title>{html.escape(title)}</title><link rel="canonical" href="{url}">'
            f'<meta name="description" content="{html.escape(description)}">{schemas}</head>'
            f'<body>{body}</body></html>')


def response(url, value, final=None, chain=None, status=200, mime="text/html; charset=UTF-8"):
    return {"requested_url": url, "final_url": final or url, "redirects": chain or [],
            "status_code": status, "headers": {"content-type": mime},
            "body": value.encode() if isinstance(value, str) else value, "error": None}


def org(logo=None, identity=SITE_URL + "/#organization"):
    return {"@type": "Organization", "@id": identity, "name": "Steamgears", "url": SITE_URL,
            "logo": logo if logo is not None else {"@id": SITE_URL + "/#logo"}}


def graph():
    return {"@context": "https://schema.org", "@graph": [org(),
            {"@type": "WebSite", "@id": SITE_URL + "/#website", "name": "Steamgears", "url": SITE_URL},
            {"@type": "ImageObject", "@id": SITE_URL + "/#logo", "url": LOGO}]}


def chunk(kind, data):
    return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data) & 0xFFFFFFFF)


def png(width=512, height=512):
    header = struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0)
    pixels = (b"\x00" + b"\x7f\x7f\x7f" * width) * height
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", header) + chunk(b"IDAT", zlib.compress(pixels)) + chunk(b"IEND", b"")


def fixtures():
    home = document(schemas=ld(graph(), id="rank-math-schema"))
    guide = document(SITE_URL + "/guide/", title="2 Costume Ideas", description="Two useful costume ideas.",
                     body='<h1>2 Costume Ideas</h1><p>A useful introduction.</p><h3>1. Captain</h3>'
                          '<h3>2. Inventor</h3><h3>New question?</h3><p>An answer.</p><img src="decoration.png" alt="">',
                     schemas=ld(graph()) + ld({"@type": "FAQPage", "mainEntity": [{"@type": "Question", "name": "New question?",
                                                                                "acceptedAnswer": {"@type": "Answer", "text": "An answer."}}]}))
    result = {SITE_URL + "/": response(SITE_URL + "/", home), SITE_URL + "/guide/": response(SITE_URL + "/guide/", guide),
              LOGO: response(LOGO, png(), mime="image/png")}
    for path in RETIRED_PATHS:
        url = SITE_URL + path
        result[url] = response(url, home, final=SITE_URL + "/", chain=[{"from": url, "status": 301, "to": SITE_URL + "/"}])
    return result


def manifest():
    now = datetime.now(timezone.utc)
    return {"schema_version": 1, "site_url": SITE_URL, "issue": 19, "status": "applied_verified",
            "plan_sha256": digest(PLAN), "applied_at": (now - timedelta(minutes=2)).isoformat(),
            "verified_at": (now - timedelta(minutes=1)).isoformat(),
            "verification": {"wordpress_readback": True, "public_html": False}, "notes": ["bevar"]}


class SchemaTests(unittest.TestCase):
    def test_graph_logo_id_resolves_across_scripts(self):
        value = ld(org()) + ld({"@type": "ImageObject", "@id": SITE_URL + "/#logo", "contentUrl": LOGO})
        self.assertEqual(organization_check(Document(document(schemas=value)), LOGO)["status"], "passed")

    def test_duplicate_same_identity_and_logo_is_reported_without_false_conflict(self):
        value = ld(graph()) + ld(org(LOGO))
        result = organization_check(Document(document(schemas=value)), LOGO)
        self.assertEqual(result["status"], "passed")
        self.assertEqual(result["entities"][0]["source_indexes"], [0, 1])

    def test_duplicate_conflicting_logo_fails(self):
        value = ld(graph()) + ld(org(SITE_URL + "/other.png"))
        self.assertEqual(organization_check(Document(document(schemas=value)), LOGO)["status"], "failed")

    def test_missing_and_circular_logo_references_fail(self):
        for value in [ld(org()), ld({"@graph": [org(), {"@id": SITE_URL + "/#logo", "url": {"@id": SITE_URL + "/#logo"}}]})]:
            self.assertEqual(organization_check(Document(document(schemas=value)), LOGO)["status"], "failed")

    def test_unrelated_org_does_not_inherit_site_logo_requirement(self):
        value = ld(graph()) + ld({"@type": "Organization", "@id": "https://example.org/#org", "name": "Example"})
        result = organization_check(Document(document(schemas=value)), LOGO)
        self.assertEqual(result["status"], "passed")
        self.assertEqual(result["unrelated_organizations"], 1)

    def test_invalid_jsonld_is_not_success(self):
        values = fixtures()
        values[SITE_URL + "/"]["body"] += b'<script type="application/ld+json">{broken}</script>'
        self.assertEqual(verify(PLAN, values.__getitem__)["status"], "failed")

    def test_schema_expectations_require_single_organization_and_website(self):
        base = ld(graph(), id="rank-math-schema")
        self.assertEqual(schema_expectations_check(Document(document(schemas=base)), LOGO, SCHEMA_EXPECTATIONS)["status"], "passed")
        duplicate_website = base + ld({"@type": "WebSite", "@id": SITE_URL + "/#website", "name": "SteamGears EU", "url": SITE_URL})
        self.assertEqual(schema_expectations_check(Document(document(schemas=duplicate_website)), LOGO, SCHEMA_EXPECTATIONS)["status"], "failed")
        editorial = base + ld({"@type": "Organization", "@id": SITE_URL + "/#editorial-organization", "name": "SteamGears EU", "url": SITE_URL, "logo": LOGO})
        self.assertEqual(schema_expectations_check(Document(document(schemas=editorial)), LOGO, SCHEMA_EXPECTATIONS)["status"], "failed")
        anonymous = base + ld({"@type": "Organization", "name": "Steamgears", "url": SITE_URL, "logo": LOGO})
        self.assertEqual(schema_expectations_check(Document(document(schemas=anonymous)), LOGO, SCHEMA_EXPECTATIONS)["status"], "failed")


class PublicChecksTests(unittest.TestCase):
    def setUp(self):
        self.values = fixtures()

    def run_report(self):
        return verify(PLAN, self.values.__getitem__)

    def replace_guide(self, old, new):
        page = self.values[SITE_URL + "/guide/"]
        page["body"] = page["body"].replace(old.encode(), new.encode())

    def test_valid_fixture_passes_including_decorative_empty_alt(self):
        self.assertEqual(self.run_report()["status"], "passed")

    def test_v2_schema_expectations_pass_clean_fixture_and_fail_duplicate_website(self):
        self.assertEqual(verify(PLAN_V2, self.values.__getitem__)["status"], "passed")
        self.values[SITE_URL + "/"] = response(SITE_URL + "/", document(
            schemas=ld(graph()) + ld({"@type": "WebSite", "@id": SITE_URL + "/#website",
                                      "name": "SteamGears EU", "url": SITE_URL})))
        self.assertEqual(verify(PLAN_V2, self.values.__getitem__)["status"], "failed")

    def test_http_and_waf_blocks_are_incomplete(self):
        for status, body in [(454, "blocked"), (403, "blocked"), (200, document(title="Checking your browser")), (500, "error")]:
            with self.subTest(status=status):
                self.values[SITE_URL + "/"] = response(SITE_URL + "/", body, status=status)
                report = self.run_report()
                self.assertEqual(report["status"], "incomplete")
                self.assertFalse(report["verification"]["public_html"])

    def test_non_html_200_cannot_pass(self):
        self.values[SITE_URL + "/"]["headers"]["content-type"] = "application/json"
        self.assertEqual(self.run_report()["status"], "incomplete")

    def test_noindex_or_none_in_meta_or_http_blocks_public_certification(self):
        for value in ["noindex, nofollow", "none", "NOINDEX", "max-snippet:-1, noindex"]:
            for name in ["robots", "googlebot"]:
                with self.subTest(name=name, value=value):
                    self.values = fixtures()
                    self.replace_guide("</head>", f'<meta name="{name}" content="{value}"></head>')
                    report = self.run_report()
                    self.assertEqual(report["status"], "failed")
                    with self.assertRaises(ValueError):
                        certify(manifest(), report, PLAN)
            self.values = fixtures()
            self.values[SITE_URL + "/guide/"]["headers"]["x-robots-tag"] = "googlebot: " + value
            report = self.run_report()
            self.assertEqual(report["status"], "failed")
            with self.assertRaises(ValueError):
                certify(manifest(), report, PLAN)

    def test_index_and_follow_directives_remain_valid(self):
        self.replace_guide("</head>", '<meta name="robots" content="index, follow, max-image-preview:large"></head>')
        self.assertEqual(self.run_report()["status"], "passed")

    def test_canonical_and_duplicate_canonical_fail(self):
        self.replace_guide('href="' + SITE_URL + '/guide/"', 'href="' + SITE_URL + '/wrong/"')
        self.assertEqual(self.run_report()["status"], "failed")

    def test_empty_canonical_cannot_resolve_to_current_url_as_a_pass(self):
        self.replace_guide('href="' + SITE_URL + '/guide/"', 'href=""')
        self.assertEqual(self.run_report()["status"], "failed")
        self.values = fixtures()
        self.replace_guide("</head>", '<link rel="canonical" href="' + SITE_URL + '/guide/"></head>')
        self.assertEqual(self.run_report()["status"], "failed")

    def test_title_h1_meta_and_idea_count_are_checked(self):
        for old, new in [("<title>2 Costume Ideas", "<title>30 Costume Ideas"),
                         ("<h1>2 Costume Ideas", "<h1>30 Costume Ideas"),
                         ("Two useful costume ideas.", "Stale description"),
                         ("<h3>2. Inventor", "<h3>3. Inventor")]:
            with self.subTest(old=old):
                self.values = fixtures()
                self.replace_guide(old, new)
                self.assertEqual(self.run_report()["status"], "failed")

    def test_updated_content_only_in_hidden_dom_or_script_does_not_pass(self):
        for hidden in ['<span hidden>A useful introduction.</span>', '<script>A useful introduction.</script>']:
            self.values = fixtures()
            self.replace_guide("<p>A useful introduction.</p>", hidden)
            self.assertEqual(self.run_report()["status"], "failed")

    def test_touched_faq_must_have_one_schema_and_one_visible_question(self):
        self.replace_guide('"name": "New question?"', '"name": "Old question?"')
        self.assertEqual(self.run_report()["status"], "failed")
        self.values = fixtures()
        self.replace_guide("<h3>New question?</h3>", "<h3>New question?</h3><h3>New question?</h3>")
        self.assertEqual(self.run_report()["status"], "failed")

    def test_unrelated_preexisting_faq_does_not_fail_touched_question(self):
        self.replace_guide("</body>", "<h3>An unrelated question?</h3></body>")
        self.assertEqual(self.run_report()["status"], "passed")

    def test_missing_alt_fails_while_empty_alt_is_allowed(self):
        self.replace_guide(' alt=""', "")
        self.assertEqual(self.run_report()["status"], "failed")

    def test_retired_urls_require_redirect_to_home_and_no_product_schema(self):
        url = SITE_URL + "/shop/"
        self.values[url]["redirects"] = []
        self.assertEqual(self.run_report()["status"], "failed")
        self.values = fixtures()
        self.values[url]["body"] += ld({"@type": "Product", "offers": {"@type": "Offer"}}).encode()
        self.assertEqual(self.run_report()["status"], "failed")

    def test_logo_access_type_size_and_noindex_are_checked(self):
        for key, value in [("body", b"not an image"), ("status_code", 404),
                           ("headers", {"content-type": "text/plain"}),
                           ("headers", {"content-type": "image/png", "x-robots-tag": "none"}),
                           ("headers", {"content-type": "image/png", "x-robots-tag": "noindex"})]:
            self.values = fixtures()
            self.values[LOGO][key] = value
            self.assertNotEqual(self.run_report()["status"], "passed")
        self.values = fixtures()
        self.values[LOGO]["body"] = png(111, 512)
        self.assertEqual(self.run_report()["status"], "failed")

    def test_truncated_crc_corrupt_and_bad_pixel_stream_png_are_rejected(self):
        valid = png()
        bad_crc = valid[:-1] + bytes([valid[-1] ^ 1])
        bad_stream = valid[:33] + chunk(b"IDAT", b"not zlib data") + chunk(b"IEND", b"")
        invalid_pixels = valid[:33] + chunk(b"IDAT", zlib.compress(b"short pixel data")) + chunk(b"IEND", b"")
        self.assertEqual(png_dimensions(valid), (512, 512))
        for value in [valid[:24], valid[:-12], valid[:-1], bad_crc, bad_stream, invalid_pixels]:
            with self.subTest(length=len(value)):
                self.assertIsNone(png_dimensions(value))
                self.values[LOGO]["body"] = value
                self.assertEqual(self.run_report()["status"], "failed")

    def test_baseline_redirect_change_is_not_silently_accepted(self):
        baseline = self.run_report()
        self.values[SITE_URL + "/shop/"]["redirects"][0]["status"] = 302
        self.assertEqual(verify(PLAN, self.values.__getitem__, baseline)["status"], "failed")


class ManifestTests(unittest.TestCase):
    def setUp(self):
        self.report = verify(PLAN, fixtures().__getitem__)

    def test_only_two_authorized_fields_change(self):
        original = manifest()
        updated = certify(original, self.report, PLAN)
        expected = copy.deepcopy(original)
        expected["verification"]["public_html"] = True
        expected["live_verified_at"] = self.report["checked_at"]
        self.assertEqual(updated, expected)
        self.assertFalse(original["verification"]["public_html"])

    def test_bad_status_hash_or_readback_prevents_certification(self):
        for key, value in [("status", "unchanged_verified"), ("plan_sha256", "wrong"), ("verification", {"wordpress_readback": False})]:
            wrong = manifest()
            wrong[key] = value
            with self.assertRaises(ValueError):
                certify(wrong, self.report, PLAN)

    def test_claimed_pass_without_pages_or_with_failed_check_is_rejected(self):
        report = copy.deepcopy(self.report)
        report["pages"] = []
        with self.assertRaises(ValueError):
            certify(manifest(), report, PLAN)
        report = copy.deepcopy(self.report)
        report["pages"][0]["checks"] = [item for item in report["pages"][0]["checks"] if item["name"] != "organization_logo"]
        with self.assertRaises(ValueError):
            certify(manifest(), report, PLAN)
        report = copy.deepcopy(self.report)
        report["pages"][0]["checks"][0]["status"] = "failed"
        with self.assertRaises(ValueError):
            certify(manifest(), report, PLAN)

    def test_out_of_order_timestamps_are_rejected(self):
        value = manifest()
        value["verified_at"] = (datetime.now(timezone.utc) + timedelta(days=1)).isoformat()
        with self.assertRaises(ValueError):
            certify(value, self.report, PLAN)

    def test_cli_waf_leaves_manifest_unchanged(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            plan_path, manifest_path = root / "plan.json", root / "manifest.json"
            plan_path.write_text(json.dumps(PLAN))
            original = json.dumps(manifest())
            manifest_path.write_text(original)
            with patch("seo_growth_verify.fetch", side_effect=lambda url, timeout: response(url, "blocked", status=454)), patch("sys.stdout", new_callable=io.StringIO) as stdout:
                code = main(["--plan", str(plan_path), "--manifest", str(manifest_path)])
            self.assertEqual(code, 2)
            self.assertEqual(manifest_path.read_text(), original)
            self.assertFalse(json.loads(stdout.getvalue())["manifest_updated"])


if __name__ == "__main__":
    unittest.main()
