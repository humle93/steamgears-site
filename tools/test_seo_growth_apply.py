#!/usr/bin/env python3
"""Regressionstests for issue #19; ingen netværk eller WordPress-skrivninger."""
from __future__ import annotations

import copy
import io
import json
from pathlib import Path
import shutil
import stat
import subprocess
import tempfile
import unittest
from unittest import mock

import seo_growth_apply as seo


def plan_fixture():
    return {
        "schema_version": 1,
        "site_url": seo.SITE_URL,
        "logo": {
            "media_id": 1028, "url": seo.SITE_URL + "/wp-content/uploads/2026/11/logo-mark.png",
            "min_width": 112, "min_height": 112,
        },
        "posts": [{
            "id": 15, "slug": "steampunk-costume-ideas",
            "post_title": "2 Steampunk Costume Ideas",
            "rank_math_title": "2 Steampunk Costume Ideas",
            "rank_math_description": (
                "15 steampunk costume ideas with the key pieces for each — "
                "airship captain, mad scientist, sky pirate and more, plus budget shortcuts."
            ),
            "expected_numbered_headings": 2,
            "content_replacements": [
                ["Old copy", "Useful copy"],
                ["Last updated: December 10, 2026.", "Last updated: {{updated_date}}."],
            ],
        }],
    }


def snapshot_fixture():
    return {
        "site_url": seo.SITE_URL, "rank_math_active": True,
        "site_logo": "23", "site_icon": "24",
        "logo": {"url_exists": False, "url": "", "id_exists": False, "id": ""},
        "media": {
            "id": 1028, "type": "attachment", "mime": "image/png",
            "url": seo.SITE_URL + "/wp-content/uploads/2026/11/logo-mark.png",
            "width": 512, "height": 512,
        },
        "posts": [{
            "id": 15, "slug": "steampunk-costume-ideas", "status": "publish", "type": "post",
            "title": "30+ Ideas",
            "content": (
                "<!-- wp:html -->\n<h2>2 Costume ideas</h2>"
                "<h3>1. Captain</h3><h3>2. Scientist</h3>"
                "<p>Old copy</p><p>Last updated: December 10, 2026.</p>\n<!-- /wp:html -->"
            ),
            "modified_gmt": "2026-12-10 12:00:00",
            "permalink": seo.SITE_URL + "/steampunk-costume-ideas/",
            "meta": {
                "rank_math_title": {"exists": False, "value": ""},
                "rank_math_description": {"exists": False, "value": ""},
                "rank_math_canonical_url": {"exists": True, "value": seo.SITE_URL + "/steampunk-costume-ideas/"},
            },
        }],
    }


def expected_after():
    after = snapshot_fixture()
    target = plan_fixture()["posts"][0]
    after["posts"][0]["title"] = "2 Steampunk Costume Ideas"
    after["posts"][0]["content"] = after["posts"][0]["content"].replace(
        "Old copy", "Useful copy").replace("December 10, 2026", "December 11, 2026")
    after["posts"][0]["modified_gmt"] = "2026-12-11 12:00:00"
    after["posts"][0]["meta"]["rank_math_title"] = {"exists": True, "value": "2 Steampunk Costume Ideas"}
    after["posts"][0]["meta"]["rank_math_description"] = {"exists": True, "value": target["rank_math_description"]}
    after["logo"] = {
        "url_exists": True, "url": plan_fixture()["logo"]["url"],
        "id_exists": True, "id": "1028",
    }
    return after


class FakeClient:
    def __init__(self, before=None, after=None, apply_error=None):
        self.before = snapshot_fixture() if before is None else before
        self.after = expected_after() if after is None else after
        self.apply_error = apply_error
        self.calls = []
        self.applied = False

    def execute(self, php):
        self.calls.append(php)
        if "$payload = " in php:
            if self.apply_error:
                raise self.apply_error
            self.applied = True
            return {"applied": True, "cache_flushed": True}
        return copy.deepcopy(self.after if self.applied else self.before)


