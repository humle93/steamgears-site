#!/usr/bin/env python3
"""Afgræns og sammenlign issue #19's GSC-måling uden at opfinde resultater.

Ingen netværkskald eller credentials. En manuel --deployed-at er kun planlægning.
En rigtig måling kræver --manifest med WordPress-readback OG offentlig kontrol.
GSC-datoer følger America/Los_Angeles; deploymentdagen indgår i ingen periode.

Eksportformat til --before/--after (ét ens afgrænset API-kald pr. fil)::

    {"siteUrl": "https://steamgears.eu/", "settledThrough": "YYYY-MM-DD",
     "request": {"startDate": "YYYY-MM-DD", "endDate": "YYYY-MM-DD",
                 "dataState": "final", "type": "web", "dimensions": []},
     "response": {"rows": [{"clicks": 1, "impressions": 10,
                            "ctr": 0.1, "position": 8.0}]}}

Værktøjet udskriver færdige request-bodies for ejendomstotaler og prioriterede
query/page-par. Søgeordsrækker summeres aldrig til ejendomstotaler. Manglende
rækker bliver null, da anonymisering/udsnit ikke dokumenterer nul trafik.

Kilde: https://developers.google.com/webmaster-tools/v1/searchanalytics/query
"""

from __future__ import annotations

import argparse
import json
import math
import re
import sys
from datetime import date, datetime, timedelta, timezone
from pathlib import Path
from typing import Any
from zoneinfo import ZoneInfo

GSC_TZ = ZoneInfo("America/Los_Angeles")
SITE_URL = "https://steamgears.eu"
PROPERTY = "https://steamgears.eu/"
SUPPORTED_PROPERTIES = (PROPERTY, "sc-domain:steamgears.eu")
TARGETS = {
    "costume_ideas": ("steampunk costume ideas", "/steampunk-costume-ideas/"),
    "inventor_outfit": ("inventor outfit", "/steampunk-mad-scientist-costume/"),
    "dieselpunk_vs_steampunk": ("dieselpunk vs steampunk", "/steampunk-vs-dieselpunk/"),
    "steampunk_gears": ("steampunk gears", None),
}


def parse_date(value: str) -> date:
    if not isinstance(value, str) or not re.fullmatch(r"\d{4}-\d{2}-\d{2}", value):
        raise ValueError("Dato skal være en fuld YYYY-MM-DD-dato.")
    return date.fromisoformat(value)


def parse_timestamp(value: str) -> datetime:
    if not isinstance(value, str) or "T" not in value:
        raise ValueError("Deployment kræver et ISO-tidspunkt med tidszone.")
    instant = datetime.fromisoformat(value.replace("Z", "+00:00"))
    if instant.utcoffset() is None:
        raise ValueError("Deploymenttidspunkt mangler tidszone.")
    return instant


def deployment_from_manifest(manifest: dict[str, Any]) -> str:
    verification = manifest.get("verification", {})
    if (
        manifest.get("schema_version") != 1
        or manifest.get("site_url") != SITE_URL
        or manifest.get("status") != "applied_verified"
        or not isinstance(verification, dict)
        or verification.get("wordpress_readback") is not True
        or verification.get("public_html") is not True
    ):
        raise ValueError("Manifest dokumenterer ikke både liveændring og offentlig efterkontrol.")
    applied = parse_timestamp(manifest.get("applied_at", ""))
    readback = parse_timestamp(manifest.get("verified_at", ""))
    live = parse_timestamp(manifest.get("live_verified_at", ""))
    if not applied <= readback <= live:
        raise ValueError("Manifestets deployment- og verifikationstidspunkter er i forkert rækkefølge.")
    return live.isoformat()


