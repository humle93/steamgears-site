# Phase 4: Passive income-relaunch (R4 og R5) - Context

**Gathered:** 2026-12-10 (afstemt mod `projektstatus.json` `relaunch`: **66,7 %**, `4 af 6 faser` efter lukning af `R0`–`R3` den 10/12)
**Status:** Ready for owner account gates (`R4` & `R5`)

<domain>
## Phase Boundary

Phase 4 færdiggør **steamgears.eu — passive income-relaunch, plan 8/12** (`relaunch` i `projektstatus.json`) fra **`4 af 6 faser` (`66,7 %`)** til **`6 af 6 faser` (`100 %`, `verified: true`)** efter at Plan (`R0`), Fase 0 (`R1`: `37` WooCommerce-tabeller droppet, `0` `/go/`-links, `0` `/shop/`-links), Fase 1 (`R2`: `19/19` `Uncategorized` ryddet) og Fase 2 (`R3`: `4` indholdssøjler + `20/20` søjleartikler `#2399–#2418` som kladder) blev lukket live den 10/12 2026:

1. **Fase 3 (`R4` — Monetisering, oprydning & trafik, `0 af 1 fase`):**
   - **Ejer-gate:** Tilmeld/godkend **Awin** og **Amazon Associates**, tilkobl **Google Search Console** og **GA4** (bemærk: *Journey by Mediavine* kræver `1.000` tier-1 sessions på 30 dage), og bekræft dataadgangen. Ejeren besluttede 15. december 2026 at beholde `#2261`, `#2259` og de fem *Short Stories* indekserbare. Alle 20 søjleartikler `#2399–#2418` er verificeret offentligt.
   - **Agent-eksekvering efter gate:** Kør GSC-vækstplanen (`docs/library/gsc-seo-growth-plan-2026-11-17.md`) og opdatér SEO-titel/meta/intern-linking på `#292`, `#296`, `#295`, `#550` og `#699`, indsæt godkendte affiliate-links med lovpligtig `rel="sponsored nofollow noopener"` + tydelig affiliate-disclosure over folden, behold de syv sider indekserbare, og kontrollér IndexNow for de publicerede `#2399–#2418` efter godkendte rettelser.
2. **Fase 4 (`R5` — Pinterest & AI-billeder, `0 af 1 fase`):**
   - **Ejer-gate:** Godkend Pinterest OAuth med `boards:read` (+ `pins:write`) scope på opgraderet plugin (`7.119.0+`) og læg én gyldig billedgenereringsnøgle (fx OpenAI) i *Settings → Keys*.
   - **Agent-eksekvering efter gate:** Verificér `SGAP_Channel_Setup::verify('pinterest')`, bekræft automatiske pins med sporingstal (UTM) og planlagte 16:9/2:3 billedkørsler uden brud på `draft-first` (kun publicerede indlæg sendes til Pinterest).

</domain>

<decisions>
## Implementation Decisions

### D-01: Streng overholdelse af `draft-first` (`REQ-15`) og affiliate-mærkning
- Ingen af de `20` søjlekladder (`#2399–#2418`) må skifte status fra `draft` til `publish`, før ejeren udtrykkeligt har godkendt publicering og affiliate-konti.
- Samtlige kommercielle udgående links skal bære `rel="sponsored nofollow noopener"` og en synlig disclosure øverst på artiklen; ingen fiktive tracking-ID'er eller tomme `/go/`-slugs må indsættes.

### D-02: Afhængighed af Phase 3 (`7.119.0` live)
- Pinterest direkte udgivelse, `SGAP_Social_Card` fallback-grafik, `auto_indexnow` og de `15` nøgleguides under *Settings → Keys* ligger i `7.116.0`–`7.119.0`; Phase 4 kører derfor oven på Phase 3's live-opgradering.

</decisions>

<canonical_refs>
## Canonical References

- `projektstatus.json` (`relaunch`: `r0`–`r5`, `blocked_by`)
- `docs/library/steamgears-relaunch-plan-2026-12-08.md`
- `docs/library/relaunch-fase1-2-og-p40-live-2026-12-10.md`
- `docs/library/gsc-seo-growth-plan-2026-11-17.md`
- `docs/library/facebook-og-pinterest-direkte-2026-12-08.md`
- `docs/library/pinterest-genforbindelse-2026-11-09.md`

</canonical_refs>

---
*Phase: 04-passive-income-relaunch*
*Context gathered: 2026-12-10*
