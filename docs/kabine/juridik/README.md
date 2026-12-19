# KABINE — de juridiske sider og de 36 felter der mangler (målt 19/12 2026)

**Teksterne er allerede skrevet.** Handelsbetingelser, privatlivspolitik, fortrydelse, levering/retur og
kontakt ligger som færdig HTML i [`deploy/nicher/indhold/kabine.json`](../../../deploy/nicher/indhold/kabine.json)
`pages[2]` og `pages[4]`–`pages[7]` (skrevet 10/11, 2,0 af 2,5 t krediteret). Dette dokument
er **ikke** en kopi af teksten — en kopi ville blive en anden sandhed, næste gang nogen retter i JSON'en. Det
er verificeringen og indsæt-listen: hvilke felter der står åbne, hvor de står, og hvad der skal ind.

**Målt 19/12 2026:** 8 sider i alt, og hele `kabine.json` rummer **36 unikke pladsholdere i 69 forekomster**,
alle markeret som `[EJER: …]`, og **0 umarkerede huller** (grep efter `TODO`, `XXX`, `[indsæt`, `[udfyld` gav
0 hits). Heraf står 29 unikke i 57 forekomster i de seks sider, og 7 unikke i 12 forekomster i produkter og
mails.

`tools/deploy/niche_preflight.py` findes ikke i repoet: værktøjet blev fjernet 2/12 sammen med butiksdelen.
Den gamle preflight-kørsel kan derfor ikke gentages.

## Siderne

| Side | Sted i JSON | Tegn | Åbne felter (forekomster) |
| --- | --- | --- | --- |
| Handelsbetingelser | `pages[4].body` | 3 756 | 14 |
| Privatlivspolitik | `pages[5].body` | 3 791 | 17 |
| Fortrydelse (formular + regler) | `pages[6].body` | 2 400 | 6 |
| Levering og retur | `pages[2].body` | 2 072 | 10 |
| Kontakt | `pages[7].body` | 1 300 | 7 |
| Om os | `pages[1].body` | 1 183 | 3 |

Tabellen tæller forekomster i de seks sider. De sidste 7 felter står i produkter og mails — se afsnittet
nedenfor.

## De 29 felter på siderne — indsæt-listen

Type: **E1** = virksomhedens data, **E2** = GPSR/leverandør, **E3** = emballageregistrering,
**E4** = platform/udbyder, **Valg** = en beslutning, ikke en oplysning, **Måling** = et tal der skal måles på
en fysisk prøve, **Tekst** = en sætning med ejerens egne ord.

| # | Pladsholder | Type | Står på | Hvad der skal ind |
| --- | --- | --- | --- | --- |
| 1 | `[EJER: registreret firmanavn]` | E1 | handelsbetingelser, privatliv, fortrydelse, kontakt, om os | det registrerede navn, ikke brandnavnet KABINE |
| 2 | `[EJER: CVR-nummer]` | E1 | handelsbetingelser, privatliv, kontakt | 8 cifre |
| 3 | `[EJER: adresse]` | E1 | handelsbetingelser, privatliv, fortrydelse, kontakt (5 steder i alt) | gade, postnr. og by |
| 4 | `[EJER: butikkens e-mail]` | E1 | fem af de seks sider (9 steder) | én postkasse, der læses dagligt |
| 5 | `[EJER: telefon]` | E1 | handelsbetingelser, kontakt | telefonnummer med landekode |
| 6 | `[EJER: returadresse]` | E1 | levering og retur, fortrydelse | hvor pakker faktisk kan modtages |
| 7 | `[EJER: timer]` | Valg | om os, kontakt | svartid i timer på hverdage |
| 8 | `[EJER: dato]` | E1 | handelsbetingelser, privatliv | datoen siden lægges op |
| 9 | `[EJER: registreringsnummer]` | E3 | handelsbetingelser | nr. fra producentregistret for emballage |
| 10 | `[EJER: navn og adresse på EU-ansvarlig person]` | E2 | handelsbetingelser | jer selv, hvis I er etableret i DK — ellers leverandøren |
| 11 | `[EJER: e-mail for den EU-ansvarlige]` | E2 | handelsbetingelser | postkasse der kan svare på GPSR-spørgsmål |
| 12 | `[EJER: betalingsmetoder]` | Valg | handelsbetingelser | kun de metoder der er åbne i kassen |
| 13 | `[EJER: betalingsudbyder]` | E4 | handelsbetingelser, privatliv (3 steder) | fx MobilePay, QuickPay eller Stripe |
| 14 | `[EJER: kunde/butik]` | Valg | handelsbetingelser | **slet det ene ord** — se fælde 1 |
| 15 | `[EJER: eventuel brancheklageordning.]` | Valg | handelsbetingelser | en sætning, eller slet punktummet og feltet |
| 16 | `[EJER: webshop-platform]` | E4 | privatliv (2 steder) | Shopify, når butikken er oprettet |
| 17 | `[EJER: fragtfirma]` | E4 | levering og retur, privatliv | carrier ved navn |
| 18 | `[EJER: e-mail- og analyseværktøjer]` | E4 | privatliv | de apps der faktisk installeres |
| 19 | `[EJER: statistikudbyder]` | E4 | privatliv | fx Google Analytics — eller slet rækken |
| 20 | `[EJER: marketingudbyder]` | E4 | privatliv | Meta |
| 21 | `[EJER: levetid]` | E4 | privatliv (2 steder) | cookie-levetid pr. række, målt i browseren |
| 22 | `[EJER: antal år]` | E1 | privatliv | bogføringslovens 5 år |
| 23 | `[EJER: antal dage]` | Valg | levering og retur | frist for at melde en beskadiget pakke |
| 24 | `[EJER: antal hverdage, før pakken afgives til fragt]` | Valg | levering og retur | behandlingstid, adskilt fra de 1-3 dages levering |
| 25 | `[EJER: pris pr. zone]` | Valg | levering og retur | fragtpris, som kassen også viser |
| 26 | `[EJER: beløb]` | Valg | levering og retur | fri fragt-grænse — eller slet sætningen |
| 27 | `[EJER: lande]` | Valg | levering og retur | de lande der faktisk kan bestilles til |
| 28 | `[EJER: hvem betaler, og hvad den koster]` | Valg | levering og retur, fortrydelse | fx »kunden, ca. 49 kr.« |
| 29 | `[EJER: hvem står bag butikken, og hvorfor lige kabinen? Skriv det med ejerens egne ord, ikke som en kampagne.]` | Tekst | om os | to-tre sætninger med ejerens egne ord |

