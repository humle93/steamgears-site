# REQUIREMENTS — steamgears-site

Status: open / met / dropped. Tal i parentes er projekt-id'er fra `projektstatus.json`.

## Butikken (højeste prioritet)

- REQ-1 Kataloget har publicerede produkter, og Store API viser dem. **open** — 01-12-2026: `wp_count_posts(product)` = 0 publish · 93 draft · 49 trash; Store API `x-wp-total: 0`. Kataloget er *ikke* slettet: varerne står som kladder (`site`, `rebrand`)
- REQ-2 Kurv og kasse svarer (ikke 404) og en testordre kan gennemføres. **open** — `/cart/` var 404 den 29-11 (docs/library/butik-svarer-tomt-2026-11-29.md); ikke målt igen
- REQ-3 De seks kollektioner fra rebrandet har varer; witchy-tarot venter på ejerens ja til gendannelse af 567. **open** (`rebrand`)
- REQ-4 Mockups til batch 4 (`rebrand`, 0 af 5 t). **open, kræver billeder**

## Indhold og SEO

- REQ-5 Guide-copyen er indsat i 292/296/295, side 550 og post 699 (DKK), og `tools/guide_check.py` består. **open** — kræver skriveadgang (`seo`)
- REQ-6 GSC-vækstplanen fra 17-11 er implementeret (1,20 d), og GSC er målt igen 28 dage senere. **open** — ingen blokering (`gscseo`)
- REQ-7 Forum/Reddit spor A kører med UTM (F6). **open** (`forum`)

## Miljø og drift

- REQ-8 Sandkasse på subdomæne med certifikat (S5.1). **open, ejer** (`miljoe`)
- REQ-9 DKIM/DMARC på steamgears.eu (S5.7). **open, ejer** — zonen var uændret ved måling 9-11
- REQ-10 Autopilot: et rigtigt kald fra Command Center (P9.8) og ét rigtigt opslag pr. social kanal (P11). **open, ejer** (`plugin`)
- REQ-11 Cirla-modulet målt over et 24-timers vindue uden tilbagefald (C7). **open** (`cirla`)
- REQ-12 Sitemap svarer. **met** — `/sitemap_index.xml` → 200 (01-12-2026)

## Porteføljen

- REQ-13 KABINE spores ét sted. **open** — `projektstatus.json` her viser KABINE med 34 t i nævneren, mens `humle93/kabine` viser 26 t; de to repos er uenige om samme projekt
