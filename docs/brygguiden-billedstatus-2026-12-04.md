# Brygguiden: illustrationer og driftsstatus

Målt 4. december 2026. Siden ændrer sig løbende; optællingerne er et øjebliksbillede.

## Illustrationer

De 42 udgivne artikler havde alle et fremhævet billede ifølge WordPress' offentlige REST API. De 31 planlagte artikler og seks kladder er en del af den eksisterende udgivelsesplan; deres status og datoer er ikke ændret i dette pas. Billeddækningen for disse ikke-offentlige indlæg er ikke genoptalt her.

Følgende tre informationssider har nu hver en original AI-illustration som fremhævet billede:

| Side | Medie-ID | Motiv |
| --- | ---: | --- |
| [Om Brygguiden](https://brygguiden.dk/om-kaffeguiden/) | 488 | Kaffekop og notesbog i morgenlys |
| [Sådan tester vi](https://brygguiden.dk/saadan-tester-vi/) | 489 | Notesbog, vægt, timer og kaffe |
| [Sådan tjener vi penge](https://brygguiden.dk/affiliate/) | 490 | Kaffekop og bærbar computer |

Billederne blev gennemset visuelt for motiv og synlige mærker. Hvert medie har en alttekst og billedteksten `Illustration (AI)` i mediebiblioteket. Den offentlige HTML for hver side indeholdt den tilknyttede billedfil ved kontrollen; om temaet viser billedteksten synligt er ikke verificeret.

## Redaktionel praksis

Billederne er illustrationer, ikke dokumentation for personlige produkttests. Brug generiske motiver uden mærker og beskriv ikke produktanbefalinger som egne tests uden dokumenteret grundlag. Bevar billedets AI-mærkning og en relevant alttekst. Planen for billedstil og motiver findes i `docs/library/kaffeguiden-billeder-2026-11-12.md`.

## Kendte opgaver

- Autopilot rapporterede MWAPI HTTP 401 ved den seneste generering. Den tidligere nøglekontrol var ældre end fejlen; adgang skal testes igen uden at dele nøgler.
- 28 opslag stod som fejlede efter billedmangel. Artiklerne har fået billeder, men version 7.102.2 skal ikke antages at genkøe opslag med opdateret billede; kontrollér det enkelte opslag eller opgradér og verificér, før køen genstartes.
- Command Center blev rapporteret som aldrig forbundet til Brygguiden. En forbindelse skal sættes op og testes separat.
- Interne artikellinks er ikke tilføjet i dette pas. Gutenberg-finaliseringen kræver en åben Block Editor Queue i Novamira.

Kontrol af 19 interne og 15 affiliate-adresser gav HTTP 200 ved en tidligere HEAD-kontrol 4. december; det beviser ikke, at provision spores eller at alle produkttilbud er aktuelle.