def requests_for(period: dict[str, str]) -> dict[str, dict[str, Any]]:
    base = {**period, "type": "web", "dataState": "final", "rowLimit": 25000}
    requests: dict[str, dict[str, Any]] = {
        "property_totals": {**base, "dimensions": [], "aggregationType": "byProperty"}
    }
    for label, (query, path) in TARGETS.items():
        filters = [{"dimension": "query", "operator": "equals", "expression": query}]
        if path:
            filters.append({"dimension": "page", "operator": "equals", "expression": SITE_URL + path})
        requests[label] = {
            **base,
            "dimensions": ["query", "page"],
            "aggregationType": "auto",
            "dimensionFilterGroups": [{"groupType": "and", "filters": filters}],
        }
    return requests


def measurement_plan(
    deployed_at: str,
    settled_through: str,
    *,
    verified: bool = False,
    applied_at: str | None = None,
    property_url: str = PROPERTY,
    now: datetime | None = None,
) -> dict[str, Any]:
    if property_url not in SUPPORTED_PROPERTIES:
        raise ValueError("Vælg en konkret Steamgears-ejendom fra den forbundne GSC-konto.")
    now = now or datetime.now(timezone.utc)
    if now.utcoffset() is None:
        raise ValueError("Aktuelt tidspunkt skal have tidszone.")
    deployed = parse_timestamp(deployed_at)
    applied = parse_timestamp(applied_at) if applied_at else deployed
    settled = parse_date(settled_through)
    if deployed > now:
        raise ValueError("Deploymenttidspunkt ligger i fremtiden.")
    if applied > deployed:
        raise ValueError("Livekontrol må ikke ligge før selve ændringen.")
    if settled >= now.astimezone(GSC_TZ).date():
        raise ValueError("settled-through skal være en afsluttet GSC-dag før i dag.")
    day = deployed.astimezone(GSC_TZ).date()
    applied_day = applied.astimezone(GSC_TZ).date()
    baseline = {"startDate": (applied_day - timedelta(days=28)).isoformat(),
                "endDate": (applied_day - timedelta(days=1)).isoformat()}
    followup = {"startDate": (day + timedelta(days=1)).isoformat(),
                "endDate": (day + timedelta(days=28)).isoformat()}
    ready = settled >= parse_date(followup["endDate"])
    return {
        "schema_version": 1,
        "siteUrl": property_url,
        "timezone": GSC_TZ.key,
        "deployment_evidence": "live_verified" if verified else "manual_timestamp_unverified",
        "deployed_at": deployed.isoformat(),
        "applied_at": applied.isoformat(),
        "excluded_deployment_date": applied_day.isoformat(),
        "excluded_transition": {"startDate": applied_day.isoformat(), "endDate": day.isoformat()},
        "settled_through": settled.isoformat(),
        "baseline": baseline,
        "followup": followup,
        "status": ("ready" if ready else "pending") if verified else "needs_verified_deployment",
        "days_until_complete_data": max(0, (parse_date(followup["endDate"]) - settled).days),
        "requests": {"baseline": requests_for(baseline), "followup": requests_for(followup)},
        "notes": [
            "Begge perioder har 28 hele GSC-dage; fra ændringsdag til offentlig kontrol er udeladt.",
            "settled_through skal komme fra datakildens faktiske datamodenhed, ikke et gæt.",
            "GSC kan anonymisere søgeord og begrænse rækker; query/page-rækker er et udsnit.",
            "Historisk 18/10–14/11-baseline går forud for butikslukningen og er kun kontekst.",
            "En observeret ændring dokumenterer ikke alene årsagssammenhæng med SEO-ændringen.",
        ],
    }


def _number(value: Any, field: str) -> float:
    if isinstance(value, bool) or not isinstance(value, (int, float)) or not math.isfinite(value) or value < 0:
        raise ValueError(f"Ugyldigt GSC-tal: {field}.")
    return value


