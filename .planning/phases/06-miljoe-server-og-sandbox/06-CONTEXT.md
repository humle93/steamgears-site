# Phase 6: Miljø, server og sandbox (S5) - Context

**Gathered:** 2026-12-10 (afstemt mod `projektstatus.json` `miljoe`: **60,3 %**, `1,9 af 3,15 d`, rest `1,25 d` — **AKUT P0** på DB-backup-øvelse dag `31 af 31`!)
**Status:** Unblocked after Phase 1 (`deps_satisfied: true`); awaiting owner panel/secrets gates (AKUT DB-drill i dag!)

**Verificeret 2026-12-11 (S5.12):** 66,7 % (0,10 af 0,15 d). Fixture-kørsel 48712765840
verificerede 3 524 aktive rækker. Tre produktionskørsler sprang øvelsen over, og fristen udløb
10/12. Der er en dokumenteret UpdraftPlus-dump fra 10/12, som endnu mangler restorebevis.
Se [backupkøreplanen](../../../docs/release-og-rollback.md#33-data) for kravene til en særskilt
databasekonto, TLS, grants og de to jobstatusser. Simply dokumenterer 30 dages daglig backup.
Staging og det konkrete Simply-arkiv afventer kontoindsigt, og `main` er målt ubeskyttet.
Den næste produktionsøvelse kræver særskilt godkendelse.

<domain>
## Phase Boundary

Phase 6 er uafhængig af Phase 3 (`Depends on: Phase 1`) og lukker de resterende **`1,25 d`** på **Miljø, server og sandbox (`S5`)** i `projektstatus.json` (`1,9 → 3,15 d`, `60,3 % → 100 %`, `verified: true`), herunder én **AKUT P0-frist der udløber i dag/i morgen**:

1. **AKUT P0 — Månedlig DB-backup-øvelse (`S5.8` / `S5.11`) og CI-automatisering (`S5.12`):**
   - `python3 tools/db_drill_check.py --due` målt `2026-12-10`: seneste kørsel i `reports/db-drill-history.json` er fra **`2026-11-09`** (`31 dage siden · 0 dage tilbage`, RTO `6 s`, `269` tabeller, `0` afvigelser). Fra **2026-12-11** (dag `32 > 31`) fejler `tools/db_drill_check.py` i `tools/natlige-vaern.sh`!
   - **Straks-løsning:** Enten (a) ejeren lægger de 4 repository-secrets `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (plus åbner runner-/fjernadgang hos Simply `mysql58.unoeuro.com`) og udløser `.github/workflows/backup-doelse.yml` (`tools/db_drill_ci.py`, lukker også de sidste `0,05 d` af `S5.12`), **eller** (b) ejeren beder agenten køre `python3 tools/wp_db_drill.py` over autoriseret MCP med det samme for at forny 31-dages-serien i `reports/db-drill-history.json` (bemærk at databasen nu har `37` færre tabeller efter WC-oprydningen 10/12).
   - **Resterende del af `S5.8`:** Bekræftelse i Simply-hostpanelet af værtens backup-politik med opbevaring `≥ 14 dage` samt gendannelsestest til staging.
2. **Simply staging-subdomæne + TLS-certifikat (`S5.1`):**
   - Oprettelse af staging-subdomæne (fx `staging.steamgears.eu`) med HTTPS-certifikat, adgangsbeskyttelse/`noindex` så søgemaskiner aldrig indekserer staging, og isoleret DB-præfiks/database.
3. **Udgående mail-autentificering i Simply DNS (`S5.7`):**
   - Tilføjelse og ekstern DNS-verifikation (`dig TXT`) af DKIM CNAME/TXT og `_dmarc.steamgears.eu` TXT-record i Simplys DNS-panel.
4. **GitHub branch protection & miljø-værn (`S5.9`):**
   - Aktivering af branch protection / ruleset på `main` i `humle93/steamgears-site` (kræver GitHub Pro/Team på privat repo eller gældende ruleset): forbud mod force-push/sletning og krav om grønne status-checks (`commit-vaern`, `projektstatus`, `plugin-ci`).

</domain>

<decisions>
## Implementation Decisions

### D-01: AKUT prioritering af DB-backup-øvelsen (`31`-dages-gaten)
- Task 1 i `06-01-PLAN.md` er udskilt som selvstændig straks-handling, så 31-dages-uret i `reports/db-drill-history.json` kan nulstilles med det samme uden at skulle vente på Simply staging (`S5.1`) eller GitHub Pro (`S5.9`).

### D-02: Ingen adgangskoder i argv eller git (`REQ-21`)
- `tools/db_drill_ci.py` skriver MySQL-adgangskoden til en midlertidig `0600` `my.cnf`-fil (verificeret af 46 offline-fixtures i `--selftest`); secrets må kun gemmes i GitHub Repository Secrets (`gh secret set` / GitHub UI), aldrig i filer eller kommandolinjer i repoet.

</decisions>

<canonical_refs>
## Canonical References

- `AGENTS.md` (§4 Månedlig backup-øvelse `tools/db_drill_check.py` & `tools/db_drill_ci.py`)
- `projektstatus.json` (`miljoe`: `s5`, `blocked_by`)
- `docs/roadmap.md` (`S5.1`–`S5.12`)
- `tools/wp_db_drill.py`, `tools/db_drill_ci.py`, `tools/db_drill_check.py`
- `.github/workflows/backup-doelse.yml`
- `reports/db-drill-history.json`

</canonical_refs>

---
*Phase: 06-miljoe-server-og-sandbox*
*Context gathered: 2026-12-10*
