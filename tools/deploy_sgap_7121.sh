#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Steamgears Autopilot v7.121.0 — Idempotent Install, Backup & Archive Script
# Kan køres i:
#   A) Termux / Ultra.cc VPS / Antigravity i ~/steamgears-site (Git-repo mode)
#   B) Direkte i en WordPress-rodmappe med WP-CLI (Live WP mode)
#
# Regel-overholdelse:
#   - Sletter ALDRIG historik: tager ZIP-backup først og flytter gamle
#     WooCommerce-filer til legacy-archive/ (eller wp-content/sgap-legacy-mu-archive/).
#   - Rører ALDRIG Novamira-pluginnet.
# ==============================================================================

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
TARGET_DIR="${1:-$(pwd)}"

echo "==> [1/6] Detekterer miljø i: ${TARGET_DIR}"

PLUGIN_DIR=""
WP_ROOT=""
MODE=""

if [[ -d "${TARGET_DIR}/plugins/steamgears-autopilot" ]]; then
    MODE="repo"
    PLUGIN_DIR="${TARGET_DIR}/plugins/steamgears-autopilot"
elif [[ -d "${TARGET_DIR}/wp-content/plugins/steamgears-autopilot" ]]; then
    MODE="wp_live"
    WP_ROOT="${TARGET_DIR}"
    PLUGIN_DIR="${TARGET_DIR}/wp-content/plugins/steamgears-autopilot"
elif [[ "$(basename "${TARGET_DIR}")" == "steamgears-autopilot" && -d "${TARGET_DIR}/includes" ]]; then
    MODE="plugin_only"
    PLUGIN_DIR="${TARGET_DIR}"
else
    echo "FEJL: Kunne ikke finde plugins/steamgears-autopilot i ${TARGET_DIR}."
    echo "Brug: bash deploy_sgap_7121.sh ~/steamgears-site  (eller sti til WP-rod)"
    exit 1
fi

echo "    Miljø: ${MODE} | Plugin-sti: ${PLUGIN_DIR}"

# 1. Før-backup (intet må mistes)
BACKUP_DIR="${TARGET_DIR}/backups_sgap_7121"
mkdir -p "${BACKUP_DIR}"
BACKUP_ZIP="${BACKUP_DIR}/sgap-pre-7121-${STAMP}.zip"

echo "==> [2/6] Pakker sikkerhedskopi før ændringer -> ${BACKUP_ZIP}"
python3 - "${PLUGIN_DIR}" "${BACKUP_ZIP}" <<'PY'
import os, sys, zipfile
src, dst = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(dst, "w", zipfile.ZIP_DEFLATED) as zf:
    for root, _, files in os.walk(src):
        for f in files:
            full = os.path.join(root, f)
            zf.write(full, os.path.relpath(full, os.path.dirname(src)))
print("    Backup OK:", dst)
PY

# Synkronisér backup til Google Drive (90_Backups_og_Snapshots) hvis rclone remote 'gdrive:' findes
if command -v rclone >/dev/null 2>&1 && rclone listremotes 2>/dev/null | grep -q '^gdrive:$'; then
    echo "    Kopierer backup til gdrive:website/90_Backups_og_Snapshots/ ..."
    rclone copy "${BACKUP_ZIP}" "gdrive:website/90_Backups_og_Snapshots/" || true
fi

# 2. Fase 0: Flyt udfasede WooCommerce-moduler til legacy-archive/ (slet intet!)
echo "==> [3/6] Arkiverer udfasede WooCommerce/shop-moduler til legacy-archive/"
LEGACY_DIR="${PLUGIN_DIR}/legacy-archive/${STAMP}"
mkdir -p "${LEGACY_DIR}"

WOO_CANDIDATES=(
    "merchant-feed.php"
    "google-merchant.php"
    "woocommerce.php"
    "wc-attribution.php"
    "shop-schema.php"
    "product-schema.php"
    "withdrawal-email.php"
)

for wf in "${WOO_CANDIDATES[@]}"; do
    if [[ -f "${PLUGIN_DIR}/includes/${wf}" ]]; then
        mv "${PLUGIN_DIR}/includes/${wf}" "${LEGACY_DIR}/${wf}"
        echo "    Arkiveret plugin-modul: includes/${wf} -> legacy-archive/${STAMP}/${wf}"
    fi
done

# Hvis vi kører i live WP-rod, arkivér også gamle WooCommerce MU-plugins (rør aldrig Novamira!)
if [[ "${MODE}" == "wp_live" && -d "${WP_ROOT}/wp-content/mu-plugins" ]]; then
    MU_ARCHIVE="${WP_ROOT}/wp-content/sgap-legacy-mu-archive/${STAMP}"
    mkdir -p "${MU_ARCHIVE}"
    MU_WOO_FILES=(
        "disable-woo-mcp.php"
        "sgap-product-schema.php"
        "sgap-shop-compliance.php"
        "sgap-shop-h1.php"
        "sgap-shop-schema.php"
        "sgap-withdrawal-email.php"
        "sgap-catalog-cleanup.php"
    )
    for muf in "${MU_WOO_FILES[@]}"; do
        if [[ -f "${WP_ROOT}/wp-content/mu-plugins/${muf}" ]]; then
            mv "${WP_ROOT}/wp-content/mu-plugins/${muf}" "${MU_ARCHIVE}/${muf}"
            echo "    Arkiveret gammelt shop MU-plugin: ${muf} -> wp-content/sgap-legacy-mu-archive/${STAMP}/"
        fi
    done
