"""Offline-regressioner for issue #19's perioder og eksportmåling."""

import copy
import unittest
from datetime import datetime, timezone

from seo_growth_measure import (
    PROPERTY,
    SITE_URL,
    compare_exports,
    deployment_from_manifest,
    measurement_plan,
    parse_date,
    parse_timestamp,
)


NOW = datetime(2027, 2, 15, 12, tzinfo=timezone.utc)


def plan(verified=True):
    return measurement_plan("2026-12-11T01:00:00+01:00", "2027-01-08", verified=verified, now=NOW)


def export(period, rows, **request):
    return {"siteUrl": PROPERTY, "settledThrough": "2027-01-08",
            "request": {**period, "dataState": "final", "type": "web", "dimensions": [], **request},
            "response": {"rows": rows}}


def metrics(clicks, impressions, position=10, keys=None):
    result = {"clicks": clicks, "impressions": impressions,
              "ctr": clicks / impressions if impressions else 0, "position": position}
    if keys is not None:
        result["keys"] = keys
    return result


class DateWindowTests(unittest.TestCase):
    def test_default_property_is_verified_url_prefix(self):
        self.assertEqual(PROPERTY, "https://steamgears.eu/")
        self.assertEqual(plan()["siteUrl"], PROPERTY)
        explicit_domain = measurement_plan("2026-12-11T00:00:00Z", "2027-01-08",
                                           property_url="sc-domain:steamgears.eu", now=NOW)
        self.assertEqual(explicit_domain["siteUrl"], "sc-domain:steamgears.eu")
        with self.assertRaises(ValueError):
            measurement_plan("2026-12-11T00:00:00Z", "2027-01-08",
                             property_url="sc-domain:example.com", now=NOW)

    def test_timezone_boundary_and_deployment_day_excluded(self):
        result = plan()
        self.assertEqual(result["excluded_deployment_date"], "2026-12-10")
        self.assertEqual(result["baseline"], {"startDate": "2026-11-12", "endDate": "2026-12-09"})
        self.assertEqual(result["followup"], {"startDate": "2026-12-11", "endDate": "2027-01-07"})
        self.assertEqual(result["status"], "ready")

    def test_dst_does_not_change_calendar_day_window_length(self):
        for timestamp in ("2026-03-08T09:00:00Z", "2026-11-01T09:30:00Z"):
            result = measurement_plan(timestamp, "2027-01-08", verified=True, now=NOW)
            for name in ("baseline", "followup"):
                period = result[name]
                self.assertEqual((parse_date(period["endDate"]) - parse_date(period["startDate"])).days, 27)

    def test_leap_year_and_year_boundary(self):
        result = measurement_plan("2024-02-29T12:00:00-08:00", "2024-04-01", verified=True, now=NOW)
        self.assertEqual(result["baseline"]["startDate"], "2024-02-01")
        self.assertEqual(result["followup"]["endDate"], "2024-03-28")

    def test_incomplete_followup_stays_pending(self):
        result = measurement_plan("2026-12-11T01:00:00+01:00", "2027-01-06", verified=True, now=NOW)
        self.assertEqual(result["status"], "pending")
        self.assertEqual(result["days_until_complete_data"], 1)

    def test_delayed_public_check_cannot_contaminate_baseline(self):
        result = measurement_plan("2026-12-12T12:00:00-08:00", "2027-01-10", verified=True,
                                  applied_at="2026-12-10T12:00:00-08:00", now=NOW)
        self.assertEqual(result["baseline"]["endDate"], "2026-12-09")
        self.assertEqual(result["followup"]["startDate"], "2026-12-13")
        self.assertEqual(result["excluded_transition"], {"startDate": "2026-12-10", "endDate": "2026-12-12"})
        with self.assertRaises(ValueError):
            measurement_plan("2026-12-10T12:00:00Z", "2027-01-10",
                             applied_at="2026-12-11T12:00:00Z", now=NOW)

    def test_manual_timestamp_never_counts_as_verified_deployment(self):
        result = plan(verified=False)
        self.assertEqual(result["status"], "needs_verified_deployment")
        with self.assertRaises(ValueError):
            compare_exports(result, {}, {})

    def test_incomplete_or_naive_dates_rejected(self):
        for invalid in ("2026-12", "20261211", "2026-12-11T12:00:00Z"):
            with self.assertRaises(ValueError):
                parse_date(invalid)
        for invalid in ("2026-12-11", "2026-12-11T12:00:00"):
            with self.assertRaises(ValueError):
                parse_timestamp(invalid)

    def test_future_deployment_and_unfinished_settled_day_rejected(self):
        with self.assertRaises(ValueError):
            measurement_plan("2028-01-01T00:00:00Z", "2027-01-08", now=NOW)
        for settled in ("2027-02-15", "2028-01-01"):
            with self.assertRaises(ValueError):
                measurement_plan("2026-12-11T00:00:00Z", settled, now=NOW)

    def test_requests_keep_totals_separate_and_exact_target_pairs(self):
        requests = plan()["requests"]["followup"]
        self.assertEqual(requests["property_totals"]["dimensions"], [])
        self.assertNotIn("dimensionFilterGroups", requests["property_totals"])
        pair = requests["inventor_outfit"]["dimensionFilterGroups"][0]["filters"]
        self.assertEqual([f["expression"] for f in pair], ["inventor outfit", SITE_URL + "/steampunk-mad-scientist-costume/"])
        self.assertEqual(len(requests["steampunk_gears"]["dimensionFilterGroups"][0]["filters"]), 1)
        self.assertTrue(all(r["dataState"] == "final" for r in requests.values()))