class PlanTests(unittest.TestCase):
    def test_numeric_promise_requires_matching_evidence(self):
        plan = plan_fixture()
        self.assertEqual(seo.validate_plan(plan), [])
        plan["posts"][0]["post_title"] = "30 Steampunk Costume Ideas"
        self.assertTrue(any("andet antal" in error for error in seo.validate_plan(plan)))

    def test_schema_expectations_and_v2_plan_validate(self):
        plan = plan_fixture()
        plan["schema_expectations"] = {
            "organization_id": seo.SITE_URL + "/#organization",
            "organization_definitions": 1,
            "website_id": seo.SITE_URL + "/#website",
            "website_definitions": 1,
            "forbidden_organization_ids": [seo.SITE_URL + "/#editorial-organization"],
        }
        self.assertEqual(seo.validate_plan(plan), [])
        for key, value in (("organization_definitions", 0), ("website_id", "http://example.com/#website"),
                           ("unknown", 1)):
            broken = copy.deepcopy(plan)
            broken["schema_expectations"][key] = value
            self.assertTrue(seo.validate_plan(broken), key)
        draft_path = Path(__file__).resolve().parent.parent / "data/seo-growth-plan-v2-draft.json"
        self.assertEqual(seo.validate_plan(json.loads(draft_path.read_text(encoding="utf-8"))), [])

    def test_status_values_and_draft_apply_guard(self):
        plan = plan_fixture()
        for status in ("active", "draft"):
            plan["status"] = status
            self.assertEqual(seo.validate_plan(plan), [], status)
        plan["status"] = "published"
        self.assertTrue(any("status" in error for error in seo.validate_plan(plan)))

    def test_load_plan_requires_active_for_apply(self):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "plan.json"
            plan = plan_fixture()
            plan["status"] = "draft"
            path.write_text(json.dumps(plan), encoding="utf-8")
            with self.assertRaisesRegex(seo.SEOError, "status draft"):
                seo.load_plan(path, require_active=True)
            self.assertEqual(seo.load_plan(path)["status"], "draft")
            plan["status"] = "active"
            path.write_text(json.dumps(plan), encoding="utf-8")
            self.assertEqual(seo.load_plan(path, require_active=True)["status"], "active")

    def test_forbidden_fields_and_duplicate_ids_rejected(self):
        plan = plan_fixture()
        plan["posts"][0]["post_status"] = "publish"
        plan["posts"].append(copy.deepcopy(plan["posts"][0]))
        errors = seo.validate_plan(plan)
        self.assertTrue(any("forbudte" in error for error in errors))
        self.assertTrue(any("gentaget" in error for error in errors))

    def test_numbered_headings_ignore_summary_heading(self):
        raw = snapshot_fixture()["posts"][0]["content"]
        result = seo.transform_content(raw, plan_fixture()["posts"][0], "December 11, 2026")
        self.assertIn("Useful copy", result)
        self.assertIn("December 11, 2026", result)
        with self.assertRaises(seo.SEOError):
            seo.transform_content(raw.replace("2. Scientist", "3. Scientist"), plan_fixture()["posts"][0], "December 11, 2026")

    def test_raw_blocks_preserved_and_next_day_rerun_is_idempotent(self):
        target = plan_fixture()["posts"][0]
        once = seo.transform_content(snapshot_fixture()["posts"][0]["content"], target, "December 11, 2026")
        twice = seo.transform_content(once, target, "December 12, 2026")
        self.assertEqual(once, twice)
        self.assertEqual(once.count("<!-- wp:html -->"), 1)
        self.assertTrue(once.endswith("<!-- /wp:html -->"))

    def test_date_only_does_not_fake_content_freshness(self):
        target = {"id": 15, "content_replacements": [["Last updated: December 10, 2026.", "Last updated: {{updated_date}}."]]}
        raw = "<p>Last updated: December 10, 2026.</p>"
        self.assertEqual(raw, seo.transform_content(raw, target, "December 11, 2026"))

    def test_material_claim_in_date_line_is_not_skipped(self):
        target = {"id": 15, "content_replacements": [[
            "Tested in our lab. Last updated: December 10, 2026.",
            "Costume inspiration. Last updated: {{updated_date}}.",
        ]]}
        after = seo.transform_content("<p>Tested in our lab. Last updated: December 10, 2026.</p>", target, "December 11, 2026")
        self.assertIn("Costume inspiration. Last updated: December 11, 2026.", after)
        self.assertEqual(after, seo.transform_content(after, target, "December 12, 2026"))

    def test_new_material_edit_can_refresh_already_migrated_date(self):
        target = {"id": 15, "content_replacements": [
            ["Old copy", "Useful copy"],
            ["Last updated: December 10, 2026.", "Last updated: {{updated_date}}."],
        ]}
        after = seo.transform_content("<p>Old copy</p><p>Last updated: December 11, 2026.</p>", target, "December 12, 2026")
        self.assertEqual(after, "<p>Useful copy</p><p>Last updated: December 12, 2026.</p>")

    def test_known_multiple_visible_and_schema_text_replaced_together(self):
        raw = '<h3>Old question?</h3><script type="application/ld+json">{"name":"Old question?"}</script>'
        target = {"id": 798, "content_replacements": [["Old question?", "New question?", 2]]}
        after = seo.transform_content(raw, target, "December 11, 2026")
        self.assertEqual(after.count("New question?"), 2)
        self.assertEqual(after, seo.transform_content(after, target, "December 12, 2026"))
        with self.assertRaises(seo.SEOError):
            seo.transform_content(raw + "<p>Old question?</p>", target, "December 11, 2026")

    def test_partial_preexisting_faq_does_not_pass_idempotence(self):
        target = {"id": 798, "content_replacements": [["Old question?", "New question?", 2]]}
        # Schema alene opfylder ikke planen: det synlige spørgsmål skal også være der.
        raw = '<script type="application/ld+json">{"name":"New question?"}</script>'
        with self.assertRaisesRegex(seo.SEOError, "forventede antal"):
            seo.transform_content(raw, target, "December 12, 2026")
        with self.assertRaisesRegex(seo.SEOError, "forventede antal"):
            seo.transform_content(raw + '<h3>New question?</h3><p>New question?</p>', target, "December 12, 2026")

    def test_idempotence_deduplicates_equivalent_entities(self):
        target = {"id": 798, "content_replacements": [["Old copy", "Brass &amp; steel", 2]]}
        raw = '<h3>Brass &amp; steel</h3><p>Brass & steel</p>'
        self.assertEqual(raw, seo.transform_content(raw, target, "December 12, 2026"))

    def test_deletion_and_entity_variant_are_idempotent(self):
        raw = "<h2>Remove me</h2><p>Brass & steel</p>"
        target = {"id": 798, "content_replacements": [
            ["<h2>Remove me</h2>", ""], ["Brass &amp; steel", "Brass and steel"],
        ]}
        after = seo.transform_content(raw, target, "December 11, 2026")
        self.assertEqual(after, "<p>Brass and steel</p>")
        self.assertEqual(after, seo.transform_content(after, target, "December 12, 2026"))

    def test_missing_source_and_duplicate_source_stop_preflight(self):
        target = {"id": 798, "content_replacements": [["Old copy", "Useful copy"]]}
        for raw in ("Different copy", "Old copy Old copy"):
            with self.subTest(raw=raw), self.assertRaises(seo.SEOError):
                seo.transform_content(raw, target, "December 11, 2026")

    def test_append_marker_does_not_duplicate_and_rejects_drift(self):
        target = {"id": 798, "content_append": {
            "marker": "<!-- sg-seo-growth-19:comparison -->",
            "html": "<h2>Style comparison</h2><p>Useful answer.</p>",
        }}
        once = seo.transform_content("<p>Intro</p>", target, "December 11, 2026")
        self.assertEqual(once, seo.transform_content(once, target, "December 12, 2026"))
        with self.assertRaises(seo.SEOError):
            seo.transform_content(once.replace("Useful answer.", "Changed answer."), target, "December 12, 2026")