## De 7 felter uden for siderne

Disse felter står i produktteksten og i mails, ikke i de juridiske sider. De tæller med i de 36 unikke og 69
forekomster.

| # | Pladsholder | Type | Står i | Hvad der skal ind |
| --- | --- | --- | --- | --- |
| 30 | `[EJER: målt på prøve]` | Måling | `products.kabine-kit-01.specs[1]`, `products.kabine-kit-02-aflevering.specs[1]` | mål og vægt på det fysiske produkt, målt på en prøve |
| 31 | `[EJER: fra leverandørens datablad]` | E2 | `products.kabine-kit-01.specs[2]`, `products.kabine-kit-02-aflevering.specs[2]`, `products.saede-gap-organizer.specs[2]` | materialet som leverandøren skriver det i databladet |
| 32 | `[EJER: længde, bredde og højde målt på prøve]` | Måling | `products.saede-gap-organizer.specs[0]` | mål i cm på en fysisk prøve |
| 33 | `[EJER: min.–maks. cm]` | Måling | `products.saede-gap-organizer.specs[1]` | hvor smalt og bredt mellemrum organizer passer i |
| 34 | `[EJER: længde, bredde og højde]` | Måling | `products.saede-gap-organizer-bump.specs[4]` (Sæde-gap-organizer — tilkøb) | mål i cm på tilkøbsorganizeren |
| 35 | `[EJER: bekræft emballage på prøve]` | Måling | `products.kabine-bundle-01.specs[5]` | bekræft at emballagen er som lovet, når prøven er modtaget |
| 36 | `[EJER: navn]` | E1 | `emails[0].body`–`emails[2].body`, underskrift (3 steder) | navnet der underskriver mails fra butikken |

## Fem fælder ved gennemlæsningen

1. **`[EJER: kunde/butik]` er et valg, ikke et felt.** Slet det ene ord. Vælger I »kunde«, skal returfragten
   stå tydeligt før køb — ellers gælder den ikke, og butikken betaler.
2. **Fri fragt:** skal der ikke være fri fragt, skal **hele sætningen** i `pages[2]` fjernes — ikke bare
   beløbet. Ellers lover siden noget, kassen ikke holder.
3. **To tidsfelter må ikke lægges sammen.** Siden lover allerede »1-3 hverdage efter afsendelse«; felt 24 er
   behandlingstid **før** afsendelse. Skriver man samme tal i begge, lover siden 2-6 dage i alt.
4. **Betalingsfelterne (12 og 13) skal matche kassen.** MobilePay og Apple Pay er ikke aftalt endnu (E1), så
   metodelisten må først skrives, når aftalen er der — ellers lover handelsbetingelserne en betaling, kunden
   ikke kan gennemføre.
5. **Cookie-tabellen (19-21) skal måles, ikke gættes.** Levetiden pr. række skal stemme med de cookies,
   browseren faktisk sætter; ellers er tabellen en påstand, og samtykket dækker ikke.

## Det der stadig ikke kan skrives

- **Fragtpris, fri fragt-grænse og zoner** er ikke besluttet (samme gab som S4.6 på steamgears).
- **Leverandør og GPSR-dokumentation** (E2) afgør felt 10-11 og producentoplysningerne på pakken.
- **Emballageregistreringen** (E3) skal være på plads, før markedsføring starter — felt 9 er nummeret.

Når felterne er indsat: kontrollér at `grep -o '\[EJER: [^]]*\]' deploy/nicher/indhold/kabine.json | wc -l`
giver 0, læs korrektur med en rådgiver, og publicér gennem
[`docs/publiceringskoersel-2026-11-09.md`](../../publiceringskoersel-2026-11-09.md) §7.
