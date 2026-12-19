---
phase: 06-miljoe-server-og-sandbox
verified: 2026-12-15
status: human_needed
---

# Fase 6 · Live-verifikation

| Kriterium | Måling |
| --- | --- |
| S5.8 / S5.11 · Backupprøve | Den 13. december bestod den manuelle gendannelse med 285 af 285 tabeller, 0 rækkeafvigelser, 0 rester og 11 sekunders RTO. Fristværnet bestod den 15. december. Næste frist er 13. januar 2027. |
| S5.1 · Staging | HTTPS-kontrollen af `staging.steamgears.eu` stoppede, fordi certifikatet ikke matcher værtsnavnet. Adgangsbeskyttelse og gendannelse i staging er åbne. |
| S5.7 · Mail-DNS | Offentlige opslag viste DMARC med `p=reject`, SPF med `include:spf.simply.com` og DKIM-selector `simplycom2` som CNAME til `dkim2.simply.com`. |
| S5.8 · Opbevaring | Kontoens gendannelsespunkter og opbevaringsperiode afventer bekræftelse i Simply. |
| S5.9 · Branch protection | GitHub meldte `Branch not protected` og returnerede ingen aktive branch rules for `main`. |
| S5.12 · CI-prøve | GitHub viste ingen `DB_*` repository-secrets. De to seneste kørsler af backup-workflowet fejlede. |

[Backuphistorik](../../../reports/db-drill-history.json) · [Gendannelsesrapport](../../../docs/library/db-gendannelsesproeve-2026-12-13.md)

## Udestår

Tilslut isoleret staging med gyldigt TLS-certifikat. Bekræft kontoens backup-opbevaring, og gennemfør en gendannelse til staging. Sæt de krævede CI-secrets og verificér en automatisk backupprøve. Bekræft kravene til branch protection sammen med ejeren.
