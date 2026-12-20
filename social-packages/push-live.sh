#!/usr/bin/env bash
# push-live.sh — Samlet tørkørsel (dry-run) og live-udrulning (--apply) af social media-pakkerne
# på alle 4 websites (steamgears.eu, brygguiden.dk, warpstorm.online, photonsleep.com).
#
# Standard er dry-run (0 netværkskald). Kør med --apply fra en maskine, hvor Novamira CLI
# er logget ind på de 4 sites (fx Termux, Lenovo eller laser):
#   bash social-packages/push-live.sh           # tørkørsel (dry-run)
#   bash social-packages/push-live.sh --apply   # gem Meta Page-tokens (hvis sat) + indlæs 132 kø-opslag
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
APPLY=0
if [[ "${1:-}" == "--apply" ]]; then
  APPLY=1
fi

echo "=== 1. Offline pakke- og preflight-kontrol ==="
python3 "$ROOT/tools/build_social_packages.py" --check
python3 "$ROOT/tools/meta_connect.py" --site-map

SITES=("steamgears.eu" "brygguiden.dk" "warpstorm.online" "photonsleep.com")

if [[ "$APPLY" -eq 0 ]]; then
  echo ""
  echo "=== 2. Tørkørsel pr. site (intet sendt til WordPress) ==="
  for site in "${SITES[@]}"; do
    python3 "$ROOT/tools/load_campaign.py" "$ROOT/social-packages/$site/queue-all-channels.json"
  done
  echo ""
  echo "[DRY-RUN OK] Intet blev ændret live. Kør 'bash social-packages/push-live.sh --apply' hvor Novamira CLI er autentificeret."
  exit 0
fi

if ! command -v novamira >/dev/null 2>&1; then
  echo "[FEJL] 'novamira' CLI findes ikke i PATH på denne maskine." >&2
  exit 1
fi

echo ""
echo "=== 2. Udruller gemte Meta Page-tokens / Page-ID'er ==="
for site in "brygguiden.dk" "photonsleep.com" "warpstorm.online"; do
  if python3 "$ROOT/tools/meta_connect.py" --push-wp --via-novamira --site "$site" >/dev/null 2>&1; then
    echo "  -> Pusher Facebook Page-token + Page-ID til $site"
    python3 "$ROOT/tools/meta_connect.py" --push-wp --via-novamira --site "$site" --apply
  else
    pid="$(python3 -c 'import sys; sys.path.insert(0,"'"$ROOT"'/tools"); import meta_connect as m; print(m.KNOWN_SITE_PAGES[sys.argv[1]]["page_id"])' "$site")"
    echo "  -> Intet lokalt Page-token i ~/.config/steamgears-meta endnu for $site; gemmer verificeret facebook_page_id=$pid"
    novamira --site "$site" --json --yes run steamgears-autopilot/update-settings --input "{\"settings\":{\"facebook_page_id\":\"$pid\"}}" >/dev/null
  fi
done

echo ""
echo "=== 3. Indlæser 33 kø-opslag pr. site (132 i alt) via Novamira ==="
for site in "${SITES[@]}"; do
  echo "--- $site ---"
  python3 "$ROOT/tools/load_campaign.py" "$ROOT/social-packages/$site/queue-all-channels.json" --post --via-novamira
done

echo ""
echo "[LIVE PUSH OK] Alle tilgængelige Meta-indstillinger og kø-opslag er overført."