class PreflightTests(unittest.TestCase):
    def test_apply_rejects_draft_plan_before_reading_site(self):
        plan = plan_fixture()
        plan["status"] = "draft"
        client = FakeClient()
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "run"
            with self.assertRaisesRegex(seo.SEOError, "status draft"):
                seo.run_apply(client, plan, output)
            self.assertEqual(client.calls, [])
            self.assertFalse(output.exists())

    def test_apply_cli_rejects_draft_before_novamira_lookup(self):
        plan = plan_fixture()
        plan["status"] = "draft"
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "plan.json"
            path.write_text(json.dumps(plan), encoding="utf-8")
            with mock.patch.object(seo, "find_novamira") as finder, \
                    mock.patch.object(seo.sys, "argv", ["seo_growth_apply.py", "--apply", "--plan", str(path)]), \
                    mock.patch.object(seo.sys, "stderr", new_callable=io.StringIO):
                self.assertEqual(seo.main(), 2)
                finder.assert_not_called()

    def test_wrong_slug_draft_or_canonical_route_blocks_all_writes(self):
        for key, value in (("slug", "different"), ("status", "draft"), ("permalink", seo.SITE_URL + "/new/")):
            snapshot = snapshot_fixture()
            snapshot["posts"][0][key] = value
            client = FakeClient(before=snapshot)
            with tempfile.TemporaryDirectory() as directory:
                output = Path(directory) / "run"
                with self.subTest(key=key), self.assertRaises(seo.SEOError):
                    seo.run_apply(client, plan_fixture(), output)
                self.assertEqual(len(client.calls), 1)
                self.assertFalse(output.exists())

    def test_invalid_logo_fails_before_any_change(self):
        snapshot = snapshot_fixture()
        snapshot["media"]["width"] = 80
        with self.assertRaises(seo.SEOError):
            seo.build_changes(plan_fixture(), snapshot, "December 11, 2026")

    def test_existing_branding_preserved_and_noted(self):
        snapshot = snapshot_fixture()
        snapshot["logo"] = {"url_exists": True, "url": seo.SITE_URL + "/current-logo.png", "id_exists": True, "id": "99"}
        changes = seo.build_changes(plan_fixture(), snapshot, "December 11, 2026")
        self.assertEqual(changes["logo"], {})
        self.assertIn("beva", changes["notes"][0].lower())
        self.assertNotIn("site_logo", changes)
        self.assertNotIn("site_icon", changes)

    def test_other_site_and_inactive_rankmath_fail(self):
        for key, value in (("site_url", "https://example.com"), ("rank_math_active", False)):
            snapshot = snapshot_fixture()
            snapshot[key] = value
            with self.subTest(key=key), self.assertRaises(seo.SEOError):
                seo.build_changes(plan_fixture(), snapshot, "December 11, 2026")

    def test_verification_detects_canonical_slug_and_silent_content_failures(self):
        changes = seo.build_changes(plan_fixture(), snapshot_fixture(), "December 11, 2026")
        seo.verify_snapshot(snapshot_fixture(), expected_after(), changes)
        for field in ("canonical", "slug", "content", "site_icon"):
            after = expected_after()
            if field == "canonical":
                after["posts"][0]["meta"]["rank_math_canonical_url"]["value"] = seo.SITE_URL + "/wrong/"
            elif field == "site_icon":
                after[field] = "1028"
            else:
                after["posts"][0][field] = "wrong"
            with self.subTest(field=field), self.assertRaises(seo.SEOError):
                seo.verify_snapshot(snapshot_fixture(), after, changes)