def _rows(export: dict[str, Any], period: dict[str, str]) -> tuple[dict[tuple[str, ...], dict[str, Any]], dict[str, Any]]:
    request, response = export.get("request"), export.get("response")
    if export.get("siteUrl") not in SUPPORTED_PROPERTIES:
        raise ValueError("Eksporten tilhører ikke Steamgears.")
    if not isinstance(request, dict) or not isinstance(response, dict) or "error" in response:
        raise ValueError("Eksporten skal indeholde request og et fejlfrit response.")
    if any(request.get(key) != value for key, value in period.items()):
        raise ValueError("Eksportens datoer matcher ikke den aftalte 28-dagesperiode.")
    if request.get("dataState") != "final":
        raise ValueError("Kun dataState=final kan bruges til eftermåling.")
    if parse_date(export.get("settledThrough", "")) < parse_date(period["endDate"]):
        raise ValueError("Eksportens periode er ikke fuldt afklaret.")
    dims = request.get("dimensions", [])
    if not isinstance(dims, list) or dims not in ([], ["query", "page"]):
        raise ValueError("Brug ejendomstotaler uden dimensioner eller query/page-rækker.")
    if (request.get("type", "web") != "web" or request.get("searchType", "web") != "web"
            or request.get("scope", "overall") != "overall" or request.get("startRow", 0) != 0):
        raise ValueError("Kun web-søgninger fra første side af et ens afgrænset udtræk understøttes.")
    rows = response.get("rows", [])
    if not isinstance(rows, list) or (not dims and len(rows) > 1):
        raise ValueError("Ugyldige GSC-rækker; totaler må ikke rekonstrueres fra flere rækker.")
    result: dict[tuple[str, ...], dict[str, Any]] = {}
    for row in rows:
        if not isinstance(row, dict):
            raise ValueError("GSC-række skal være et objekt.")
        keys = row.get("keys", [])
        if not isinstance(keys, list) or len(keys) != len(dims) or not all(isinstance(k, str) for k in keys):
            raise ValueError("GSC-nøgler matcher ikke dimensionerne.")
        key = tuple(keys)
        if key in result:
            raise ValueError("Dubleret GSC-række; kontrollér eksportens paginering.")
        metrics = {field: _number(row.get(field), field) for field in ("clicks", "impressions", "ctr", "position")}
        if metrics["clicks"] > metrics["impressions"] or metrics["ctr"] > 1:
            raise ValueError("CTR skal være en 0–1-brøk og klik må ikke overstige visninger.")
        ratio = metrics["clicks"] / metrics["impressions"] if metrics["impressions"] else 0
        if abs(metrics["ctr"] - ratio) > 0.0001:
            raise ValueError("CTR passer ikke med klik/visninger; kontrollér eksportens enheder.")
        result[key] = metrics
    scope = {k: v for k, v in request.items() if k not in ("startDate", "endDate", "rowLimit")}
    actual_aggregation = response.get("responseAggregationType")
    if actual_aggregation is not None:
        if actual_aggregation not in ("byProperty", "byPage"):
            raise ValueError("Ukendt responseAggregationType i GSC-eksporten.")
        requested = request.get("aggregationType", "auto")
        if requested != "auto" and requested != actual_aggregation:
            raise ValueError("GSC-svaret matcher ikke den registrerede aggregation.")
        scope["responseAggregationType"] = actual_aggregation
    return result, scope


