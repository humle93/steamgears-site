# Pinterest pin-pakke til `clockwork` (`https://pin.it/4HXwuLkP0`) — 10/12 2026

Denne pakke gør det tomme board [`clockwork`](https://dk.pinterest.com/cpaleadsis/clockwork/) (`https://pin.it/4HXwuLkP0`) under kontoen **Hot Steampunk** (`cpaleadsis`) klar til trafik for **steamgears.eu**. Alle 10 pins i pakken har allerede færdige `1000x1500` WebP-filer i [`docs/relaunch-artikler/media/pins/`](../relaunch-artikler/media/pins/).

Se også den opdaterede board-struktur i [`pinterest-board-plan.md`](pinterest-board-plan.md).

---

## 1. Kritisk gate: Live-URL vs. kladde (`draft`)

Inden du uploader pins til Pinterest, skal destinationen være **publiceret** på `steamgears.eu` (HTTP `200`). En pin, der peger på en upubliceret kladde, giver `404` for besøgende og skader boardets troværdighed.

| Gruppe | Antal pins | Status på `steamgears.eu` pr. 10/12 2026 | Handling nu |
| --- | ---: | --- | --- |
| **Bølge 1** | **1** | **LIVE NU** (`/babbage-difference-engine-steampunk/`) | **Uploades straks** som boardets første anker-pin |
| **Bølge 2** | **9** | **DRAFT** (`#2399–#2418` afventer affiliate-links og ejerens publicering) | **Vent med upload**, til artiklen er sat til `publish` på sitet |

**Bemærk om eksisterende live-artikel:** `/clockwork-automata-history/` er allerede publiceret live på `steamgears.eu`, men har ikke et færdigt pin-billede i `MANIFEST.json` endnu. Når Bølge 1 er uploadet, kan du eventuelt oprette én ekstra pin dertil eller gemme den til næste billedbatch.

---

## 2. Fem-minutters opsætning på Pinterest

1. **Omdøb boardet:** Skift board-navnet `clockwork` til **`Steampunk Clockwork & Mechanical Kits`**.
2. **Indsæt board-beskrivelse** (løfter boardet væk fra Pinterests nuværende *Creepypasta*-matching i "More like this"):

```text
Working wooden gear kits, mechanical 3D puzzles, ROKR vs. Ugears comparisons, exposed-gear wall clocks, and real Victorian clockwork history for adult builders and steampunk fans. Curated guides and mechanical gift ideas from steamgears.eu.
```

3. **Upload Bølge 1 nu:** Upload `babbage-difference-engine-steampunk-pin.webp` med teksterne fra afsnit 3.
4. **Omskol algoritmen (valgfrit, 2 min):** Gem 5–8 relevante eksisterende pins med rigtige træ-gearkits, mekaniske ure og steampunk-værksteder ind på boardet fra Pinterest-søgningen, så "More like this"-feedet skifter væk fra horror-fanart med det samme.
5. **Upload Bølge 2 drypvis:** Når `#2399–#2418` er publiceret på `steamgears.eu`, upload 1–2 af de 9 resterende pins pr. dag fra afsnit 4.

### Teknisk note om `.webp`-filer

Alle 21 pins ligger som `1000x1500` WebP (`74–121 KB`) i `docs/relaunch-artikler/media/pins/`. Pinterest på desktop/web accepterer WebP direkte. Hvis en mobilapp eller scheduler afviser `.webp`, kan du konvertere til midlertidige PNG-kopier uden for git med:

```bash
mkdir -p /tmp/pinterest-png
python3 -c 'from pathlib import Path; from PIL import Image; [Image.open(p).convert("RGB").save(f"/tmp/pinterest-png/{p.stem}.png") for p in Path("docs/relaunch-artikler/media/pins").glob("*.webp")]'
```

---

## 3. Bølge 1 — Klar til upload NU (1 pin på live URL)

### Pin 1: Charles Babbage's Difference Engine & Steampunk (`LIVE NU`)

- **Fil:** `docs/relaunch-artikler/media/pins/babbage-difference-engine-steampunk-pin.webp` (`116 742 B`, `1000x1500` WebP)
- **Pin Title:** `Charles Babbage's Difference Engine: The Real Clockwork Machine Behind Steampunk`
- **Pin Description:**

```text
Before brass gears became fiction, Charles Babbage designed an 1820s hand-cranked mechanical computer built from columns of precision metal wheels. See how Victorian engineering shaped modern steampunk clockwork, model kits, and retro-futuristic design on steamgears.eu. #steampunk #clockwork #victorianengineering #mechanicalhistory #differenceengine
```

- **Alt Text:** `Victorian brass mechanical Difference Engine with vertical columns of gear wheels and hand crank beside text card reading Charles Babbage's Difference Engine & Steampunk on steamgears.eu`
- **Destination URL:**
  `https://steamgears.eu/babbage-difference-engine-steampunk/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere (2–4 uger efter):** `Steampunk Subgenres & History`

---

## 4. Bølge 2 — Klar så snart `#2399–#2418` publiceres (9 pins)

Upload ikke nedenstående links, før den tilsvarende kladde er publiceret på `steamgears.eu`.

### Pin 2: Best Mechanical Model Kits for Adults (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/best-mechanical-model-kits-for-adults-pin.webp` (`109 766 B`)
- **Pin Title:** `Best Mechanical Model Kits for Adults: Real Clockwork & Glue-Free Gear Builds`
- **Pin Description:**

```text
Looking for a hands-on weekend build with real moving gears? Compare seven glue-free mechanical model kits from Ugears and ROKR by piece count, skill level, escapement action, and build time so you pick a kit that fits your workbench. #mechanicalmodelkits #woodengears #clockwork #adultcrafts #steampunk
```

- **Alt Text:** `Laser-cut wooden mechanical clockwork model with brass rods and interlocking gears on blueprints next to vernier calipers and warm Edison bulb, titled Best Mechanical Model Kits for Adults`
- **Destination URL:**
  `https://steamgears.eu/best-mechanical-model-kits-for-adults/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk`

### Pin 3: Best Mechanical Wooden Puzzles (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/best-mechanical-wooden-puzzles-pin.webp` (`114 668 B`)
- **Pin Title:** `Best Mechanical Wooden Puzzles for Adults: Gear Mesh, Wood Grades & Prep Tips`
- **Pin Description:**

```text
Choose a mechanical wooden puzzle that turns smoothly without breaking pegs. Compare drive mechanisms, birch ply tolerances, difficulty ratings, build times, and paraffin wax prep tips for crisp analog motion on your desk. #woodenpuzzles #3dwoodenpuzzle #mechanicalpuzzles #clockwork #makerhobby
```

- **Alt Text:** `Intricate wooden puzzle cube covered in interlocking gears with a brass winding key and magnifying glass on a dark workbench, titled Best Mechanical Wooden Puzzles`
- **Destination URL:**
  `https://steamgears.eu/best-mechanical-wooden-puzzles/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk`

### Pin 4: ROKR vs. Ugears: Real Kit Comparison (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/rokr-vs-ugears-pin.webp` (`107 084 B`)
- **Pin Title:** `ROKR vs. Ugears: Side-by-Side Comparison of Mechanical Wooden Kits`
- **Pin Description:**

```text
Not sure whether to buy ROKR or Ugears first? Compare materials, rubber-band vs. spring drives, peg tolerances, glue-free assembly, build times, and kit ranges using maker specifications so your first build runs cleanly. #rokrvsugears #rokr #ugears #woodenmodelkit #mechanicalkits
```

- **Alt Text:** `Wooden mechanical locomotive model beside a wooden celestial armillary sphere with exposed gears on a dark workbench, titled ROKR vs. Ugears: Real Kit Comparison`
- **Destination URL:**
  `https://steamgears.eu/rokr-vs-ugears/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk`

### Pin 5: Easiest 3D Wooden Puzzle Kits for Beginners (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/easiest-3d-wooden-puzzle-kits-for-beginners-pin.webp` (`96 900 B`)
- **Pin Title:** `Easiest 3D Wooden Puzzle Kits for Beginners: Clean 1–2 Hour Builds`
- **Pin Description:**

```text
Start mechanical model building without snapped pins or stalled gears. See what makes a 3D wooden puzzle beginner-friendly — glue-free joints, sub-200 parts, and clear build times — plus six approachable starter kits. #3dwoodenpuzzle #beginnercrafts #woodenmodels #clockwork #weekendproject
```

- **Alt Text:** `Flat-lay of laser-cut wooden gear parts, dowel pins, tweezers, sanding stick, and wax block beside a starter planetary gear assembly, titled Easiest 3D Wooden Puzzle Kits for Beginners`
- **Destination URL:**
  `https://steamgears.eu/easiest-3d-wooden-puzzle-kits-for-beginners/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk`

### Pin 6: Mechanical Kits That Actually Move (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/mechanical-kits-that-actually-move-pin.webp` (`110 622 B`)
- **Pin Title:** `Mechanical Kits That Actually Move: Springs, Cams, Escapements & Marble Runs`
- **Pin Description:**

```text
Static shelf models vs. self-running clockwork: explore how winding springs, rubber-band trains, hand cranks, and cam followers power wooden mechanical kits — and what to check before buying a kinetic build. #kineticart #mechanicalkits #clockworkgears #woodenclocks #marblerun
```

- **Alt Text:** `Macro view of warm wooden escapement wheel, coiled metal mainspring, and brass-pinned gears meshing on dark slate, titled Mechanical Kits That Actually Move`
- **Destination URL:**
  `https://steamgears.eu/mechanical-kits-that-actually-move/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk`

### Pin 7: Best Steampunk Wall Clocks (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/best-steampunk-wall-clocks-pin.webp` (`120 536 B`)
- **Pin Title:** `Best Steampunk Wall Clocks: Moving Gears vs. Silent Sweep Movements`
- **Pin Description:**

```text
Pick a steampunk wall clock that fits your wall without annoying room noise. Compare real moving gears against static skeleton dials, silent sweep vs. pendulum movements, sizing by wall width, and safe hanging hardware. #steampunkdecor #wallclock #clockworkdecor #brassclock #industrialdecor
```

- **Alt Text:** `Large dark wood and brushed brass Roman-numeral skeleton wall clock with exposed interlocking gears next to a warm Edison wall sconce, titled Best Steampunk Wall Clocks`
- **Destination URL:**
  `https://steamgears.eu/best-steampunk-wall-clocks/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk Home Decor & Lighting`

### Pin 8: Gifts for Clock & Gear Lovers (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/gifts-for-clock-and-gear-lovers-pin.webp` (`106 406 B`)
- **Pin Title:** `Gifts for Clock and Gear Lovers: Build, Display, Wear & Engineering Reads`
- **Pin Description:**

```text
Thoughtful gifts for anyone drawn to escapements, pocket watches, and exposed gear trains. Explore practical picks across four categories — kits to build, kinetic desk pieces to display, timepieces to wear, and horology reads. #clocklover #steampunkgifts #pocketwatch #gears #giftguide
```

- **Alt Text:** `Open antique brass skeleton pocket watch on a chain beside knurled brass watchmaker screwdrivers, gear cuff, and wooden gear mechanism on dark leather, titled Gifts for Clock & Gear Lovers`
- **Destination URL:**
  `https://steamgears.eu/gifts-for-clock-and-gear-lovers/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk Gift Guides`

### Pin 9: Gifts for Mechanical Puzzle Fans (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/gifts-for-mechanical-puzzle-fans-pin.webp` (`110 666 B`)
- **Pin Title:** `Gifts for Mechanical Puzzle Fans: Puzzle Boxes, Safes & Kinetic Builds`
- **Pin Description:**

```text
Skip generic trinkets and pick a challenge that rewards patience and logic. Compare five mechanical puzzle families — cast-metal disentanglement, secret-opening wooden boxes, sequential-discovery safes, burrs, and gear kits. #mechanicalpuzzles #puzzlebox #steampunkgifts #brainteaser #maker
```

- **Alt Text:** `Complex wooden mechanical marble run and gear-driven puzzle boxes illuminated by a warm brass lantern on a dark workbench, titled Gifts for Mechanical Puzzle Fans`
- **Destination URL:**
  `https://steamgears.eu/gifts-for-mechanical-puzzle-fans/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk Gift Guides`

### Pin 10: Best Gifts for People Who Like Building (`DRAFT`)

- **Fil:** `docs/relaunch-artikler/media/pins/best-gifts-for-people-who-like-building-pin.webp` (`113 068 B`)
- **Pin Title:** `Best Gifts for People Who Like Building: Mechanical Kits & Precision Bench Tools`
- **Pin Description:**

```text
Great gift ideas for hands-on makers: self-contained mechanical wooden kits, precision brass tweezers and calipers, workshop consumables, engineering history books, and bench organizers matched to build time and skill level. #giftsforbuilders #makergifts #woodengears #workbench #mechanicalkits
```

- **Alt Text:** `Wooden treasure chest overflowing with laser-cut wooden gears beside brass tweezers and a wood chisel on green felt under a warm brass lamp, titled Best Gifts for People Who Like Building`
- **Destination URL:**
  `https://steamgears.eu/best-gifts-for-people-who-like-building/?utm_source=pinterest&utm_medium=social&utm_campaign=clockwork_board`
- **Kryds-board senere:** `Steampunk Gift Guides`

---

## 5. De øvrige 11 af de 21 færdige pins (øvrige boards)

Samtlige resterende pin-billeder i [`docs/relaunch-artikler/media/MANIFEST.json`](../relaunch-artikler/media/MANIFEST.json) hører til kladderne `#2399–#2418` (`draft`) og bør først uploades efter publicering af deres artikel på `steamgears.eu`:

| # | Pin-fil (`docs/relaunch-artikler/media/pins/...`) | Søjle | Primært board | `utm_campaign` | Status |
| --- | --- | --- | --- | --- | --- |
| 11 | `best-steampunk-desk-lamps-pin.webp` (`74 262 B`) | Home Decor | `Steampunk Home Decor & Lighting` | `home_decor_board` | `draft` — publicér først |
| 12 | `steampunk-desk-setup-ideas-pin.webp` (`92 294 B`) | Home Decor | `Steampunk Home Decor & Lighting` | `home_decor_board` | `draft` — publicér først |
| 13 | `steampunk-bookshelf-and-shelf-decor-pin.webp` (`102 186 B`) | Home Decor | `Steampunk Home Decor & Lighting` | `home_decor_board` | `draft` — publicér først |
| 14 | `gifts-for-steampunk-lovers-pin.webp` (`113 504 B`) | Gift Guides | `Steampunk Gift Guides` | `gift_guides_board` | `draft` — publicér først |
| 15 | `steampunk-gifts-under-50-pin.webp` (`117 016 B`) | Gift Guides | `Steampunk Gift Guides` | `gift_guides_board` | `draft` — publicér først |
| 16 | `steampunk-halloween-outfit-shop-the-look-pin.webp` (`87 018 B`) | Costumes & Gear | `Steampunk Outfit Ideas & DIY` | `outfit_diy_board` | `draft` — publicér først |
| 17 | `steampunk-festival-outfit-on-a-budget-pin.webp` (`114 554 B`) | Costumes & Gear | `Steampunk Outfit Ideas & DIY` | `outfit_diy_board` | `draft` — publicér først |
| 18 | `steampunk-accessories-checklist-with-links-pin.webp` (`117 730 B`) | Costumes & Gear | `Steampunk Outfit Ideas & DIY` | `outfit_diy_board` | `draft` — publicér først |
| 19 | `what-is-atompunk-pin.webp` (`117 930 B`) | Subgenres & History | `Steampunk Subgenres & History` | `subgenres_board` | `draft` — publicér først |
| 20 | `steampunk-vs-dieselpunk-vs-atompunk-pin.webp` (`107 222 B`) | Subgenres & History | `Steampunk Subgenres & History` | `subgenres_board` | `draft` — publicér først |
| 21 | `steampunk-ideas-to-save-pin.webp` (`115 928 B`) | Inspiration Hub | `Steampunk` (flagship) | `steampunk_flagship` | `draft` — publicér først |