class ResponseTests(unittest.TestCase):
    def test_documented_cli_and_nested_mcp_contracts(self):
        payload = {"site_url": seo.SITE_URL, "posts": []}
        direct = {"ok": True, "data": {"success": True, "return_value": payload}}
        self.assertEqual(seo.unwrap_response(direct), payload)
        nested = {"result": {"content": [{"type": "text", "text": json.dumps(direct)}]}}
        self.assertEqual(seo.unwrap_response(nested), payload)

    def test_every_failure_envelope_is_rejected(self):
        errors = [
            {"ok": False}, {"ok": True, "data": {"success": False}},
            {"data": {"exit_code": 1, "stdout": "success"}},
            {"result": {"isError": True}},
            {"data": {"return_value": {"error": {"code": "rejected"}}}},
            {"content": [{"type": "text", "text": "not JSON"}]},
        ]
        for error in errors:
            with self.subTest(error=error), self.assertRaises(seo.SEOError):
                seo.unwrap_response(error)

    def test_cli_uses_private_file_and_explicit_json_confirmation(self):
        observed = {}
        def fake_run(argv, **kwargs):
            path = Path(argv[-1][1:])
            observed["mode"] = stat.S_IMODE(path.stat().st_mode)
            observed["payload"] = json.loads(path.read_text())
            observed["argv"] = argv
            self.assertEqual(kwargs["timeout"], 60)
            return subprocess.CompletedProcess(argv, 0, json.dumps({"ok": True, "data": {"success": True, "return_value": {"applied": True}}}), "")
        with mock.patch.object(seo.subprocess, "run", side_effect=fake_run):
            self.assertTrue(seo.Novamira("/usr/local/bin/novamira").execute("return array();")["applied"])
        self.assertEqual(observed["mode"], 0o600)
        self.assertEqual(observed["payload"]["code"], "return array();")
        self.assertIn("--json", observed["argv"])
        self.assertIn("--yes", observed["argv"])
        self.assertNotIn("return array();", observed["argv"])

    def test_timeout_and_process_failure_do_not_echo_secret_output(self):
        with mock.patch.object(seo.subprocess, "run", side_effect=subprocess.TimeoutExpired("novamira", 60)):
            with self.assertRaisesRegex(seo.SEOError, "ukendt"):
                seo.Novamira("novamira").execute("return array();")
        with mock.patch.object(seo.subprocess, "run", return_value=subprocess.CompletedProcess([], 3, "SECRET", "SECRET")):
            with self.assertRaises(seo.SEOError) as error:
                seo.Novamira("novamira").execute("return array();")
            self.assertNotIn("SECRET", str(error.exception))


