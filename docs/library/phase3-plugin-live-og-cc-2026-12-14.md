# Fase 3 · Plugin og Command Center

14. december 2026. Ejeren har godkendt alle tre accepttests. De sidste 0,21 udviklerdage fordeler sig på P9.8 (0,05), P33 (0,01), P44 (0,05) og P46 (0,10). Pluginstatus er 49,85 af 49,85 dage.

## Livekontrol

| Kontrol | Grundlag |
| --- | --- |
| Version, snapshot og cache | Accepttest 1. Steamgears kørte 7.119.5, Brygguiden 7.120.3 og Warpstorm samt Photonsleep 7.119.3. |
| Command Center 7.118.0 | Health, SSO-landing, engangsbillet og snapshot er dokumenteret i livekontrollen. Ejeren bekræftede priorities-poll og deploy-request med statusopdatering i test 2. |
| Administration og kanaler | Livekontrollen dokumenterede P43 og P45. Ejeren bekræftede menu, kanalopsætning på fire sites og Rank Math apply/fortryd i test 3. |

## P47

For en ny operationsnøgle returnerede begge forhåndsvisninger applied=false. Opslaget returnerede found=false. Ejeren godkendte denne skrivefri kontrakt. Ved apply gemmes resultatet, og gentagelse med samme nøgle returnerer replayed=true. Den sidste adfærd er verificeret lokalt.

## Regression

PHP 8.5.13 med GD gennemførte 1.924 smoke-checks med nul fejl i arbejdstræet. Den oprindelige release-preflight for 7.119.0 og dens WordPress E2E-resultater er registreret i faseverifikationen.

[Livekontrol før accept](gsd-livekontrol-2026-12-14.md) · [Acceptprotokol](../../.planning/phases/03-plugin-live-og-cc-bro/03-UAT.md)
