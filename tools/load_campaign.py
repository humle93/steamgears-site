#!/usr/bin/env python3
"""load_campaign.py — værn og indlæser for en kampagne-kø til Steamgears Autopilot.

En kampagne er ikke et dokument her; den er de poster der ligger i pluginets kø med en
fælles plan. Derfor tjekker dette værktøj payloaden mod de samme regler som pluginnet selv
bruger, *før* noget sendes:

- `SGAP_Queue::add()` kræver `channel`, `title`, `destination_url`, og afviser et
  gentaget `channel|destination|title` som 409 (fingerprint). Posterne lægges i køen gennem
  MCP-abilliteten `steamgears-autopilot/queue-post`, fordi det OAuth-token AI Engine udsteder
  gælder MCP-fladen og ikke pluginets eget REST-namespace (`/sgap/v1/queue` svarer 401).
- `SGAP_Quality` blokerer captions med >= 0,85 ord-overlap mod de seneste 40 pr. kanal,
  døde links, placeholder-hosts og manglende billede på Instagram/Pinterest.
- Køen frigiver højst `daily_cap` (8) poster i døgnet og intet i stille-timerne 23-07.

Kør:
    python3 tools/load_campaign.py docs/library/clockwork-punk-koe-2026-11-02.json
    python3 tools/load_campaign.py <fil> --post      # læg posterne i køen (kræver OAuth-token)
    python3 tools/load_campaign.py --selftest        # 15 fixtures af værnene

Uden `--post` er kørslen en tørkørsel: intet netværk, intet skrives.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import subprocess
import sys
import tempfile
from datetime import datetime, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SITE_HOST = (os.environ.get("SGAP_SITE_HOST") or "steamgears.eu").lower()
CHANNELS = (
    "facebook",
    "instagram",
    "pinterest",
    "threads",
    "twitter",
    "linkedin",
    "bluesky",
    "mastodon",
    "telegram",
    "youtube",
    "google",
)
NEEDS_IMAGE = ("instagram", "pinterest")
CAPTION_MAX = {
    "facebook": 63206,
    "linkedin": 3000,
    "instagram": 2200,
    "pinterest": 500,
    "threads": 500,
    "twitter": 280,
    "bluesky": 300,
    "mastodon": 500,
    "telegram": 4096,
    "google": 1500,
    "youtube": 5000,
}
LINK_IN_CAPTION = ("threads", "bluesky", "mastodon", "telegram", "google")
TWITTER_LINK_COST = 25
HASHTAG_MAX = {"instagram": 30, "threads": 1}
TITLE_MAX = {
    "facebook": 200,
    "instagram": 125,
    "pinterest": 100,
    "threads": 120,
    "twitter": 120,
    "linkedin": 200,
    "bluesky": 120,
    "mastodon": 120,
    "telegram": 160,
    "youtube": 100,
    "google": 120,
}
MIN_WORDS = 8
SIMILARITY = 0.85
DAILY_CAP = 8
QUIET_HOURS = tuple(range(23, 24)) + tuple(range(0, 7))
REQUIRED = ("channel", "title", "destination_url")
ALLOWED = {
    "dag", "produkt", "channel", "angle", "content_type", "format", "title", "body",
    "destination_url", "image_url", "board", "scheduled_at", "status", "campaign",
    "alt_text", "privacy", "tags",
}
ABILITY_FIELDS = (
    "channel", "title", "text", "destination_url", "image_url",
    "scheduled_at", "angle", "content_type", "format", "campaign",
)
CAMPAIGN = re.compile(r"[a-z0-9_-]{1,60}")


def caption_budget(channel: str, url: str) -> int:
    """Samme budgetberegning som SGAP_Preflight::caption_budget()."""
    limit = CAPTION_MAX.get(channel, 0)
    if limit == 0:
        return 0
    if channel == "twitter":
        return limit - TWITTER_LINK_COST
    if channel in LINK_IN_CAPTION:
        return max(1, limit - len(url) - 2)
    return limit


def normalize(text: str) -> str:
    """Samme normalisering som SGAP_Quality::normalize(): links væk, små bogstaver, kun ord."""
    text = re.sub(r"https?://\S+", " ", text.lower())
    text = re.sub(r"[^\w]+", " ", text, flags=re.UNICODE)
    return re.sub(r"\s+", " ", text).strip()


def tokens(text: str) -> list[str]:
    return sorted(set(normalize(text).split()))


def similarity(a: str, b: str) -> float:
    left, right = tokens(a), tokens(b)
    if not left or not right:
        return 0.0
    return round(len(set(left) & set(right)) / len(set(left) | set(right)), 3)


def fingerprint(item: dict) -> str:
    return hashlib.sha256(
        f"{item['channel']}|{item['destination_url']}|{item['title']}".encode()
    ).hexdigest()


def parse_when(raw: str) -> datetime | None:
    for shape in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%dT%H:%M:%S", "%Y-%m-%dT%H:%M"):
        try:
            return datetime.strptime(raw, shape)
        except ValueError:
            continue
    return None


def validate(payload: dict, now: datetime | None = None, site_host: str | None = None) -> dict:
    """Retur: {'ok', 'errors', 'warnings', 'items'}. Fejl stopper indlæsning; advarsler gør ikke."""
    now = now or datetime.now()
    errors: list[str] = []
    warnings: list[str] = []
    items = payload.get("items") if isinstance(payload, dict) else None
    if not isinstance(items, list) or not items:
        return {"ok": False, "errors": ["payloaden har ingen 'items'-liste"], "warnings": [], "items": []}

    effective_host = (
        site_host
        or (str(payload.get("site_host") or "").strip() if isinstance(payload, dict) else "")
        or SITE_HOST
    ).lower()

    seen: dict[str, int] = {}
    per_day: dict[str, int] = {}
    bodies: dict[str, list[tuple[int, str]]] = {channel: [] for channel in CHANNELS}
    titles: dict[str, set[str]] = {channel: set() for channel in CHANNELS}

    for number, item in enumerate(items, start=1):
        where = f"post {number}"
        if not isinstance(item, dict):
            errors.append(f"{where}: er ikke et objekt")
            continue
        for field in REQUIRED:
            if not str(item.get(field) or "").strip():
                errors.append(f"{where}: mangler '{field}'")
        unknown = set(item) - ALLOWED
        if unknown:
            errors.append(f"{where}: ukendte felter {sorted(unknown)}")

        channel = str(item.get("channel") or "")
        if channel not in CHANNELS:
            errors.append(f"{where}: kanal '{channel}' er ikke en af {list(CHANNELS)}")
            continue

        title = str(item.get("title") or "").strip()
        if len(title) > TITLE_MAX[channel]:
            if channel in ("pinterest", "youtube"):
                errors.append(f"{where}: titlen er {len(title)} tegn; {channel} tillader højst {TITLE_MAX[channel]}")
            else:
                warnings.append(f"{where}: titlen er {len(title)} tegn; {channel} viser ca. {TITLE_MAX[channel]}")
        if title and title.lower() in titles[channel]:
            errors.append(f"{where}: titlen er identisk med en tidligere post på {channel}")
        elif title:
            titles[channel].add(title.lower())

        destination = str(item.get("destination_url") or "")
        body = str(item.get("body") or "").strip()
        words = len(normalize(body).split())
        if words < MIN_WORDS:
            errors.append(f"{where}: captionen har {words} ord; kvalitetsgaten kræver mindst {MIN_WORDS}")
        budget = caption_budget(channel, destination)
        if budget > 0 and len(body) > budget:
            errors.append(f"{where}: captionen er {len(body)} tegn; {channel}-budgettet er {budget} tegn")

        max_tags = HASHTAG_MAX.get(channel, 0)
        if max_tags > 0 and body:
            tag_count = len(re.findall(r"#[\w]+", body, flags=re.UNICODE))
            if tag_count > max_tags:
                errors.append(f"{where}: {channel} tillader højst {max_tags} hashtag(s), fandt {tag_count}")

        if channel == "youtube":
            privacy = str(item.get("privacy") or "private").strip().lower()
            if privacy != "private":
                errors.append(f"{where}: youtube skal starte som 'private' (SGAP_YouTube::default_privacy()), fandt '{privacy}'")

        if not destination.startswith("https://"):
            errors.append(f"{where}: destination_url skal være https")
        elif effective_host not in destination.split("/")[2].lower():
            errors.append(f"{where}: destination_url peger ikke på {effective_host} — /go/-redirectet ville sende trafikken til forsiden")
        elif "example." in destination or "localhost" in destination:
            errors.append(f"{where}: destination_url er en placeholder")

        # Pluginnet sanitizer navnet med sanitize_key, så et navn med mellemrum eller store
        # bogstaver ville blive ændret i stilhed. Her kræves det færdige navn.
        campaign = str(item.get("campaign") or "").strip()
        if campaign and not CAMPAIGN.fullmatch(campaign):
            errors.append(f"{where}: campaign '{campaign}' skal være a-z, 0-9, - og _ (højst 60 tegn)")

        image = str(item.get("image_url") or "")
        if channel in NEEDS_IMAGE and not image:
            errors.append(f"{where}: {channel} kræver image_url")
        if image and not image.startswith("https://"):
            errors.append(f"{where}: image_url skal være https")

        if channel in CHANNELS:
            # SGAP_Quality::duplicate() sammenligner kun captionen — ikke titlen.
            bodies[channel].append((number, body))

        key = fingerprint({"channel": channel, "destination_url": destination, "title": title})
        if key in seen:
            errors.append(f"{where}: samme kanal+link+titel som post {seen[key]} (køen svarer 409)")
        else:
            seen[key] = number

        raw_when = str(item.get("scheduled_at") or "").strip()
        if raw_when:
            when = parse_when(raw_when)
            if when is None:
                errors.append(f"{where}: scheduled_at '{raw_when}' er ikke 'ÅÅÅÅ-MM-DD TT:MM:SS'")
            else:
                if when.hour in QUIET_HOURS:
                    errors.append(f"{where}: kl. {when:%H:%M} ligger i stille-timerne 23-07")
                if when < now:
                    errors.append(f"{where}: tidspunktet {when:%Y-%m-%d %H:%M} er passeret")
                per_day[when.strftime("%Y-%m-%d")] = per_day.get(when.strftime("%Y-%m-%d"), 0) + 1
        else:
            warnings.append(f"{where}: uden scheduled_at frigives posten når køen når den")

    for day, count in sorted(per_day.items()):
        if count > DAILY_CAP:
            errors.append(f"{day}: {count} poster samme dag; køen frigiver højst {DAILY_CAP}")

    for channel, entries in bodies.items():
        for i, (number, text) in enumerate(entries):
            for other_number, other in entries[:i]:
                score = similarity(text, other)
                if score >= SIMILARITY:
                    errors.append(f"post {number}: {score:.2f} ord-overlap med post {other_number} på {channel} "
                                  f"(gaten blokerer ved >= {SIMILARITY})")

    boards = {str(item.get("board") or "") for item in items if isinstance(item, dict)} - {""}
    if len(boards) > 1:
        warnings.append(f"posterne peger på {len(boards)} Pinterest-boards ({sorted(boards)}); pluginnet har ét "
                        f"board pr. publicering, så de øvrige skal flyttes manuelt")

    return {"ok": not errors, "errors": errors, "warnings": warnings, "items": items}


def summarize(payload: dict, result: dict) -> None:
    items = result["items"]
    days = [str(item.get("scheduled_at") or "")[:10] for item in items]
    channels: dict[str, int] = {}
    angles: dict[str, int] = {}
    for item in items:
        channels[str(item.get("channel"))] = channels.get(str(item.get("channel")), 0) + 1
        angles[str(item.get("angle") or "angle_a")] = angles.get(str(item.get("angle") or "angle_a"), 0) + 1
    span = f"{min(days)} → {max(days)}" if any(days) else "uden dato"
    print(f"Kampagne: {payload.get('navn') or payload.get('campaign')}")
    print(f"Poster: {len(items)} · {span} · kanaler {channels} · vinkler {angles}")
    for item in items:
        print(f"  {str(item.get('scheduled_at') or '     -         '):19} {item.get('channel'):9} "
              f"{item.get('angle'):8} {item.get('title')[:52]}")
    for warning in result["warnings"]:
        print(f"[ADVARSEL] {warning}")
    for error in result["errors"]:
        print(f"[FEJL] {error}")
    print("OK — intet sendt (tørkørsel). Brug --post for at lægge posterne i køen."
          if result["ok"] else f"{len(result['errors'])} fejl — intet blev sendt.")


def mcp_client():
    """MCP-klienten fra mcp_rest.py: auth + ét håndtryk, eller (None, fejltekst).

    REST-ruten `/wp-json/sgap/v1/queue` svarer 401 for det OAuth-token AI Engine udsteder —
    tokenet gælder MCP-fladen, ikke pluginets eget namespace. Derfor går indlæsningen gennem
    abilliteten `steamgears-autopilot/queue-post`, som er den samme SGAP_Queue::add() med
    samme quality-gate, blot ad den vej der faktisk er åben.
    """
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    try:
        import mcp_rest
    except Exception as exc:  # pragma: no cover - kun når filen er flyttet
        return None, f"kunne ikke importere tools/mcp_rest.py: {exc}"
    auth = mcp_rest.resolve_auth()
    if not auth:
        return None, "ingen credential — kør tools/mcp_oauth.py --start (OAuth), eller sæt MCP_ACCESS_TOKEN"
    ok, detail = mcp_rest.handshake(auth)
    if not ok:
        return None, f"MCP-håndtryk fejlede: {detail}"
    return (mcp_rest, auth), ""


def to_ability_arguments(item: dict) -> dict:
    """Konverterer en kampagne-række til SGAP_Abilities::queue_post()-skemaet (additionalProperties=false)."""
    mapped = dict(item)
    if "text" not in mapped and mapped.get("body") not in (None, ""):
        mapped["text"] = mapped["body"]
    return {key: mapped[key] for key in ABILITY_FIELDS if mapped.get(key) not in (None, "")}


def post_item(client, item: dict) -> tuple[bool, dict | str, bool]:
    """Returnerer (ok, svar, var_dublet). Svar er abilityens JSON eller en fejltekst."""
    mcp_rest, auth = client
    body = to_ability_arguments(item)
    payload = {"jsonrpc": "2.0", "id": 3, "method": "tools/call",
               "params": {"name": "steamgears-autopilot_queue-post", "arguments": body}}
    status, raw, _ = mcp_rest.post(payload, auth)
    parsed = mcp_rest.parse_body(raw) or {}
    if "result" not in parsed:
        return False, parsed.get("error") or f"HTTP {status}: {str(raw)[:200]}", False
    result = parsed["result"]
    text = ""
    for part in result.get("content") or []:
        if part.get("type") == "text":
            text = part.get("text") or ""
            break
    try:
        data = json.loads(text) if text else result
    except ValueError:
        data = text
    if result.get("isError"):
        message = data.get("message") if isinstance(data, dict) else str(data)
        return False, message or text or "ukendt fejl", "already queued" in str(message).lower()
    return True, data, False


def default_novamira_runner(cmd: list[str]) -> tuple[int, str, str]:
    proc = subprocess.run(cmd, capture_output=True, text=True, check=False)
    return proc.returncode, proc.stdout, proc.stderr


def post_item_novamira(site: str, item: dict, runner=None) -> tuple[bool, dict | str, bool]:
    """Lægger én post i køen på et vilkårligt tilsluttet site via Novamira CLI (0600 temp-fil)."""
    run_fn = runner or default_novamira_runner
    arguments = to_ability_arguments(item)
    fd, tmp_name = tempfile.mkstemp(prefix="sgap-queue-", suffix=".json")
    tmp_path = Path(tmp_name)
    try:
        os.chmod(tmp_path, 0o600)
        with os.fdopen(fd, "w", encoding="utf-8") as handle:
            json.dump(arguments, handle, ensure_ascii=False)
            handle.flush()
        cmd = [
            "novamira", "--site", site, "--json", "--yes",
            "run", "steamgears-autopilot/queue-post",
            "--input", f"@{tmp_path}",
        ]
        code, stdout, stderr = run_fn(cmd)
    finally:
        tmp_path.unlink(missing_ok=True)
    raw = (stdout or "").strip()
    err = (stderr or "").strip()
    try:
        parsed = json.loads(raw) if raw else {}
    except ValueError:
        parsed = {}
    if code != 0:
        msg = (parsed.get("message") if isinstance(parsed, dict) else "") or err or raw or f"exit {code}"
        return False, msg, "already queued" in str(msg).lower()
    data = parsed.get("data", parsed) if isinstance(parsed, dict) else parsed
    if isinstance(data, dict) and data.get("code") and not data.get("id"):
        msg = str(data.get("message") or data.get("code"))
        return False, msg, "already queued" in msg.lower()
    return True, data, False


def push(items: list[dict], via_novamira: bool = False, site: str | None = None, runner=None) -> int:
    target_site = (site or SITE_HOST).strip().lower()
    client = None
    if not via_novamira:
        client, error = mcp_client()
        if client is None:
            print(f"[FEJL] {error}")
            return 1
    placed, skipped, failed = 0, 0, 0
    for item in items:
        if via_novamira:
            ok, body, duplicate = post_item_novamira(target_site, item, runner=runner)
        else:
            ok, body, duplicate = post_item(client, item)
        title = str(item.get("title"))[:48]
        if ok and isinstance(body, dict) and body.get("id"):
            placed += 1
            print(f"[KØ] #{body['id']} {title} → {body.get('utm_url') or body.get('tracking_url') or ''}")
            for warning in body.get("warnings") or []:
                print(f"      [ADVARSEL] {warning}")
        elif duplicate:
            skipped += 1
            print(f"[FINDES] {title} — samme kanal+link+titel er allerede i køen")
        else:
            failed += 1
            detail = body.get("message") if isinstance(body, dict) else body
            print(f"[FEJL] {title} — {str(detail)[:300]}")
            break
    print(f"Sat i kø: {placed} · fandtes allerede: {skipped} · fejlede: {failed}")
    return 0 if failed == 0 else 1


FIXTURES = [
    ("gyldig post", {"channel": "pinterest", "title": "Brass moth print", "body": "A moth with brass wings, printed to order for the wall.",
                     "destination_url": f"https://{SITE_HOST}/x/", "image_url": f"https://{SITE_HOST}/a.jpg",
                     "scheduled_at": "2030-01-01 12:00:00"}, True),
    ("mangler titel", {"channel": "pinterest", "title": "", "body": "A moth with brass wings, printed to order for the wall.",
                       "destination_url": f"https://{SITE_HOST}/x/", "image_url": f"https://{SITE_HOST}/a.jpg"}, False),
    ("ukendt kanal", {"channel": "tiktok", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                      "destination_url": f"https://{SITE_HOST}/x/"}, False),
    ("http-link", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                   "destination_url": f"http://{SITE_HOST}/x/"}, False),
    ("fremmed vaert", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                       "destination_url": "https://etsy.com/listing/1"}, False),
    ("pinterest uden billede", {"channel": "pinterest", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                                "destination_url": f"https://{SITE_HOST}/x/"}, False),
    ("for kort caption", {"channel": "facebook", "title": "T", "body": "New drop!", "destination_url": f"https://{SITE_HOST}/x/"}, False),
    ("stille-time", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                     "destination_url": f"https://{SITE_HOST}/x/", "scheduled_at": "2030-01-01 02:30:00"}, False),
    ("passeret tid", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                      "destination_url": f"https://{SITE_HOST}/x/", "scheduled_at": "2020-01-01 12:00:00"}, False),
    ("ukendt felt", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                     "destination_url": f"https://{SITE_HOST}/x/", "hashtag": "#x"}, False),
    ("kampagnenavn med mellemrum", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                                    "destination_url": f"https://{SITE_HOST}/x/", "campaign": "Clockwork Punk"}, False),
    ("kampagnenavn der kan sendes", {"channel": "facebook", "title": "T", "body": "A moth with brass wings, printed to order for the wall.",
                                     "destination_url": f"https://{SITE_HOST}/x/", "campaign": "clockwork_punk_2026_11"}, True),
    ("threads med 1 hashtag ok", {"channel": "threads", "title": "Orrery guide", "body": "How a brass planetary orrery tracks orbital ratios on your desk #steampunk",
                                  "destination_url": f"https://{SITE_HOST}/x/"}, True),
    ("threads med 2 hashtags afvises", {"channel": "threads", "title": "Orrery guide", "body": "How a brass planetary orrery tracks orbital ratios on your desk #steampunk #diy",
                                        "destination_url": f"https://{SITE_HOST}/x/"}, False),
    ("twitter inden for 255-tegns linkbudget", {"channel": "twitter", "title": "Lamp DIY", "body": "Build a warm Edison-bulb pipe lamp with standard half-inch fittings, safe wiring relief, and an aged brass patina finish.",
                                                "destination_url": f"https://{SITE_HOST}/x/"}, True),
    ("twitter over 255-tegns linkbudget afvises", {"channel": "twitter", "title": "Lamp DIY", "body": " ".join(["clockwork"] * 30),
                                                   "destination_url": f"https://{SITE_HOST}/x/"}, False),
    ("bluesky, mastodon, linkedin, telegram og google ok", {"channel": "bluesky", "title": "Goggles DIY", "body": "Cut, bevel, and seal EVA foam steampunk goggles that look like riveted brass.",
                                                            "destination_url": f"https://{SITE_HOST}/x/"}, True),
    ("youtube private ok", {"channel": "youtube", "title": "60s Pipe Lamp Build", "body": "Step-by-step short breakdown of fittings, cord relief, and antique wax patina for a safe desk lamp.",
                            "destination_url": f"https://{SITE_HOST}/x/", "privacy": "private"}, True),
    ("youtube public afvises", {"channel": "youtube", "title": "60s Pipe Lamp Build", "body": "Step-by-step short breakdown of fittings, cord relief, and antique wax patina for a safe desk lamp.",
                                "destination_url": f"https://{SITE_HOST}/x/", "privacy": "public"}, False),
]


def selftest() -> int:
    failures = 0
    for label, item, expected in FIXTURES:
        result = validate({"items": [item]}, now=datetime(2029, 1, 1))
        ok = result["ok"] if expected else not result["ok"]
        print(f"[{'OK' if ok else 'FEJL'}] {label}")
        failures += 0 if ok else 1

    multisite = validate(
        {
            "site_host": "brygguiden.dk",
            "items": [{
                "channel": "mastodon",
                "title": "Ristedato på kaffe",
                "body": "Sådan aflæser du ristedato på hele kaffebønner og rammer det bedste smagsvindue derhjemme.",
                "destination_url": "https://brygguiden.dk/ristedato-kaffe/",
            }],
        },
        now=datetime(2029, 1, 1),
    )
    if not multisite["ok"]:
        print(f"[FEJL] site_host i payload bør godkende brygguiden.dk: {multisite['errors']}")
        failures += 1
    else:
        print("[OK] site_host i payload godkender søster-domæner")

    mapped = to_ability_arguments({
        "channel": "facebook", "title": "T", "body": "Tekst her",
        "destination_url": "https://brygguiden.dk/x/", "status": "queued",
        "board": "B", "privacy": "private", "alt_text": "Alt",
    })
    if mapped.get("text") != "Tekst her" or "body" in mapped or "status" in mapped or "board" in mapped:
        print(f"[FEJL] to_ability_arguments matcher ikke queue-post-skemaet: {mapped}")
        failures += 1
    else:
        print("[OK] to_ability_arguments mapper body -> text uden forbudte ekstra-felter")

    seen_tmp: dict = {}

    def fake_nm(cmd: list[str]) -> tuple[int, str, str]:
        p = Path(cmd[cmd.index("--input") + 1].lstrip("@"))
        seen_tmp["path"] = p
        seen_tmp["payload"] = json.loads(p.read_text(encoding="utf-8"))
        return 0, json.dumps({"id": 77, "tracking_url": "https://brygguiden.dk/go/77/"}), ""

    ok_nm, data_nm, dup_nm = post_item_novamira(
        "brygguiden.dk",
        {"channel": "facebook", "title": "T", "body": "Tekst", "destination_url": "https://brygguiden.dk/x/", "status": "queued"},
        runner=fake_nm,
    )
    if not ok_nm or dup_nm or data_nm.get("id") != 77 or seen_tmp["path"].exists() or seen_tmp["payload"].get("text") != "Tekst":
        print("[FEJL] post_item_novamira fejlede eller ryddede ikke temp-fil op")
        failures += 1
    else:
        print("[OK] post_item_novamira kører og rydder 0600 temp-fil op")

    base = {"channel": "facebook", "body": "A moth with brass wings, printed to order for the wall.",
            "destination_url": f"https://{SITE_HOST}/x/"}
    duplicate = {"items": [dict(base, title="T"), dict(base, title="T")]}
    if validate(duplicate, now=datetime(2029, 1, 1))["ok"]:
        print("[FEJL] to identiske poster skal afvises (fingerprint)")
        failures += 1
    else:
        print("[OK] to identiske poster afvises (fingerprint)")

    near = {"items": [dict(base, title="A", body="A clockwork rose behind glass on the back of your phone case today"),
                      dict(base, title="B", body="A clockwork rose behind glass on the back of my phone case today")]}
    if validate(near, now=datetime(2029, 1, 1))["ok"]:
        print("[FEJL] næsten-identiske captions skal afvises")
        failures += 1
    else:
        print("[OK] næsten-identiske captions afvises")

    capped = {"items": [dict(base, title=f"T{i}", body=f"Caption number {i} about brass moths and printed wall art pieces",
                             scheduled_at="2030-01-01 12:00:00") for i in range(DAILY_CAP + 1)]}
    if validate(capped, now=datetime(2029, 1, 1))["ok"]:
        print("[FEJL] flere poster end daily_cap samme dag skal afvises")
        failures += 1
    else:
        print("[OK] dagligt loft håndhæves")

    print(f"\n{'Alle fixtures bestod' if not failures else f'{failures} fixtures fejlede'}")
    return 0 if not failures else 1


def main() -> int:
    parser = argparse.ArgumentParser(description="Værn og indlæser for en kampagne-kø.")
    parser.add_argument("file", nargs="?", help="kampagne-JSON")
    parser.add_argument("--site-host", help="overstyr forventet domæne (fx brygguiden.dk)")
    parser.add_argument("--via-novamira", action="store_true", help="indlæs i køen via Novamira CLI (alle 4 sites)")
    parser.add_argument("--post", action="store_true", help="læg posterne i køen via MCP eller Novamira")
    parser.add_argument("--selftest", action="store_true", help="kør fixtures")
    args = parser.parse_args()

    if args.selftest:
        return selftest()
    if not args.file:
        parser.print_help()
        return 1

    path = Path(args.file)
    if not path.exists():
        print(f"Filen {path} findes ikke.")
        return 1
    try:
        payload = json.loads(path.read_text(encoding="utf-8"))
    except ValueError as exc:
        print(f"{path} er ikke gyldig JSON: {exc}")
        return 1

    effective_site = args.site_host or (str(payload.get("site_host") or "").strip() if isinstance(payload, dict) else "") or SITE_HOST
    result = validate(payload, site_host=effective_site)
    summarize(payload, result)
    if not result["ok"] or not args.post:
        return 0 if result["ok"] else 1

    return push(result["items"], via_novamira=args.via_novamira, site=effective_site)


if __name__ == "__main__":
    raise SystemExit(main())