class ExecutionTests(unittest.TestCase):
    @mock.patch.object(seo, "updated_date", return_value="December 11, 2026")
    def test_apply_crossing_gsc_midnight_records_first_possible_write(self, _date):
        # December PST-midnat er 08:00 UTC. Før-perioden skal stoppe før
        # 10/12, hvor den første skrivning allerede kan være synlig.
        times = [
            "2026-12-11T07:59:58+00:00", "2026-12-11T07:59:59+00:00",
            "2026-12-11T08:00:01+00:00", "2026-12-11T08:00:02+00:00",
        ]
        with tempfile.TemporaryDirectory() as directory, mock.patch.object(seo, "utc_now", side_effect=times):
            manifest = seo.run_apply(FakeClient(), plan_fixture(), Path(directory) / "run")
        self.assertEqual(manifest["applied_at"], times[1])
        self.assertEqual(manifest["applied_at"], manifest["attempted_at"])
        self.assertEqual(manifest["apply_completed_at"], times[2])
        self.assertEqual(manifest["verified_at"], times[3])
        self.assertLess(manifest["applied_at"], manifest["apply_completed_at"])

    @mock.patch.object(seo, "updated_date", return_value="December 11, 2026")
    def test_backup_before_apply_and_manifest_never_claims_public_html(self, _date):
        client = FakeClient()
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "run"
            def execute(php):
                if "$payload = " in php:
                    self.assertTrue((output / "backup.json").exists())
                    self.assertEqual(json.loads((output / "manifest.json").read_text())["status"], "applying")
                return FakeClient.execute(client, php)
            client.execute = execute
            manifest = seo.run_apply(client, plan_fixture(), output)
            self.assertEqual(manifest["status"], "applied_verified")
            self.assertEqual(manifest["verification"], {"wordpress_readback": True, "public_html": False})
            self.assertNotIn("live_verified_at", manifest)
            self.assertEqual(len(client.calls), 3)
            self.assertEqual(stat.S_IMODE((output / "backup.json").stat().st_mode), 0o600)

    @mock.patch.object(seo, "updated_date", return_value="December 12, 2026")
    def test_idempotent_rerun_has_no_write_and_no_new_deployment_date(self, _date):
        client = FakeClient(before=expected_after(), after=expected_after())
        with tempfile.TemporaryDirectory() as directory:
            manifest = seo.run_apply(client, plan_fixture(), Path(directory) / "run")
            self.assertFalse(client.applied)
            self.assertEqual(len(client.calls), 2)
            self.assertEqual(manifest["status"], "unchanged_verified")
            self.assertNotIn("applied_at", manifest)

    @mock.patch.object(seo, "updated_date", return_value="December 11, 2026")
    def test_partial_or_failed_write_is_recorded_and_never_reported_complete(self, _date):
        after = expected_after()
        after["posts"][0]["meta"]["rank_math_title"]["value"] = "old title"
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "run"
            with self.assertRaises(seo.SEOError):
                seo.run_apply(FakeClient(after=after), plan_fixture(), output)
            manifest = json.loads((output / "manifest.json").read_text())
            self.assertEqual(manifest["status"], "verification_failed")
            self.assertFalse(manifest["verification"]["wordpress_readback"])

    @mock.patch.object(seo, "updated_date", return_value="December 11, 2026")
    def test_remote_failure_retains_backup_without_retry(self, _date):
        client = FakeClient(apply_error=seo.SEOError("Remote command rejected"))
        with tempfile.TemporaryDirectory() as directory:
            output = Path(directory) / "run"
            with self.assertRaises(seo.SEOError):
                seo.run_apply(client, plan_fixture(), output)
            self.assertEqual(len(client.calls), 2)
            self.assertEqual(json.loads((output / "manifest.json").read_text())["status"], "failed")
            self.assertTrue((output / "backup.json").exists())


