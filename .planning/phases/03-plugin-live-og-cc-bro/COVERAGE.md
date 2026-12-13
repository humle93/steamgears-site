# Fase 3 API-dækning

Omfanget følger [faseplanen](03-01-PLAN.md) og [live-tjeklisten](03-VERIFICATION.md). `INTEGRATE` angiver, at kapabiliteten indgår i accepttesten af den eksisterende integration. Resultater registreres i [03-UAT.md](03-UAT.md).

| capability | decision | reason |
| --- | --- | --- |
| Autopilot-status og WordPress-pluginliste på fire sites | INTEGRATE | Sammenhold aktive versioner og W3 Total Cache-status. |
| WordPress SSO til Command Center | INTEGRATE | Verificér HTTPS, landing på Forbindelser og afvisning af genbrugt billet. |
| `GET /sgap/v1/snapshot` | INTEGRATE | Kontrollér autentificering, version og `site_url` på alle fire sites samt `request_id` for P47. |
| `POST /sgap/v1/niche` | INTEGRATE | Verificér dry-run og genafspilning med samme `X-Op-Id`. |
| `GET /sgap/v1/operations/{op_id}` | INTEGRATE | Slå operationen fra P47-testen op. |
| `POST /sgap/v1/priorities` | INTEGRATE | Verificér et rigtigt Command Center-poll sammen med snapshot. |
| `/sgap/v1/deploy-requests` | INTEGRATE | Følg en testanmodning fra Command Center-poll til statusopdatering med draft-first. |
| OpenRouter-forbindelsestest | INTEGRATE | Kontrollér at forbindelsestesten giver grønt `Last test` i WordPress. |
| Kanalopsætning og presets | INTEGRATE | Kontrollér kanalverifikation, social card og IndexNow-indstilling på de fire sites. |
| Rank Math-forsidebro | INTEGRATE | Kontrollér `site-info`, `get-blog-home-meta` og `update-blog-home-meta` med tilbageførsel. |