def compare_exports(plan: dict[str, Any], before: dict[str, Any], after: dict[str, Any]) -> dict[str, Any]:
    if plan.get("status") != "ready" or plan.get("deployment_evidence") != "live_verified":
        raise ValueError("Eftermåling kræver verificeret deployment og 28 hele, afklarede dage.")
    if before.get("siteUrl") != after.get("siteUrl"):
        raise ValueError("Begge eksporter skal bruge samme GSC-ejendom.")
    if before.get("siteUrl") != plan.get("siteUrl"):
        raise ValueError("Eksporternes ejendom matcher ikke planen; vælg den eksplicit med --property.")
    left, before_scope = _rows(before, plan["baseline"])
    right, after_scope = _rows(after, plan["followup"])
    if before_scope != after_scope:
        raise ValueError("Eksporterne skal have samme dimensioner, filtre og aggregation.")
    for export in (before, after):
        if parse_date(export["settledThrough"]) > parse_date(plan["settled_through"]):
            raise ValueError("Eksporten hævder nyere afklarede data end den dokumenterede datamodenhed.")
    rows = []
    for keys in sorted(left.keys() | right.keys()):
        previous, current = left.get(keys), right.get(keys)
        changes = None
        if previous is not None and current is not None:
            changes = {
                "clicks": current["clicks"] - previous["clicks"],
                "impressions": current["impressions"] - previous["impressions"],
                "ctr_percentage_points": round((current["ctr"] - previous["ctr"]) * 100, 8),
                "position": current["position"] - previous["position"],
                "clicks_percent": (current["clicks"] / previous["clicks"] - 1) * 100 if previous["clicks"] else None,
                "impressions_percent": (current["impressions"] / previous["impressions"] - 1) * 100 if previous["impressions"] else None,
            }
        rows.append({"keys": list(keys), "before": previous, "after": current, "changes": changes})
    filters = before_scope.get("dimensionFilterGroups", [])
    dims = before_scope.get("dimensions", [])
    is_property_total = (not dims and not filters
                         and before_scope.get("aggregationType", "auto") in ("auto", "byProperty")
                         and before_scope.get("responseAggregationType", "byProperty") == "byProperty")
    return {
        "status": "compared" if rows else "no_reported_rows",
        "scope": "property_totals" if is_property_total else "filtered_or_query_page_subset",
        "request_scope": before_scope,
        "baseline": plan["baseline"],
        "followup": plan["followup"],
        "rows": rows,
        "notes": [
            "CTR-delta er procentpoint; negativ positionsdelta betyder bedre gennemsnitsposition.",
            "Manglende rækker er null, ikke nul; procentændring fra nul er også null.",
            "Query/page-rækker kan være skjult eller afkortet og summeres ikke til ejendomstotaler.",
            "Målingen lukker ikke automatisk issue #19 eller beviser en kausal SEO-effekt.",
        ],
    }


def read_json(path: Path) -> dict[str, Any]:
    value = json.loads(path.read_text(encoding="utf-8"))
    if not isinstance(value, dict):
        raise ValueError(f"{path.name} skal indeholde et JSON-objekt.")
    return value


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    source = parser.add_mutually_exclusive_group(required=True)
    source.add_argument("--manifest", type=Path, help="Verificeret live-deploymentmanifest fra seo_growth_apply.py")
    source.add_argument("--deployed-at", help="ISO-tidspunkt til planlægning; dokumenterer ikke deployment")
    parser.add_argument("--settled-through", required=True, help="Seneste fuldt afklarede GSC-dato")
    parser.add_argument("--property", dest="property_url", choices=SUPPORTED_PROPERTIES, default=PROPERTY,
                        help="GSC-ejendom; standard er den verificerede URL-prefix. Vælg kun domain ved dokumenteret adgang.")
    parser.add_argument("--before", type=Path, help="JSON med før-periodens request/response")
    parser.add_argument("--after", type=Path, help="JSON med efter-periodens request/response")
    args = parser.parse_args(argv)
    try:
        if bool(args.before) != bool(args.after):
            raise ValueError("--before og --after skal bruges sammen.")
        manifest = read_json(args.manifest) if args.manifest else None
        timestamp = deployment_from_manifest(manifest) if manifest is not None else args.deployed_at
        plan = measurement_plan(timestamp, args.settled_through, verified=manifest is not None,
                                applied_at=manifest["applied_at"] if manifest is not None else None,
                                property_url=args.property_url)
        output = compare_exports(plan, read_json(args.before), read_json(args.after)) if args.before else plan
    except (ValueError, OSError, TypeError) as exc:
        print(f"FEJL: {exc}", file=sys.stderr)
        return 2
    print(json.dumps(output, indent=2, ensure_ascii=False, allow_nan=False))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
