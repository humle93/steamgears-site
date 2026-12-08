# P37 målt med rigtig Rank Math — den femte fase var «liveverifikation med Rank Math»

**Kort:** P37 («Rank Math på forsiden med seneste indlæg») stod som **fire af fem faser** verificeret:
kontrakt, PHP-kode, smoke-test og installationspakke. Den femte fase krævede Rank Math, som ikke kører i
sandkassen — men Rank Math er gratis på wordpress.org, så fasen kunne måles på et rigtigt WordPress
**5/12 2026** med **Rank Math 1.0.283**, WordPress 7.1.5, SQLite og PHP 8.3.14. Kørslen er **15/15 PASS**,
tre gange i træk (én af dem på en frisk installation), og den viste at evnerne virker på Rank Maths egne
indstillinger — men også at Rank Math **intet printer i frontend** før registreringen er sprunget over.

## 1. Kørslen

```bash
python3 tools/wp_rankmath_e2e.py                # genbruger engangssitet
python3 tools/wp_rankmath_e2e.py --fresh        # ny installation
python3 tools/wp_rankmath_e2e.py --json /tmp/rankmath.json
```

Scriptet bygger engangssitet med det delte [`wp_e2e_env.py`](../../tools/wp_e2e_env.py) (WordPress + SQLite),
installerer plugin'ets udgivne pakke fra `release.py --build-zip`, henter **`seo-by-rank-math.zip`** fra
wordpress.org og aktiverer det. Derefter kaldes plugin'ets egne to evner — `SGAP_MCP_Tools::get_blog_home_meta()`
og `SGAP_MCP_Tools::update_blog_home_meta()` — og forsiden hentes over HTTP for at se hvad Rank Math selv
printer.

Exit: **0** = 15/15 PASS, **1** = en check fejlede, **2** = miljøet kunne ikke bygges.

## 2. Det målte output

```text
PASS Rank Math er aktiv — RANK_MATH_VERSION 1.0.283
PASS statisk forside afvises med sgap_blog_home_unavailable — sgap_blog_home_unavailable
PASS forsidens titel og beskrivelse læses fra Rank Math — {"title":"%sitename% %page% %sep% %sitedesc%","description":""}
PASS forældede forventede værdier afvises med sgap_blog_home_changed — sgap_blog_home_changed
PASS markup afvises som ikke-tekst, og titlen står urørt — sgap_blog_home_invalid
PASS opdateringen gemmer og læser begge felter tilbage — {"title":"Steamgears testforside","description":"En beskrivelse skrevet af evnen, ikke af en formular."}
PASS Rank Maths egen option bærer de nye værdier — ["Steamgears testforside","En beskrivelse skrevet af evnen, ikke af en formular."]
PASS kun de to forsidfelter er ændret i Rank Math — ændret: homepage_description, homepage_title · forsvundet: 0
PASS Rank Math printer den nye titel på forsiden — 200 · <title>Steamgears testforside</title>
PASS Rank Math printer den nye beskrivelse som meta description — En beskrivelse skrevet af evnen, ikke af en formular.
PASS beskrivelsen står stadig som den blev skrevet — En beskrivelse skrevet af evnen, ikke af en formular.
PASS fortryd gendanner en tom beskrivelse — {"title":"Steamgears testforside","description":""}
PASS titlen kan sættes tilbage til den oprindelige — %sitename% %page% %sep% %sitedesc%
PASS efter fortryd er meta description tom igen — ingen meta description
== 15/15 PASS — WordPress 7.1.5 · plugin 7.110.1 · Rank Math 1.0.283 · PHP 8.3.14
```

Det er den femte fase: evnen læser Rank Maths **egne** indstillinger (`rank-math-options-titles` →
`homepage_title` / `homepage_description`), skriver dem, og **Rank Math bruger dem** — `<title>` og
`<meta name="description">` på `/` kommer fra Rank Math selv, ikke fra WordPress' fallback. At kun de to
nøgler ændrer sig (fingeraftryk pr. topniveau-nøgle før/efter) viser at resten af Rank Maths indstillinger
står urørt, og at fortryd kan gendanne en **tom** beskrivelse er den regel posten blev bygget på.

## 3. Fælden: Rank Math printer intet før registreringen er sprunget over

Første kørsel gav **13/15**: evnerne virkede, men forsiden svarede `<title>Brygguiden</title>` og havde
ingen `meta description`. Årsagen er ikke plugin'ets kode: Rank Maths `init_frontend()` returnerer tidligt når
`Registration::$invalid` er sand (`rank-math.php:390`), og det er den indtil registreringen er gennemført
**eller sprunget over** — `Helper::is_invalid_registration()` (`includes/helpers/class-conditional.php:97`)
siger ja indtil `rank_math_registration_skip` er sat. Wizardens egen «Skip»-knap gør præcis dette
(`includes/admin/class-registration.php:284`).

Testen sætter nu den samme option, som ejeren ville gøre med ét klik, og skriver det i outputtet. På et
levende site betyder det: **Rank Math skriver først titler og beskrivelser, når registreringen er sprunget
over** — en side der ligner «Rank Math virker ikke» kan være en side hvor wizarden aldrig blev færdig.

## 4. Grænsen for målingen

- **Sitet er ikke steamgears.eu.** Det er en rigtig WordPress med den udgivne kode og rigtig Rank Math —
  samme standard som P24/P25 (29/11) og P34/P36 (5/12). Et spotcheck på det levende site kræver ejerens
  MCP-adgang (token svarer 401) og indgår ikke i P37's 0,1 d.
- **Rank Math er standardopsætningen**, ikke steamgears.eu's egne indstillinger. Målt er kontrakten mellem
  plugin'et og Rank Maths option, ikke hvordan forsiden ser ud i dag.

## 5. Hvad det flytter

P37 går **0,08 → 0,10 d** (den femte fase var de sidste 0,02), så plugin'et går **46,61 → 46,63 af 46,95 d**.
Procenten runder til **99,3 %** både før og efter (46,61/46,95 = 99,28 %, 46,63/46,95 = 99,32 %), så tallet
står uændret — men grundlaget er nu sandt: alle fem faser i P37 er målt.

**Bevis:** tre kørsler 5/12 2026 af `python3 tools/wp_rankmath_e2e.py` (én med `--fresh`), **15/15 PASS** hver
gang, på WordPress 7.1.5, plugin 7.110.1, Rank Math 1.0.283 og PHP 8.3.14.
