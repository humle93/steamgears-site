# Issue #19: planversion v2 gjort aktiv — live-anvendelse blokeret af manglende adgang (20/12 2026)

**Dato:** 20. december 2026 · **Issue:** [#19](https://github.com/humle93/steamgears-site/issues/19) ·
**Status:** aktiv i repoet; ikke anvendt live

Ejeren valgte **Vej B — planversion v2** den 20. december 2026. Kladden er gjort til den aktive plan, og
`--apply` afviser nu planer med `status: draft`, før nogen site-læsning eller -skrivning. Live-anvendelsen
blev forsøgt samme dag, men stoppede før første kald til sitet, fordi sandkassen mangler en godkendt
Novamira-profil. Ingen ændring er udført på live-sitet.

**Planfil:** [`data/seo-growth-plan-v2-draft.json`](../../data/seo-growth-plan-v2-draft.json) ·
**Status:** `active` · **Aktiveret:** 20/12 2026 ·
**`plan_sha256`:** `1923ddd3d3e796c2e70b9acf37ebf0335181b13d2aeb91d8b912dd9af6e39eb2` ·
**Indlæg:** 45 (uændret fra kladden)

## 1. Ændringen i repoet

- Planen har fået `"status": "active"` (og `"activated": "2026-12-20"`); feltet `notes` siger nu at den er
  valgt af ejeren og erstatter plan v1. Titler, beskrivelser, indholdsregler og schemaforventninger er
  uændrede. V1-planen [`data/seo-growth-plan.json`](../../data/seo-growth-plan.json) er ikke ændret.
- `tools/seo_growth_apply.py`:
  - `validate_plan` accepterer `status` som `draft` eller `active` (eller udeladt, som v1).
  - `load_plan(..., require_active=True)` og `run_apply` afviser `status: draft` med en fejl, før der læses
    eller skrives noget på sitet. `--apply` bruger `require_active=True`; `--dry-run` virker stadig på en kladde.
- Tests i `tools/test_seo_growth_apply.py`: 4 nye tests dækker statusvalidering, `require_active`, at
  `run_apply` afviser en kladde uden klientkald, og at CLI'ens `--apply` afviser kladden før
  Novamira-opslaget. **35 tests består (1 sprunget over)**; `test_seo_growth_verify` **29 tests består**.
- `python3 tools/seo_growth_apply.py --dry-run --plan data/seo-growth-plan-v2-draft.json` → exit 0.

## 2. Live-anvendelse 20/12 2026 — forsøgt og blokeret

```
$ python3 tools/seo_growth_apply.py --apply --plan data/seo-growth-plan-v2-draft.json
FEJL: Novamira-processen fejlede (exit 2)   (exit 2)
```

Novamira CLI 1.4.0 blev installeret i sandkassen, men der findes ingen godkendt site-profil:
`novamira sites list` → `[]`, og `novamira --site steamgears.eu auth status` → `site_not_found`.
En device-login blev startet 20/12 med
`novamira auth login https://steamgears.eu --name steamgears.eu --device`, men udløb uden godkendelse i
browseren (`Error [auth_denied]: Device authorization timed out`). Derfor:

- **0 site-kald, 0 skrivninger, 0 backup/manifest.** `--apply` stoppede før `run_apply` kunne læse sitet.
- Schema-kilden i live 7.123.x (`wp-mu-plugin/cc-media-and-schema-optimizer.php`) findes ikke i repoet.
  Schemaforventningerne kan derfor først bestå efter en live-rettelse af `#editorial-organization`, den
  tredje Organization og det gentagne `#website`-id.

Rå forsøgslog: [`plan-v2-apply-attempt-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-apply-attempt-2026-12-20.json).

## 3. Offentlig kontrol 20/12 2026 (kun læsning)

`python3 tools/seo_growth_verify.py --plan data/seo-growth-plan-v2-draft.json` → **exit 1, `failed`**,
`checked_at` 2026-12-20T02:53:25Z. Rå måling:
[`plan-v2-check-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-check-2026-12-20.json).

- **46 af 49 sider** fejler. `schema_expectations` fejler på forside + 45 indlæg (46), og
  `organization_logo` fejler på forsiden (1).
- **9 indlæg** har endnu ikke planens metadata/indhold: 8 titler, 4 beskrivelser og 3 indlæg med
  indholdsregler (post 10, 14 og 15; post 14 har alle 7 regler tilbage).
- De 3 udgåede butiksadresser består; logoet (media 1028) består.

## 4. Næste skridt

1. Ejeren godkender en ny Novamira device-kode i `/wp-admin/admin.php?page=novamira-oauth-device`
   (koden lever ca. 10 minutter) eller giver en anden godkendt adgang.
2. Ret schemaet i live 7.123.x: fjern `#editorial-organization` og den tredje Organization, og sørg for
   præcis én `#website`-definition.
3. Kør `python3 tools/seo_growth_apply.py --apply --plan data/seo-growth-plan-v2-draft.json --output-dir <ny privat mappe>`,
   og derefter `python3 tools/seo_growth_verify.py --plan data/seo-growth-plan-v2-draft.json --manifest <manifest.json>`.
4. Flyt GSC-efterperioden til 28 hele dage efter den verificerede v2-dato, og flyt opfølgningen 11/1/2027.
5. Tag stilling til de åbne punkter uden for v2: `/go/`-links (13 indlæg, 7 mål), kvalitetshuller (20 uden
   udvalgt billede, 3 under 600 ord, 3 uden FAQ), post 2443 og en eventuel særskilt vægt for v2-arbejdet.

**Procenter:** Issue #19 står fortsat på **1,10 af 1,20 d = 91,7 %** (0,00 d bogført). Blokeret arbejde
tæller ikke som fremgang. Samlet status 98,55 % (271,85 af 275,85).

## Kilder

- [`data/seo-growth-plan-v2-draft.json`](../../data/seo-growth-plan-v2-draft.json) — aktiv plan v2.
- [`reports/seo-growth-2026-12-11/plan-v2-check-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-check-2026-12-20.json) — offentlig kontrol.
- [`reports/seo-growth-2026-12-11/plan-v2-apply-attempt-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-apply-attempt-2026-12-20.json) — forsøget på live-anvendelse.
- [`docs/library/issue-19-plan-v2-kladde-2026-12-20.md`](issue-19-plan-v2-kladde-2026-12-20.md) — kladden før valget.
- [`docs/library/issue-19-beslutningsoplaeg-2026-12-19.md`](issue-19-beslutningsoplaeg-2026-12-19.md) — beslutningsoplægget.