class AuditTests(unittest.TestCase):
    def test_alt_attribute_parser_handles_spacing_case_and_decoration(self):
        markup = '<IMG src="a" ALT = "caption"><img src="b" alt=""><img src="c"><img src="d" alt>'
        self.assertEqual(seo.count_missing_alt(markup), (2, 4))

    def test_external_prefix_host_is_not_treated_as_internal(self):
        self.assertIsNone(seo.internal_path("https://steamgears.eu.example.org/missing/"))
        self.assertIsNone(seo.internal_path("//example.org/missing/"))
        self.assertEqual(seo.internal_path("/guide/?x=1#heading"), "/guide/")
        self.assertEqual(seo.internal_path("../guide/", seo.SITE_URL + "/start/"), "/guide/")

    def test_unknown_rest_paths_are_not_claimed_to_be_broken(self):
        report = seo.analyze_site({}, [{
            "id": 15, "slug": "guide", "link": seo.SITE_URL + "/guide/",
            "featured_media": 1,
            "content": {"rendered": '<a href="/old/redirect/?x=1">old</a><a href="/shop/">shop</a><img src="a" alt="">'},
        }], [], [])
        self.assertIn("/old/redirect/", report["unresolved_internal_links"])
        self.assertNotIn("broken_internal_links", report)
        self.assertEqual(report["missing_alt"], [])
        self.assertEqual(report["empty_alt_for_visual_review"][0]["empty"], 1)
        self.assertEqual(report["legacy_shop_links"][0]["targets"], ["/shop/"])


PHP_STUBS = r"""
define('RANK_MATH_VERSION', 'fixture');
$options = array('site_logo' => $state['site_logo'], 'site_icon' => $state['site_icon'],
                 'rank-math-options-titles' => array('unrelated_setting' => 'preserve me'),
                 'rank_math_titles' => array('knowledgegraph_logo' => 'unused-option-sentinel'));
foreach (array('url' => 'knowledgegraph_logo', 'id' => 'knowledgegraph_logo_id') as $key => $option) {
    if ($state['logo'][$key . '_exists']) $options['rank-math-options-titles'][$option] = $state['logo'][$key];
}
$writes = array();
function current_user_can($capability, $id = null) { return true; }
function get_option($key, $default = false) { global $options; return $options[$key] ?? $default; }
function update_option($key, $value) {
    global $options, $writes; $options[$key] = $value; $writes[] = 'option:' . $key; return true;
}
function add_option($key, $value, $unused = '', $autoload = false) {
    global $options; if (array_key_exists($key, $options)) return false; $options[$key] = $value; return true;
}
function delete_option($key) { global $options; unset($options[$key]); return true; }
function get_post($id) {
    global $state;
    if ($id === $state['media']['id']) {
        return (object)array('ID' => $id, 'post_type' => 'attachment', 'post_mime_type' => $state['media']['mime']);
    }
    foreach ($state['posts'] as $p) if ($p['id'] === $id) {
        return (object)array('ID' => $p['id'], 'post_name' => $p['slug'], 'post_status' => $p['status'],
            'post_type' => $p['type'], 'post_title' => $p['title'], 'post_content' => $p['content'],
            'post_modified_gmt' => $p['modified_gmt']);
    }
    return null;
}
function get_post_meta($id, $key, $single = true) {
    global $state; foreach ($state['posts'] as $p) if ($p['id'] === $id) return $p['meta'][$key]['value'] ?? '';
    return '';
}
function metadata_exists($type, $id, $key) {
    global $state; foreach ($state['posts'] as $p) if ($p['id'] === $id) return $p['meta'][$key]['exists'] ?? false;
    return false;
}
function get_permalink($id) {
    global $state; foreach ($state['posts'] as $p) if ($p['id'] === $id) return $p['permalink']; return false;
}
function wp_get_attachment_url($id) { global $state; return $state['media']['url']; }
function wp_get_attachment_metadata($id) {
    global $state; return array('width' => $state['media']['width'], 'height' => $state['media']['height']);
}
function home_url($path) { global $state; return $state['site_url'] . $path; }
function untrailingslashit($value) { return rtrim($value, '/'); }
function wp_generate_uuid4() { return 'fixture-lock'; }
function wp_slash($value) { return is_array($value) ? array_map('wp_slash', $value) : (is_string($value) ? addslashes($value) : $value); }
function wp_update_post($fields, $errors = false) {
    global $state, $writes;
    foreach ($state['posts'] as &$p) if ($p['id'] === $fields['ID']) {
        foreach (array('post_title' => 'title', 'post_content' => 'content') as $key => $field) {
            if (array_key_exists($key, $fields)) $p[$field] = stripslashes($fields[$key]);
        }
        $p['modified_gmt'] = '2026-12-11 12:00:00';
        $writes[] = 'post:' . $p['id']; return $p['id'];
    }
    return 0;
}
function update_post_meta($id, $key, $value) {
    global $state, $writes; foreach ($state['posts'] as &$p) if ($p['id'] === $id) {
        $p['meta'][$key] = array('exists' => true, 'value' => stripslashes($value));
        $writes[] = 'meta:' . $key; return true;
    }
    return false;
}
function is_wp_error($result) { return false; }
function w3tc_flush_all() { global $writes; $writes[] = 'cache'; }
"""


class PHPExecutionTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.php = shutil.which('php')
        if not cls.php:
            candidate = seo.ROOT / 'tools/_deps/bin/php'
            cls.php = str(candidate) if candidate.is_file() else None
        if not cls.php:
            raise unittest.SkipTest('PHP ikke installeret; PHP-fixture kræver php CLI')

    def execute_php(self, before, php):
        source = '<?php\n$state = ' + seo.php_json(before) + ';\n' + PHP_STUBS
        source += '\ntry { $result = (function() {\n' + php + '\n})();'
        source += " echo json_encode(array('result'=>$result,'options'=>$options,'posts'=>$state['posts'],'writes'=>$writes));"
        source += " } catch (Throwable $e) { echo json_encode(array('error'=>$e->getMessage(),'options'=>$options,'writes'=>$writes)); }"
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / 'fixture.php'
            path.write_text(source)
            result = subprocess.run([self.php, str(path)], capture_output=True, text=True, timeout=15)
        self.assertEqual(result.returncode, 0, result.stderr)
        return json.loads(result.stdout)

    def test_snapshot_matches_python_preflight_types_and_values(self):
        before = snapshot_fixture()
        actual = self.execute_php(before, seo.snapshot_php(plan_fixture()))
        self.assertEqual(actual['result'], before)
        self.assertEqual(actual['writes'], [])

    def test_apply_executes_and_preserves_canonical_settings_and_raw_backslashes(self):
        before = snapshot_fixture()
        before['posts'][0]['content'] += r"<p>Don't strip C:\props\goggles or &amp; entities.</p>"
        changes = seo.build_changes(plan_fixture(), before, 'December 11, 2026')
        actual = self.execute_php(before, seo.apply_php(plan_fixture(), before, changes))
        self.assertEqual(actual['result'], {'applied': True, 'cache_flushed': True})
        self.assertEqual(actual['options']['site_logo'], before['site_logo'])
        self.assertEqual(actual['options']['site_icon'], before['site_icon'])
        self.assertEqual(actual['options']['rank-math-options-titles']['unrelated_setting'], 'preserve me')
        self.assertEqual(actual['options']['rank-math-options-titles']['knowledgegraph_logo'], plan_fixture()['logo']['url'])
        self.assertEqual(actual['options']['rank-math-options-titles']['knowledgegraph_logo_id'], 1028)
        self.assertEqual(actual['options']['rank_math_titles'], {'knowledgegraph_logo': 'unused-option-sentinel'})
        self.assertNotIn('sg_seo_growth_issue_19_lock', actual['options'])
        self.assertEqual(actual['posts'][0]['content'], changes['posts'][0]['fields']['post_content'])
        self.assertEqual(actual['posts'][0]['meta']['rank_math_canonical_url'], before['posts'][0]['meta']['rank_math_canonical_url'])

    def test_stale_snapshot_rejects_all_content_writes_and_releases_lock(self):
        before = snapshot_fixture()
        changes = seo.build_changes(plan_fixture(), before, 'December 11, 2026')
        current = copy.deepcopy(before)
        current['posts'][0]['title'] = 'Newer editorial change'
        actual = self.execute_php(current, seo.apply_php(plan_fixture(), before, changes))
        self.assertEqual(actual['error'], 'seo_growth_preflight_changed_no_writes')
        self.assertEqual(actual['writes'], [])
        self.assertNotIn('sg_seo_growth_issue_19_lock', actual['options'])


if __name__ == "__main__":
    unittest.main(verbosity=2)