class ManifestTests(unittest.TestCase):
    def manifest(self):
        return {"schema_version": 1, "site_url": SITE_URL, "status": "applied_verified",
                "applied_at": "2026-12-10T12:00:00Z", "verified_at": "2026-12-10T12:01:00Z",
                "live_verified_at": "2026-12-10T12:02:00Z",
                "verification": {"wordpress_readback": True, "public_html": True}}

    def test_valid_manifest_uses_public_verification_instant(self):
        self.assertEqual(deployment_from_manifest(self.manifest()), "2026-12-10T12:02:00+00:00")

    def test_failed_unchanged_or_private_only_manifest_rejected(self):
        for status in ("failed", "verification_failed", "unchanged_verified"):
            manifest = self.manifest()
            manifest["status"] = status
            with self.assertRaises(ValueError):
                deployment_from_manifest(manifest)
        manifest = self.manifest()
        manifest["verification"]["public_html"] = False
        with self.assertRaises(ValueError):
            deployment_from_manifest(manifest)

    def test_out_of_order_verification_rejected(self):
        manifest = self.manifest()
        manifest["live_verified_at"] = "2026-12-10T11:00:00Z"
        with self.assertRaises(ValueError):
            deployment_from_manifest(manifest)


class ExportTests(unittest.TestCase):
    def setUp(self):
        self.plan = plan()
        self.before = export(self.plan["baseline"], [metrics(1, 100, 14)])
        self.after = export(self.plan["followup"], [metrics(3, 150, 11)])

    def test_property_metrics_and_ctr_percentage_points(self):
        result = compare_exports(self.plan, self.before, self.after)
        self.assertEqual(result["scope"], "property_totals")
        changes = result["rows"][0]["changes"]
        self.assertEqual(changes["clicks"], 2)
        self.assertEqual(changes["ctr_percentage_points"], 1)
        self.assertEqual(changes["position"], -3)
        self.assertEqual(changes["clicks_percent"], 200)
        self.assertEqual(changes["impressions_percent"], 50)

    def test_domain_exports_require_explicit_matching_property(self):
        self.before["siteUrl"] = "sc-domain:steamgears.eu"
        self.after["siteUrl"] = "sc-domain:steamgears.eu"
        with self.assertRaises(ValueError):
            compare_exports(self.plan, self.before, self.after)
        self.plan["siteUrl"] = "sc-domain:steamgears.eu"
        self.assertEqual(compare_exports(self.plan, self.before, self.after)["status"], "compared")

    def test_partial_rows_never_become_total_and_missing_is_not_zero(self):
        dims = ["query", "page"]
        self.before = export(self.plan["baseline"], [metrics(0, 10, keys=["inventor outfit", SITE_URL + "/guide/"])], dimensions=dims)
        self.after = export(self.plan["followup"], [metrics(2, 20, keys=["other", SITE_URL + "/guide/"])], dimensions=dims)
        result = compare_exports(self.plan, self.before, self.after)
        self.assertEqual(result["scope"], "filtered_or_query_page_subset")
        self.assertEqual(len(result["rows"]), 2)
        self.assertIsNone(result["rows"][0]["after"])
        self.assertTrue(all(r["changes"] is None for r in result["rows"]))
        self.assertNotIn("total", result)

    def test_zero_denominator_percentage_is_null(self):
        self.before["response"]["rows"] = [metrics(0, 0)]
        changes = compare_exports(self.plan, self.before, self.after)["rows"][0]["changes"]
        self.assertIsNone(changes["clicks_percent"])
        self.assertIsNone(changes["impressions_percent"])

    def test_page_aggregation_without_dimensions_is_not_property_total(self):
        self.before["response"]["responseAggregationType"] = "byPage"
        self.after["response"]["responseAggregationType"] = "byPage"
        result = compare_exports(self.plan, self.before, self.after)
        self.assertEqual(result["scope"], "filtered_or_query_page_subset")
        self.before["request"]["aggregationType"] = "byProperty"
        with self.assertRaises(ValueError):
            compare_exports(self.plan, self.before, self.after)

    def test_wrong_window_pending_data_different_scope_rejected(self):
        mutations = [
            lambda x: x["request"].update(startDate="2026-01-01"),
            lambda x: x["request"].update(dataState="all"),
            lambda x: x.update(settledThrough="2027-01-06"),
            lambda x: x["request"].update(type="image"),
            lambda x: x["request"].update(searchType="image"),
            lambda x: x["request"].update(scope="generativeAi"),
            lambda x: x["request"].update(dimensionFilterGroups=[{"filters": []}]),
            lambda x: x.update(siteUrl="sc-domain:example.com"),
        ]
        for change in mutations:
            candidate = copy.deepcopy(self.after)
            change(candidate)
            with self.assertRaises(ValueError):
                compare_exports(self.plan, self.before, candidate)

    def test_invalid_metrics_and_multiple_property_rows_rejected(self):
        for field, value in (("ctr", 2), ("ctr", 0.2), ("position", float("nan")), ("clicks", -1), ("impressions", True)):
            candidate = copy.deepcopy(self.after)
            candidate["response"]["rows"][0][field] = value
            with self.assertRaises(ValueError):
                compare_exports(self.plan, self.before, candidate)
        self.after["response"]["rows"] *= 2
        with self.assertRaises(ValueError):
            compare_exports(self.plan, self.before, self.after)

    def test_empty_export_is_not_an_invented_zero_total(self):
        self.before["response"]["rows"] = []
        self.after["response"]["rows"] = []
        result = compare_exports(self.plan, self.before, self.after)
        self.assertEqual(result["status"], "no_reported_rows")
        self.assertEqual(result["rows"], [])


if __name__ == "__main__":
    unittest.main(verbosity=2)