fi

# 3. Installér de nye v7.121.0 PHP 8.5-moduler
echo "==> [4/6] Kopierer v7.121.0 Passive Core moduler ind i ${PLUGIN_DIR}/includes/"
mkdir -p "${PLUGIN_DIR}/includes"
for mod in site-presets.php openrouter-failover.php affiliate-telemetry.php social-card.php channel-health.php scheduler.php loader-7121.php; do
    cp -f "${SCRIPT_DIR}/includes/${mod}" "${PLUGIN_DIR}/includes/${mod}"
    echo "    Installeret: includes/${mod}"
done

# 4. Kobl loader-7121.php ind i hovedfilen og bump version til 7.121.0 idempotent
MAIN_PHP="${PLUGIN_DIR}/steamgears-autopilot.php"
if [[ -f "${MAIN_PHP}" ]]; then
    python3 - "${MAIN_PHP}" <<'PY'
import re, sys
from pathlib import Path

p = Path(sys.argv[1])
txt = p.read_text(encoding="utf-8")

# Bump Version header og SGAP_VERSION konstant
txt = re.sub(r'(\*\s*Version:\s*)[0-9]+\.[0-9]+\.[0-9]+', r'\g<1>7.121.0', txt)
txt = re.sub(r"(define\(\s*['\"]SGAP_VERSION['\"]\s*,\s*['\"])[0-9]+\.[0-9]+\.[0-9]+(['\"]\s*\))", r"\g<1>7.121.0\g<2>", txt)

loader_line = "require_once __DIR__ . '/includes/loader-7121.php';"
if "loader-7121.php" not in txt:
    txt = txt.rstrip() + "\n\n// v7.121.0 Passive Multi-Site Core\n" + loader_line + "\n"

p.write_text(txt, encoding="utf-8")
print("    Opdateret steamgears-autopilot.php -> v7.121.0 + loader-7121.php")
PY
fi

# 5. PHP 8.5 syntakskontrol + byg distributionsklar ZIP
echo "==> [5/6] Kører syntakskontrol og bygger steamgears-autopilot-v7.121.0.zip"
PHP_BIN=""
if command -v php >/dev/null 2>&1; then
    PHP_BIN="php"
elif [[ -x "${TARGET_DIR}/.tools/php" ]]; then
    PHP_BIN="${TARGET_DIR}/.tools/php"
fi

if [[ -n "${PHP_BIN}" ]]; then
    for f in "${PLUGIN_DIR}/includes/"*.php; do
        "${PHP_BIN}" -l "${f}" >/dev/null
    done
    [[ -f "${MAIN_PHP}" ]] && "${PHP_BIN}" -l "${MAIN_PHP}" >/dev/null
    echo "    PHP lint PASS (0 syntaksfejl)."
else
    echo "    (Info) Ingen lokal php-binær i PATH — springer lokal php -l over."
fi

DIST_ZIP="${TARGET_DIR}/steamgears-autopilot-v7.121.0.zip"
python3 - "${PLUGIN_DIR}" "${DIST_ZIP}" <<'PY'
import os, sys, zipfile
src, dst = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(dst, "w", zipfile.ZIP_DEFLATED) as zf:
    for root, dirs, files in os.walk(src):
        # Undlad legacy-archive i selve live-distributions-zippen så pakken er slank
        dirs[:] = [d for d in dirs if d != "legacy-archive"]
        for f in files:
            full = os.path.join(root, f)
            arcname = os.path.join("steamgears-autopilot", os.path.relpath(full, src))
            zf.write(full, arcname)
print("    Bygget slank release-ZIP:", dst)
PY

# 6. Hvis WP-CLI er aktiv i en live WP-rod, kør DB-migrering + auto Site Preset
echo "==> [6/6] Afslutter konfiguration"
if [[ "${MODE}" == "wp_live" ]] && command -v wp >/dev/null 2>&1; then
    wp eval '
        if (class_exists("SGAP_Scheduler")) { SGAP_Scheduler::ensure_queue_schema(); }
        if (class_exists("SGAP_Affiliate_Telemetry")) { SGAP_Affiliate_Telemetry::maybe_upgrade_schema(); }
        if (class_exists("SGAP_Site_Presets")) {
            $res = SGAP_Site_Presets::apply_preset("auto");
            echo "    Aktivt Site Preset: " . ($res["preset_key"] ?? "unknown") . "\n";
        }
    '
    wp cache flush || true
else
    echo "    Repo-opdatering færdig! Næste trin for live-udrulning:"
    echo "    1) git status && git add plugins/steamgears-autopilot && git commit -m 'Release Steamgears Autopilot v7.121.0 Passive Core' && git push origin main"
    echo "    2) Kør derefter ability 'steamgears-autopilot/update' og 'steamgears-autopilot/apply-preset' på dine sites (eller upload ${DIST_ZIP} i WP Admin)."
fi

echo "==> FÆRDIG (v7.121.0)"
