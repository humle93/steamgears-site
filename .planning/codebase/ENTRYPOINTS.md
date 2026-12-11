# Indgange til kodebasen

_Kortlagt 2026-12-11 på `a601eb0049c1ed14cc5a8f5a8b301c5732903745`, plugin `7.119.0`. Se [ARCHITECTURE.md](ARCHITECTURE.md) og [INTEGRATIONS.md](INTEGRATIONS.md)._

## Plugin og UI

Alle `includes/`- og `assets/`-stier nedenfor er relative til `plugins/steamgears-autopilot/`.

| Indgang | Fil / klasse | Virkning |
| --- | --- | --- |
| WordPress loader | `steamgears-autopilot.php` | Header, ABSPATH- og dubletværn, 66 includes, init af moduler og betinget Cirla |
| Installation og kerne | `includes/core.php`, `SGAP_Install` | Skema, opgraderingskontrol og centrale klasser |
| Synlig adminmenu | `includes/admin-menu.php`, `SGAP_Menu` | Status og Settings; tidligere/skjulte registreringer er ikke dermed slettet |
| Admin-rendering | `includes/core.php`, `SGAP_Admin` | Statusvisning, admin-post-handlere, legacy-navigation og capability-/nonce-kontrol |
| Indstillinger | `includes/core.php`, `SGAP_Settings`; `includes/setup.php` | Options-registrering, settingsfelter og opsætningsflow |
| UI-assets | `includes/assets.php`, `includes/admin-ui.php`, `assets/status.css` | Afgrænset indlæsning af JS/CSS og fælles visuelle komponenter |

## REST, Command Center og indhold

| Indgang | Kilde | Grænse |
| --- | --- | --- |
| REST `/sgap/v1` | `includes/core.php`, `SGAP_REST` | Kø, kladder, snapshot og statistik; rettigheder afgøres pr. callback |
| Parring og unpair | `includes/cc-pair.php`, `SGAP_CC_Pair` | `/pair` har egen engangskodekontrol; `/unpair` kræver administratorrettighed |
| CC-forbindelse | `includes/command-center.php` | Forbindelse og SSO-flow; serveren ligger i `humle93/command-center` |
| Operationskvitteringer | `includes/operations.php`, `SGAP_Operations` | `/operations/{op_id}` kan læses med `manage_options` eller `edit_posts` |
| Nichesider | `includes/niche-deploy.php`, `SGAP_Niche_Deploy` | `/niche`, `/niche/runs`, `/niche/rollback`; kladder og rollback-oplysninger |
| MCP-bro | `includes/mcp-tools.php`, `includes/mcp-auth.php`, `includes/abilities.php` | Værktøjer og abilities; læs hver handlers auth og sideeffekter |
| Indhold og kø | `includes/generator.php`, `includes/automation.php`, `includes/scheduler.php` | Generering, planlægning og WordPress-hooks; providers kan kalde eksterne API'er |
| Forum og Reddit | `includes/forum.php`, `includes/reddit.php` | Forumvisning, modereret indsendelse og valgfri Reddit-integration |

## Repository-værktøjer

| Kommando / fil | Virkning |
| --- | --- |
| `python3 projektstatus.py --check` | Kontrollerer skema, procentregnestykker og genererede statusblokke |
| `python3 tools/gsd_manager.py --state review` | Læser en prioriteret kø; udfører og autoriserer ikke opgaverne |
| `python3 tools/commit_check.py --message-file <fil>` | Validerer commit-beskedens Modul/Før/Efter/Δ/Grundlag |
| `python3 tools/patch_notes.py --check` | Afstemmer version og changelog |
| `python3 tools/release.py --check` | Release-preflight; kræver korrekt Git-tilstand |
| `php plugins/tests/smoke.php` | Offline PHP-harness med WordPress-stubs |
| `tools/wp_e2e_env.py` | Separat WordPress-miljø til E2E-scripts |
| `tools/md_to_pdf.py` | Markdown til rapport-PDF |
| `tools/mcp_project_profile.py` | Læsende lokal profilserver med status og roadmap-kontekst |

`tools/live_state.py`, `tools/mcp_oauth.py`, `tools/mcp_keepalive.py` og `tools/wp_db_drill.py` er ikke almindelig kodekortlægning. Nogle fornyer tokens eller udfører operationer; inspicér grænser og aktuel autorisation før brug.
