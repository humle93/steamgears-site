#!/usr/bin/env python3
"""Byg, rendér og verificér billeder, Pinterest-pins, MP4-videoer (.srt) og samlet portefølje-backup.

Understøtter:
  --selftest   Kører offline test-fixtures (WebP-loft, tekstombrydning, SRT, GW-IP-værn,
               PhotonSleep-casing og end-to-end mini-video i midlertidig mappe).
  --build      Genererer WebP-illustrationer, redaktionelle kort, Pinterest-pins, 85 MP4-videoer
               og 85 .srt-undertekstfiler + VIDEO-STORYBOARDS.json/.md.
  --pack       Bygger statisk kopi af brygguiden.dk (--check), samler komplet backup-træ i --out,
               danner BACKUP-MANIFEST.json/.md + SHA256SUMS.txt og pakker 4 .tar.gz-arkiver
               verificeret med `tar -tzf`.
  --verify     Verificerer samtlige WebP-budgetter/mål, nul .mp4 i git-repos, nul GW-IP-lækager,
               korrekt 'PhotonSleep'-casing og ffprobe-validering af alle 85 MP4-videoer.
"""

from __future__ import annotations

import argparse
from concurrent.futures import ThreadPoolExecutor, as_completed
import hashlib
import html
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tarfile
import tempfile
from typing import Any

from PIL import Image, ImageDraw, ImageFilter, ImageFont, ImageOps

STEAMGEARS_ROOT = Path("/home/antigravity/humle93/steamgears-site")
BRYGGUIDEN_ROOT = Path("/home/antigravity/humle93/brygguiden.dk")
WARPSTORM_ROOT = Path("/home/antigravity/humle93/warpstorm-site")
PHOTONSLEEP_ROOT = Path("/home/antigravity/humle93/photonsleep.com")

DEFAULT_ARTIFACTS_DIR = Path(
    "/home/antigravity/.gemini/jetski/brain/v1/default/jetski_remote_agents_3p_devbox/d9b8efc5-3f98-46da-9f97-bcd4e73514ba"
)
DEFAULT_BACKUP_DIR = Path("/home/antigravity/portfolio-content-backup-2026-12-10")

FONT_SANS_BOLD = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
FONT_SANS_REG = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"
FONT_SERIF_BOLD = "/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf"
FONT_SERIF_REG = "/usr/share/fonts/truetype/dejavu/DejaVuSerif.ttf"

MAX_BYTES_STANDARD = 120 * 1024
MAX_BYTES_WARPSTORM = 97 * 1024  # 99328 bytes, matcher warpstorm-site/tools/verify.py

GW_FORBIDDEN_PATTERNS = [
    r"\bgames\s+workshop\b",
    r"\bwarhammer\b",
    r"\b40k\b",
    r"40,000",
    r"\bcitadel\b",
    r"\bnuln\s+oil\b",
    r"\bagrax\s+earthshade\b",
    r"\bleadbelcher\b",
    r"\bimperium\b",
    r"\bimperial\b",
    r"\bastronomican\b",
    r"\bpsykers?\b",
    r"\bgellar\b",
    r"\bastartes\b",
    r"\bspace\s+marines?\b",
    r"\bnecrons?\b",
    r"\btyranids?\b",
    r"\borks?\b",
    r"\beldar\b",
    r"\bchaos\b",
    r"\bemperor\b",
    r"\bterra\b",
    r"\bcadia\b",
    r"\bhorus\b",
    r"\bbolter\b",
    r"\bempyrean\b",
    r"\bnavigators?\b",
]
GW_FORBIDDEN_RE = [re.compile(pat, re.IGNORECASE) for pat in GW_FORBIDDEN_PATTERNS]

BRYGGUIDEN_NEW_IMAGE_MAP: dict[str, tuple[str, str, str]] = {
    "hvor-meget-kaffe-pr-kop": (
        "bg_kaffe_kop_",
        "Kaffebønner i doseringskop på præcisionsvægt ved siden af måleske og friskbrygget sort kaffe på egetræsbord",
        "Præcis dosering efter vægt giver ensartet styrke uanset bryggemetode. Illustration (AI)",
    ),
    "aeropress": (
        "bg_aeropress_",
        "Håndpresse der trykker friskbrygget kaffe direkte ned i en stentøjskop på granitbord",
        "Håndpressen kombinerer kort trækketid med rent papirfilter og fyldig smag. Illustration (AI)",
    ),
    "afkalkning-espressomaskine": (
        "bg_afkalkning_espresso_",
        "Espressomaskine i børstet stål med vandkande, portafilter og citronsyrekrystaller på køkkenbord",
        "Jævnlig afkalkning med mild syre beskytter kedel, varmeelement og trykstabilitet. Illustration (AI)",
    ),
    "americano-vs-filterkaffe": (
        "bg_americano_filter_",
        "Espresso fortyndet med varmt vand i keramikkop ved siden af glaskande med lys filterkaffe",
        "Americano bygger på espressoens koncentrat, mens filterkaffe ekstraheres langsomt gennem papir. Illustration (AI)",
    ),
    "arabica-vs-robusta": (
        "bg_arabica_robusta_",
        "Sammenligning af aflange lyse ristede arabica-bønner og mindre runde mørkere robusta-bønner på lys sten",
        "Arabica bidrager med frugtsyre og aroma, mens robusta giver højere koffeinindhold og kraftig crema. Illustration (AI)",
    ),
    "bryggetid-og-ekstraktion": (
        "bg_bryggetid_",
        "Klar glastragt på vægt under langsom blooming med mat sort svanehalskedel i morgenlys",
        "Kontrolleret vandgennemløb og præcis bryggetid styrer balancen mellem syre og sødme. Illustration (AI)",
    ),
    "cold-brew": (
        "bg_cold_brew_",
        "Glaskaraffel hælder ravfarvet koldbrygget kaffe over stor isterning i dugget glas",
        "Koldtrukket kaffe ekstraheres over 12–18 timer for rund sødme uden skarp syre. Illustration (AI)",
    ),
    "cupping-derhjemme": (
        "bg_cupping_derhjemme_",
        "Tre ens smagsskåle med kaffe, skeer og prøveglas med hele bønner på lyst egetræsbord",
        "Side-om-side smagning hjemme afslører hurtigt forskelle på oprindelse og ristning. Illustration (AI)",
    ),
    "espresso-forhold-og-dosis": (
        "bg_espresso_forhold_",
        "Bundløst portafilter med friskmalet kaffe på digital espresso-vægt ved siden af nybrygget kop",
        "Et fast bryggeforhold på 1:2 mellem tør dosis og drik i koppen er udgangspunktet for espresso. Illustration (AI)",
    ),
    "espresso-smager-surt": (
        "bg_espresso_surt_",
        "Sammenligning af tynd lys espresso og fyldig espresso med tigerstribet crema på asketræsbakke",
        "En bleg og syrlig espresso skyldes ofte for grov formaling eller for kort bryggetid. Illustration (AI)",
    ),
    "espressokvaern": (
        "bg_espressokvaern_",
        "Single-dose kaffekværn i børstet stål med valnøddelåg, doseringskop og friskmalet espressopulver",
        "Trinløs og ensartet kværning er vigtigere for espressoen end selve espressomaskinen. Illustration (AI)",
    ),
    "espressomaskine": (
        "bg_espressomaskine_",
        "Klassisk espressomaskine i børstet stål med valnøddegreb under ekstraktion ned i ribbet keramikkop",
        "Stabil bryggetemperatur omkring 93 °C og 9 bars tryk danner rammen om god hjemme-espresso. Illustration (AI)",
    ),
    "filterkaffemaskine": (
        "bg_filterkaffemaskine_",
        "Minimalistisk filterkaffemaskine i aluminium og mat sort der brygger ned i glaskande på egetræsbord",
        "En god filterkaffemaskine holder 92–96 °C vandtemperatur hele vejen gennem brygget. Illustration (AI)",
    ),
    "gave-til-kaffeelsker": (
        "bg_gave_kaffeelsker_",
        "Udvalg af kaffegrej i form af kobberkedel, keramisk dripper, ublegede filtre og stentøjskrus",
        "En præcis vægt, håndkværn eller hældekedel er gaver der holder gennem mange års brygning. Illustration (AI)",
    ),
    "kaffekvaern-til-filterkaffe": (
        "bg_kaffekvaern_filter_",
        "Mat sort elektrisk kaffekværn med flade knive ved siden af keramisk pour-over tragt og bønner",
        "Ensartede mellemstore kaffepartikler reducerer bundfald og giver renere smag i filterkaffe. Illustration (AI)",
    ),
    "kaffemaskine-med-kvaern": (
        "bg_kaffemaskine_kvaern_",
        "Kaffemaskine i stål og valnød med indbygget kværn der brygger direkte i termokande",
        "Integreret kværn giver friskmalet kaffe til hver brygning med ét tryk på knappen. Illustration (AI)",
    ),
    "kaffevaegt": (
        "bg_kaffevaegt_",
        "Slank digital kaffevægt med glaskande og keramisk dripper under varm damp på egetræsbord",
        "En kaffevægt med tiendedel grams opløsning gør alle opskrifter gentagelige. Illustration (AI)",
    ),
    "kapselkaffe-vs-hele-boenner": (
        "bg_kapselkaffe_boenner_",
        "To neutrale metalkapsler ved siden af skål med hele ristede bønner og friskbrygget espresso på stenplade",
        "Hele bønner giver markant lavere kilopris og friskere aroma end færdige engangskapsler. Illustration (AI)",
    ),
    "latte-art": (
        "bg_latte_art_",
        "Mælkekande i stål der hælder symmetrisk rosetta af mikroskum ned i stor keramisk cappuccinokop",
        "Silkeblødt mikroskum og rolig hældehøjde skaber skarpe kontraster i cremalaget. Illustration (AI)",
    ),
    "lys-eller-moerk-ristning": (
        "bg_lys_moerk_ristning_",
        "Tre stentøjsskåle side om side med lys, mellem og mørk ristning af kaffebønner på lyst hør",
        "Lys ristning fremhæver frugtig syre, mens mørkere ristning giver dyb chokolade og mindre syre. Illustration (AI)",
    ),
    "maelkeskummer": (
        "bg_maelkeskummer_",
        "Elektrisk mælkeskummer i stål ved siden af lille kande der hælder fløjlsblødt mælkeskum i glas",
        "Skånsom opvarmning til cirka 60–65 °C bevarer mælkens naturlige sødme og mikrostruktur. Illustration (AI)",
    ),
    "manuel-eller-fuldautomatisk-espressomaskine": (
        "bg_manuel_automatisk_",
        "Manuel espressomaskine i stål ved siden af mat sort fuldautomatisk kaffebrygger og to kopper",
        "Valget står mellem fuld kontrol over formaling og tampning eller maksimal bekvemmelighed. Illustration (AI)",
    ),
    "manuel-kaffekvaern": (
        "bg_manuel_kvaern_",
        "Skilt aluminiumshåndkværn med valnøddedetaljer, håndsving, friske kaffebønner og malede partikler",
        "En mekanisk håndkværn med stålknive slår billige elektriske blade på ensartet partikelstørrelse. Illustration (AI)",
    ),
    "mokkakande": (
        "bg_mokkakande_",
        "Klassisk ottekantet mokkakande i mat aluminium med lille espressokop og malede bønner på sten",
        "Forvarmet vand i underdelen forhindrer brændt bismag ved brygning på mokkakande. Illustration (AI)",
    ),
    "pour-over": (
        "bg_pour_over_",
        "Svanehalskedel i stål hælder cirkulært varmt vand over blomstrende kaffe i hvid keramisk tragt",
        "Rolige cirkulære ophældninger i 3–4 etaper skaber høj klarhed og sødme i filterkoppen. Illustration (AI)",
    ),
    "rens-kaffekvaern": (
        "bg_rens_kvaern_",
        "Aftagne koniske og flade kværnblade i rustfrit stål rengøres med træbørste og luftpuster på hørklæde",
        "Regelmæssig tør børstning fjerner harske kaffeolier uden at beskadige stålknivene. Illustration (AI)",
    ),
    "sage-barista-express-vs-delonghi-dedica": (
        "bg_kompakt_espresso_",
        "To rustfri hjemme-espressomaskiner side om side: alt-i-en maskine med kværn mod smal kompakt brygger",
        "Kombineret maskine sparer plads i én enhed, mens separat kværn giver større opgraderingsfrihed. Illustration (AI)",
    ),
    "stempelkande": (
        "bg_stempelkande_",
        "Dobbeltvægget stempelkande i glas med friskbrygget kaffe, to stentøjskrus og grovmalet kaffe",
        "Grov formaling og rolig skumafskumning mindsker bundfald og giver fyldig stempelkaffe. Illustration (AI)",
    ),
}

STEAMGEARS_IMAGE_MAP: dict[str, tuple[str, str, str, list[str]]] = {
    "best-mechanical-model-kits-for-adults": (
        "sg_model_kits_",
        "Mechanical Kits",
        "Best Mechanical Model Kits for Adults",
        ["Precision laser-cut gears with no glue", "Real clockwork tension and escapement", "6–14 hours rewarding tabletop build"],
    ),
    "best-mechanical-wooden-puzzles": (
        "sg_wood_puzzles_",
        "Mechanical Kits",
        "Best Mechanical Wooden Puzzles",
        ["Smooth birch ply tolerances & gear mesh", "Paraffin wax lubrication for smooth drive", "Displays like an analog sculpture"],
    ),
    "rokr-vs-ugears": (
        "sg_rokr_ugears_",
        "Mechanical Kits",
        "ROKR vs. Ugears: Real Kit Comparison",
        ["ROKR: tighter peg fit & lower budget entry", "Ugears: intricate visible rubber-band trains", "Pick by mechanical complexity and finish"],
    ),
    "easiest-3d-wooden-puzzle-kits-for-beginners": (
        "sg_beginner_puzzles_",
        "Mechanical Kits",
        "Easiest 3D Wooden Puzzle Kits for Beginners",
        ["Sub-200 parts finish cleanly in 1–2 hours", "Minimal delicate pins to snap during assembly", "Ideal weekend entry before complex clocks"],
    ),
    "mechanical-kits-that-actually-move": (
        "sg_moving_kits_",
        "Mechanical Kits",
        "Mechanical Kits That Actually Move",
        ["True winding springs, cams & planetary gears", "Working pendulum clocks, safes & marble runs", "Zero batteries — pure kinetic energy"],
    ),
    "best-gifts-for-people-who-like-building": (
        "sg_builder_gifts_",
        "Gift Guides",
        "Best Gifts for People Who Like Building",
        ["Choose by build time: 2 h, weekend, or epic", "Include brass calipers or hobby wax kit", "Hands-on analog builds beats generic clutter"],
    ),
    "best-steampunk-desk-lamps": (
        "sg_desk_lamps_",
        "Home Decor",
        "Best Steampunk Desk Lamps",
        ["Warm Edison filaments (2200K–2700K) glare-free", "Weathered brass & cast iron pipe weight", "Inline rotary dimmer switches for workspace"],
    ),
    "steampunk-desk-setup-ideas": (
        "sg_desk_setup_",
        "Home Decor",
        "Steampunk Desk Setup Ideas",
        ["Warm walnut desk + dark brass task lighting", "Conceal cables inside aged leather channels", "Anchor space with analog gauges & desk mat"],
    ),
    "best-steampunk-wall-clocks": (
        "sg_wall_clocks_",
        "Home Decor",
        "Best Steampunk Wall Clocks",
        ["Quiet sweep movements vs ticking pendulums", "Exposed brushed brass skeletons & Roman dials", "High-contrast hands legible across the room"],
    ),
    "steampunk-bookshelf-and-shelf-decor": (
        "sg_bookshelf_",
        "Home Decor",
        "Steampunk Bookshelf & Shelf Decor",
        ["Pair clothbound volumes with brass bookends", "Add astrolabes, antique globes & Edison glow", "Follow odd-number visual clustering per shelf"],
    ),
    "gifts-for-steampunk-lovers": (
        "sg_lovers_gifts_",
        "Gift Guides",
        "Gifts for Steampunk Lovers",
        ["Pocket watches, leather journals & kinetic kits", "Pick tactile metal, leather or oak finishes", "Avoid novelty plastic; choose heirloom texture"],
    ),
    "steampunk-gifts-under-50": (
        "sg_gifts_50_",
        "Gift Guides",
        "Best Steampunk Gifts Under $50",
        ["Compact wooden gearboxes & brass compasses", "Embossed leather notebooks & wax-seal sets", "Rich aesthetic impact on a modest budget"],
    ),
    "gifts-for-clock-and-gear-lovers": (
        "sg_clock_gifts_",
        "Gift Guides",
        "Gifts for Clock & Gear Lovers",
        ["Functional mechanical escapement desk models", "Skeleton pocket watches & magnifying loupes", "Kinetic perpetual-motion brass ornaments"],
    ),
    "gifts-for-mechanical-puzzle-fans": (
        "sg_puzzle_gifts_",
        "Gift Guides",
        "Gifts for Mechanical Puzzle Fans",
        ["Sequential puzzle boxes & metal disentanglement", "Precision-machined brass combination safes", "Replayable engineering challenges on any desk"],
    ),
    "steampunk-halloween-outfit-shop-the-look": (
        "sg_halloween_look_",
        "Costumes & Gear",
        "The 5-Piece Steampunk Halloween Blueprint",
        ["Start with dark tailored vest & rolled shirt", "Add brass-rimmed goggles, belt & pocket watch", "Weather edges lightly so brass looks lived-in"],
    ),
    "steampunk-festival-outfit-on-a-budget": (
        "sg_festival_budget_",
        "Costumes & Gear",
        "Steampunk Festival Outfit on a Budget",
        ["Own & thrift core wool jacket or vest first", "Craft leather satchel strap & belt pouches", "Invest only in comfort boots and sturdy eyewear"],
    ),
    "steampunk-accessories-checklist-with-links": (
        "sg_acc_checklist_",
        "Costumes & Gear",
        "Steampunk Accessories Master Checklist",
        ["Tier 1 essentials: goggles, timepiece & belt", "Tier 2 character: gauntlets, satchel & hat", "Avoid plastic spray paint; use dark bronze patina"],
    ),
    "what-is-atompunk": (
        "sg_atompunk_",
        "Subgenres & History",
        "What Is Atompunk?",
        ["1945–1965 retro-futuristic Space Age optimism", "Chrome fins, starburst motifs & Googie curves", "Contrasts Victorian brass with atomic glow"],
    ),
    "steampunk-vs-dieselpunk-vs-atompunk": (
        "sg_subgenres_cmp_",
        "Subgenres & History",
        "Steampunk vs. Dieselpunk vs. Atompunk",
        ["Steampunk: Victorian brass, steam & clockwork", "Dieselpunk: 1920s–40s Art Deco steel & oil", "Atompunk: mid-century chrome & atomic futurism"],
    ),
    "steampunk-ideas-to-save": (
        "sg_ideas_save_",
        "Inspiration Hub",
        "24 Steampunk Ideas to Save",
        ["Outfit silhouettes, workshop corners & lighting", "Mechanical gift shelves & clockmaker nooks", "Save ideas by brass patina & wood warmth"],
    ),
    "babbage-difference-engine-steampunk": (
        "sg_babbage_",
        "Subgenres & History",
        "Charles Babbage's Difference Engine & Steampunk",
        ["1820s Victorian mechanical brass computing vision", "Hand-cranked gear columns inspired the entire genre", "Foundation for modern clockwork maker aesthetics"],
    ),
}

WARPSTORM_DIGITAL_IMAGE_MAP: dict[str, str] = {
    "how-to-base-miniatures": "ws_basing_",
    "how-to-strip-paint-from-miniatures": "ws_stripping_1796923557771",
    "industrial-zealots-guide": "ws_zealots_",
    "void-nomads-guide": "ws_nomads_",
    "corrupt-cults-guide": "ws_cults_",
}

WARPSTORM_14_ARTICLES: list[tuple[str, str, str, list[str]]] = [
    ("3d-printed-terrain", "Workbench", "3D Printed Terrain for Tabletop Games", ["Tune FDM vs resin orientation cleanly", "Filler-prime layer lines before drybrushing", "Batch-paint modular ruins in dark stone tones"]),
    ("airbrush-for-beginners", "Workbench", "Airbrush for Miniatures: Beginner Setup", ["Start at 18–22 PSI with milk-thin acrylics", "Flush cup cleanly between every color shift", "Master trigger control on priming & zenithal"]),
    ("best-hobby-tools", "Workbench", "Best Hobby Tools for Miniature Painting", ["Flush single-blade nippers avoid gate stress", "Sharp #11 hobby knives & balanced mold scrapers", "Firm #2 sable brush outperforms bulky sets"]),
    ("easy-weathering-techniques", "Workbench", "Easy Weathering Techniques for Miniatures", ["Sponging dark charcoal chips along raised edges", "Pin-wash dark oil grime around rivets & bolts", "Matte varnish unifies glossy decals & pigments"]),
    ("glowing-plasma-effects", "Workbench", "How to Paint Glowing Plasma Effects", ["Lay pure white foundation inside deepest coils", "Glaze luminous cyan outward onto rim edges", "Keep hottest core brighter than surrounding bloom"]),
    ("kitbashing-guide", "Workbench", "Kitbashing Guide: Build Unique Sci-Fi Figures", ["Dry-fit torso & limb poses with poster putty", "Pin load-bearing joints with 1mm brass rod", "Blend seams cleanly using two-part epoxy putty"]),
    ("object-source-lighting", "Workbench", "Object Source Lighting (OSL): Simple Guide", ["Lock strict directional cone from one emitter", "Only glaze faces pointing back toward the flame", "Leave deep rear shadows untouched for contrast"]),
    ("rust-and-battle-damage", "Workbench", "How to Paint Rust, Chipping & Battle Damage", ["Stipple deep burnt umber into damp armor crevices", "Tap warm copper-orange specks near water traps", "Outline sharp chip bottom rims with bright steel"]),
    ("wet-palette-diy", "Workbench", "DIY Wet Palette & Mold Prevention", ["Layer airtight tray, wet sponge & parchment paper", "Slide a pure copper coin underneath to stop mold", "Leave zero standing puddles so paints stay crisp"]),
    ("chaotic-factions", "Original Lore", "The Fractured Factions of the Warpstorm", ["Three rival powers clash across broken void belts", "Industrial Zealots harvest storm-forged alloys", "Void Nomads & Corrupt Cults race the horizon"]),
    ("lost-expedition-stories", "Original Lore", "7 Lost Expeditions Into the Warpstorm", ["Ghost convoys emerging decades after departure", "Signal buoys repeating two-century distress loops", "Uncharted sector corridors inside deep rift tides"]),
    ("the-beacons", "Original Lore", "The Anchor Beacons: Lighthouses Across the Rift", ["Orbital plasma spires anchor dark transit lanes", "Kept burning by soot-stained foundry crews", "Raider fleets hunt dimming outer beacon towers"]),
    ("warp-travel-explained", "Original Lore", "Rift Travel Explained: Routes, Storms & Drift", ["Ships surf shifting corridors beneath normal space", "Lock onto triad beacon triangulation before jumping", "Storm surges bend transit time unpredictably"]),
    ("what-is-the-warpstorm", "Original Lore", "What Is the Warpstorm? Dark Sci-Fi Universe", ["A violet cosmic fissure fracturing outer space", "An independent dark sci-fi hobby & lore world", "Built for original sci-fi painters & kitbashers"]),
]

PHOTONSLEEP_16_LIVE = {
    26: ("red-light-therapy-sleep-guide", "Red Light & NIR Therapy", "Complete Guide to Red Light Therapy for Deep Sleep", ["630–850 nm wavelengths avoid bright blue suppression", "Use low evening intensity 60–90 min before lights out", "Evidence still limited: pair with dark sleep hygiene"]),
    28: ("660nm-vs-850nm", "Red Light & NIR Therapy", "660nm vs. 850nm Red Light for Sleep", ["660nm visible red stays warm and surface-level", "850nm near-infrared reaches deeper soft tissue", "Both spare melanopsin far better than white LEDs"]),
    29: ("evening-red-light-protocol", "Red Light & NIR Therapy", "Evening Red Light Therapy Protocol: Timing & Dose", ["Finish sessions 45–90 minutes before bed", "Keep distance realistic and avoid eye glare", "Consistency over weeks matters more than max wattage"]),
    30: ("red-light-therapy-melatonin", "Red Light & NIR Therapy", "Does Red Light Therapy Increase Melatonin?", ["Red spectra avoid triggering melanopsin suppression", "Avoid bright lamps right at pillow distance", "Research trials remain small — darkness stays king"]),
    31: ("circadian-lighting-guide", "Circadian Lighting", "Circadian Lighting Guide: Sync Home Light to Biology", ["Bright high-melanopic light outdoors before 10 AM", "Step down room lux dramatically after sunset", "Keep bedroom near total darkness during sleep"]),
    33: ("amber-vs-red-lenses", "Circadian Lighting", "Amber vs. Red Lenses for Sleep: Which to Choose?", ["Amber blocks blue 450nm while keeping rooms readable", "Deep red strips out green up to 550nm too", "Check lab transmission curves before trusting tint"]),
    34: ("best-red-amber-night-bulbs", "Circadian Lighting", "Best Flicker-Free Red & Amber Night Bulbs", ["Demand low flicker modulation for sensitive eyes", "True warm 1800K–2200K or narrow red spectrum", "Place low beside floor paths instead of overhead"]),
    35: ("sunrise-alarm-protocol", "Circadian Lighting", "Sunrise Alarm Clock Protocol: Wake Gently", ["Set 25–30 minute progressive dawn ramp", "Angle lamp toward eyelid plane cleanly", "Open curtains immediately after waking to anchor clock"]),
    36: ("sleep-technology-guide", "Sleep Tech & Recovery", "Sleep Technology Buyer's Guide: What Works", ["Thermal control shows strongest objective sleep gains", "Circadian light aids rhythm stability measurably", "Skip noisy gimmicks with zero PSG validation"]),
    38: ("oura-vs-whoop-vs-ultrahuman", "Sleep Tech & Recovery", "Oura vs. Whoop vs. Ultrahuman for Sleep Tracking", ["Compare ring vs strap comfort during REM sleep", "Inspect peer-reviewed PSG epoch validation papers", "Track weekly resting HR & HRV trends, not single nights"]),
    40: ("sleep-tracker-accuracy", "Sleep Tech & Recovery", "How Accurate Are Sleep Trackers? Ring vs. Wrist", ["Consumer trackers measure wake/sleep time well", "Deep vs REM stage labeling remains only moderate", "Use long-term baselines instead of chasing scores"]),
    41: ("evening-wind-down-protocol", "Sleep Protocols & Science", "The 90-Minute Evening Wind-Down Protocol", ["T-90: dim lights & step off stimulating screens", "T-60: warm shower helps core temp drop afterward", "T-30: quiet low-arousal reading or breathing"]),
    42: ("morning-sunlight-protocol", "Sleep Protocols & Science", "Morning Sunlight Protocol: Lux, Timing & Cloudy Days", ["Step outside within 30 min of waking — skip glass", "10 min sunny or 20–30 min overcast sets clock", "Anchor wake time consistently across weekends"]),
    43: ("shift-work-light-protocol", "Sleep Protocols & Science", "Circadian Shift Work Protocol: Light Timing Plan", ["Bright strategic light during first half of night shift", "Wear dark wrap-around lenses on morning commute", "Seal daytime bedroom blackout & white/pink noise"]),
    44: ("jet-lag-light-schedule", "Sleep Protocols & Science", "How to Beat Jet Lag Using Light Schedules", ["Phase response curve governs advance vs delay shifts", "Eastward flights need targeted morning light exposure", "Westward travel benefits from bright late afternoon"]),
    45: ("bedroom-sleep-checklist", "Sleep Protocols & Science", "Optimal Bedroom Temperature, Humidity & Darkness", ["Keep room 16–19 °C (60–67 °F) for deep slow-wave", "Target 40–60% relative humidity cleanly", "Block streetlamp & standby LEDs completely"]),
}

PHOTONSLEEP_DRAFTS_EXTRA = {
    27: ("red-light-therapy", "Best Red Light Therapy Panels for Sleep"),
    32: ("circadian-lighting", "Best Blue Light Blocking Glasses for Nighttime Sleep"),
    37: ("sleep-tech", "Best Cooling Mattress Pads & Bed Coolers"),
    39: ("sleep-tech", "Best White & Pink Noise Machines for Sleep"),
    46: ("red-light-therapy", "Red Light Therapy Before Bed or in the Morning?"),
    47: ("red-light-therapy", "Can Red Light Therapy Help Insomnia? What Studies Show"),
    48: ("red-light-therapy", "How Often and How Long to Use Red Light Therapy"),
    49: ("red-light-therapy", "Is Red Light Therapy Safe for Your Eyes?"),
    50: ("red-light-therapy", "Best Red Light Devices for Sleep (Bedside & Lamps)"),
    51: ("red-light-therapy", "Red Light Exposure at Night: Does It Disrupt Sleep?"),
    52: ("circadian-lighting", "Blue Light at Night: Effects on Sleep and Melatonin"),
    53: ("circadian-lighting", "Light at Night and Heart Health: What Research Says"),
    54: ("circadian-lighting", "Melanopsin Explained: How Your Eyes Set Body Clock"),
    55: ("circadian-lighting", "Do Night-Time Glasses Really Work?"),
    56: ("circadian-lighting", "Blackout Curtains vs. Sleep Mask: Which Is Better?"),
    57: ("sleep-tech", "Eight Sleep vs. Chilipad: Bed Cooling Compared"),
    58: ("sleep-tech", "Water vs. Air Bed Cooling Systems Explained"),
    59: ("sleep-tech", "HRV During Sleep: What Is a Normal Range?"),
    60: ("sleep-tech", "Can a Sleep Tracker Detect Sleep Apnea?"),
    61: ("sleep-protocols", "How to Increase Deep Sleep Naturally"),
    62: ("sleep-protocols", "How to Reset Your Circadian Rhythm in a Week"),
    63: ("sleep-protocols", "How Long Before Bed Should You Stop Caffeine?"),
    64: ("sleep-protocols", "Screen Time Before Bed: Effect on Sleep Quality"),
    65: ("sleep-protocols", "Best Bedroom Temperature for Sleep in Summer"),
    66: ("sleep-tech", "Weighted Blankets for Adults: Evidence & Guide"),
    67: ("circadian-lighting", "Best Light Therapy Boxes for Winter"),
    68: ("circadian-lighting", "Best Smart Bulbs for Sleep and Circadian Lighting"),
    69: ("sleep-tech", "Best Sleep Masks for Side Sleepers"),
    70: ("sleep-tech", "Best Comfortable Earplugs for Sleeping"),
}

BRYGGUIDEN_20_VIDEO_SLUGS = [
    "hvor-meget-kaffe-pr-kop",
    "kaffens-formaling",
    "hvorfor-smager-kaffe-sur-eller-bitter",
    "afkalkning-af-kaffemaskine",
    "pour-over",
    "aeropress",
    "stempelkande",
    "chemex-brygning",
    "cold-brew",
    "mokkakande",
    "espressomaskine",
    "espressokvaern",
    "filterkaffemaskine",
    "kaffevaegt",
    "vandkvalitet-til-kaffe",
    "lys-eller-moerk-ristning",
    "arabica-vs-robusta",
    "latte-art",
    "flat-white-latte-cappuccino",
    "kaffe-i-fryseren",
]


def _font(path: str, size: int) -> ImageFont.FreeTypeFont:
    return ImageFont.truetype(path, size=size)


def wrap_text(draw: ImageDraw.ImageDraw, text: str, font: ImageFont.FreeTypeFont, max_width: int, max_lines: int = 3) -> list[str]:
    words = text.split()
    lines: list[str] = []
    cur = ""
    for word in words:
        candidate = word if not cur else f"{cur} {word}"
        w = draw.textbbox((0, 0), candidate, font=font)[2]
        if w <= max_width:
            cur = candidate
        else:
            if cur:
                lines.append(cur)
                if len(lines) >= max_lines:
                    cur = ""
                    break
            cur = word
    if cur and len(lines) < max_lines:
        lines.append(cur)
    if len(lines) == max_lines and len(" ".join(lines).split()) < len(words):
        last = lines[-1]
        while last and draw.textbbox((0, 0), last + "...", font=font)[2] > max_width:
            if " " in last:
                last = last.rsplit(" ", 1)[0]
            else:
                last = last[:-1]
        lines[-1] = (last + "...").strip()
    return lines


def save_webp_under_budget(img: Image.Image, dest: Path, max_bytes: int, target_size: tuple[int, int] | None = None) -> tuple[int, int]:
    dest.parent.mkdir(parents=True, exist_ok=True)
    work = img.convert("RGB")
    if target_size and work.size != target_size:
        work = ImageOps.fit(work, target_size, method=Image.Resampling.LANCZOS)
    best_q = 50
    for q in (84, 80, 76, 72, 68, 62, 56, 50, 44, 38, 32, 26):
        work.save(dest, "WEBP", quality=q, method=6)
        size = dest.stat().st_size
        best_q = q
        if size <= max_bytes:
            return size, best_q
    raise RuntimeError(f"Kunne ikke presse {dest} under {max_bytes} B (sidst {dest.stat().st_size} B)")


def sha256_file(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        while chunk := f.read(65536):
            h.update(chunk)
    return h.hexdigest()


def check_gw_clean(text: str, label: str) -> None:
    for rx in GW_FORBIDDEN_RE:
        if rx.search(text):
            raise RuntimeError(f"GW-IP brud i {label}: matched {rx.pattern!r}")


def check_photonsleep_casing(text: str, label: str) -> None:
    bad = "Photon" + "sleep"
    if bad in text:
        raise RuntimeError(f"Forkert casing '{bad}' i {label}")


def render_pin_card(
    hero_path: Path,
    dest_path: Path,
    kicker: str,
    title: str,
    subtitle: str,
    domain: str,
    palette: dict[str, Any],
    max_bytes: int,
) -> int:
    W, H = 1000, 1500
    canvas = Image.new("RGB", (W, H), palette["bg"])
    draw = ImageDraw.Draw(canvas)

    with Image.open(hero_path) as raw:
        hero = ImageOps.fit(raw.convert("RGB"), (W, 820), method=Image.Resampling.LANCZOS)
    canvas.paste(hero, (0, 0))

    # Gradient fade into bottom card background
    fade_h = 200
    bg_r, bg_g, bg_b = palette["bg"]
    for y in range(fade_h):
        alpha = int(255 * ((y / fade_h) ** 1.6))
        overlay_row = Image.new("RGBA", (W, 1), (bg_r, bg_g, bg_b, alpha))
        canvas.paste(Image.alpha_composite(canvas.crop((0, 820 - fade_h + y, W, 820 - fade_h + y + 1)).convert("RGBA"), overlay_row).convert("RGB"), (0, 820 - fade_h + y))

    # Accent hairline & card border
    draw.rectangle([48, 822, W - 48, 826], fill=palette["accent"])
    draw.rounded_rectangle([40, 845, W - 40, H - 40], radius=24, outline=palette["border"], width=2, fill=palette["card"])

    f_kicker = _font(FONT_SANS_BOLD, 24)
    f_title = _font(FONT_SERIF_BOLD, 50)
    f_sub = _font(FONT_SANS_REG, 29)
    f_domain = _font(FONT_SANS_BOLD, 26)

    # Kicker pill
    kw = draw.textbbox((0, 0), kicker.upper(), font=f_kicker)[2] + 44
    draw.rounded_rectangle([80, 885, 80 + kw, 932], radius=20, fill=palette["accent"])
    draw.text((102, 895), kicker.upper(), font=f_kicker, fill=palette["pill_fg"])

    # Title (up to 4 lines)
    y_cursor = 965
    t_lines = wrap_text(draw, title, f_title, W - 160, max_lines=4)
    for ln in t_lines:
        draw.text((80, y_cursor), ln, font=f_title, fill=palette["fg"])
        y_cursor += 64

    # Subtitle
    y_cursor += 16
    s_lines = wrap_text(draw, subtitle, f_sub, W - 160, max_lines=3)
    for ln in s_lines:
        draw.text((80, y_cursor), ln, font=f_sub, fill=palette["muted"])
        y_cursor += 40

    # Bottom bar
    draw.line([(80, H - 125), (W - 80, H - 125)], fill=palette["border"], width=2)
    draw.text((80, H - 100), domain, font=f_domain, fill=palette["accent"])

    size, _ = save_webp_under_budget(canvas, dest_path, max_bytes=max_bytes, target_size=(W, H))
    return size


def render_brygguiden_editorial_card(
    dest_path: Path,
    slug: str,
    title: str,
    subtitle: str,
) -> int:
    W, H = 1200, 675
    bg = (244, 238, 228)
    espresso = (34, 24, 18)
    crema = (182, 118, 60)
    card_bg = (255, 252, 247)
    muted = (98, 82, 70)

    canvas = Image.new("RGB", (W, H), bg)
    draw = ImageDraw.Draw(canvas)

    # Decorative warm coffee ring + right architectural panel
    draw.rounded_rectangle([42, 42, W - 42, H - 42], radius=28, fill=card_bg, outline=(218, 205, 188), width=2)
    draw.rounded_rectangle([W - 355, 42, W - 42, H - 42], radius=28, fill=espresso)
    draw.rectangle([W - 355, 42, W - 320, H - 42], fill=espresso)

    # Clean vector cup & carafe geometry on right dark panel
    cx, cy = W - 196, H // 2 - 15
    for r, w, col in [(112, 3, (110, 74, 44)), (84, 5, crema)]:
        draw.ellipse([cx - r, cy - r, cx + r, cy + r], outline=col, width=w)
    draw.pieslice([cx - 56, cy - 56, cx + 56, cy + 56], start=35, end=325, fill=crema)
    draw.ellipse([cx - 26, cy - 26, cx + 26, cy + 26], fill=espresso)

    f_tag = _font(FONT_SANS_BOLD, 22)
    f_title = _font(FONT_SERIF_BOLD, 46)
    f_sub = _font(FONT_SANS_REG, 27)
    f_foot = _font(FONT_SANS_BOLD, 23)

    tag = "BRYGGUIDEN.DK  ·  KAFFEGUIDE"
    tag_w = draw.textbbox((0, 0), tag, font=f_tag)[2] + 44
    draw.rounded_rectangle([88, 92, 88 + tag_w, 138], radius=18, fill=espresso)
    draw.text((108, 102), tag, font=f_tag, fill=(246, 234, 214))

    y = 180
    for ln in wrap_text(draw, title, f_title, 700, max_lines=4):
        draw.text((88, y), ln, font=f_title, fill=espresso)
        y += 58

    y += 18
    for ln in wrap_text(draw, subtitle, f_sub, 700, max_lines=3):
        draw.text((88, y), ln, font=f_sub, fill=muted)
        y += 37

    draw.line([(88, H - 115), (788, H - 115)], fill=(224, 212, 196), width=2)
    draw.text((88, H - 92), f"brygguiden.dk/{slug}/", font=f_foot, fill=crema)

    size, _ = save_webp_under_budget(canvas, dest_path, max_bytes=MAX_BYTES_STANDARD, target_size=(W, H))
    return size


def format_srt_ts(seconds: float) -> str:
    ms = max(0, int(round(seconds * 1000)))
    h = ms // 3_600_000
    ms %= 3_600_000
    m = ms // 60_000
    ms %= 60_000
    s = ms // 1000
    ms %= 1000
    return f"{h:02d}:{m:02d}:{s:02d},{ms:03d}"


def build_srt_text(cues: list[tuple[float, float, str]]) -> str:
    blocks = []
    for idx, (t0, t1, text) in enumerate(cues, 1):
        blocks.append(f"{idx}\n{format_srt_ts(t0)} --> {format_srt_ts(t1)}\n{text}\n")
    return "\n".join(blocks)


def render_video_slides_and_encode(
    spec: dict[str, Any],
    tmpdir: Path,
) -> dict[str, Any]:
    aspect = spec["aspect"]
    W, H = (1080, 1920) if aspect == "9:16" else (1280, 720)
    pal = spec["palette"]
    hero_path = Path(spec["hero_image"])
    out_mp4 = Path(spec["mp4_path"])
    out_srt = Path(spec["srt_path"])
    out_mp4.parent.mkdir(parents=True, exist_ok=True)
    if out_mp4.exists() and out_srt.exists() and out_srt.stat().st_size >= 20:
        already_ok, _ = ffprobe_verify(out_mp4, W, H)
        if already_ok:
            return {
                "site": spec["site"],
                "slug": spec["slug"],
                "aspect": aspect,
                "width": W,
                "height": H,
                "duration_s": 12.0,
                "title": spec["title"],
                "category": spec["category"],
                "mp4_rel": f"{spec['site']}/videos/{out_mp4.name}",
                "srt_rel": f"{spec['site']}/videos/{out_srt.name}",
                "mp4_bytes": out_mp4.stat().st_size,
                "hero_source": str(hero_path),
                "slides": [
                    {"t": "0-4s", "heading": spec["title"], "text": spec["hook"]},
                    {"t": "4-8s", "heading": spec["points_heading"], "bullets": spec["points"][:3]},
                    {"t": "8-12s", "heading": spec["cta_heading"], "summary": spec["summary"], "cta": spec["cta"]},
                ],
            }
    work = tmpdir / f"{spec['site']}_{spec['slug']}_{aspect.replace(':', 'x')}"
    work.mkdir(parents=True, exist_ok=True)

    with Image.open(hero_path) as raw:
        hero_rgb = raw.convert("RGB")

    slides: list[Path] = []
    for slide_idx in range(3):
        canvas = Image.new("RGB", (W, H), pal["bg"])
        draw = ImageDraw.Draw(canvas)

        if aspect == "9:16":
            if slide_idx == 0:
                crop = ImageOps.fit(hero_rgb, (W, 960), method=Image.Resampling.LANCZOS)
                canvas.paste(crop, (0, 0))
                draw.rectangle([54, 980, W - 54, 985], fill=pal["accent"])
                body_top = 1020
            elif slide_idx == 1:
                crop = ImageOps.fit(hero_rgb, (W - 108, 460), method=Image.Resampling.LANCZOS)
                canvas.paste(crop, (54, 160))
                draw.rounded_rectangle([54, 160, W - 54, 620], radius=24, outline=pal["accent"], width=4)
                body_top = 670
            else:
                crop = ImageOps.fit(hero_rgb, (W - 108, 620), method=Image.Resampling.LANCZOS)
                canvas.paste(crop, (54, 160))
                draw.rounded_rectangle([54, 160, W - 54, 780], radius=24, outline=pal["accent"], width=4)
                body_top = 830

            f_step = _font(FONT_SANS_BOLD, 26)
            f_title = _font(FONT_SERIF_BOLD, 56 if slide_idx != 1 else 46)
            f_body = _font(FONT_SANS_REG, 36)
            f_cta = _font(FONT_SANS_BOLD, 34)

            step_lbl = f"0{slide_idx + 1} / 03  ·  {spec['category'].upper()}"
            draw.rounded_rectangle([54, 68, 54 + draw.textbbox((0, 0), step_lbl, font=f_step)[2] + 44, 118], radius=20, fill=pal["accent"])
            draw.text((76, 78), step_lbl, font=f_step, fill=pal["pill_fg"])

            y = body_top
            if slide_idx == 0:
                for ln in wrap_text(draw, spec["title"], f_title, W - 120, max_lines=4):
                    draw.text((60, y), ln, font=f_title, fill=pal["fg"])
                    y += 72
                y += 28
                for ln in wrap_text(draw, spec["hook"], f_body, W - 120, max_lines=3):
                    draw.text((60, y), ln, font=f_body, fill=pal["muted"])
                    y += 48
            elif slide_idx == 1:
                draw.text((60, y), spec["points_heading"], font=f_title, fill=pal["accent"])
                y += 74
                for idx_pt, pt in enumerate(spec["points"][:3], 1):
                    draw.rounded_rectangle([60, y, W - 60, y + 185], radius=22, fill=pal["card"], outline=pal["border"], width=2)
                    draw.ellipse([86, y + 62, 146, y + 122], fill=pal["accent"])
                    draw.text((105, y + 73), str(idx_pt), font=f_step, fill=pal["pill_fg"])
                    py = y + 32
                    for ln in wrap_text(draw, pt, f_body, W - 260, max_lines=3):
                        draw.text((174, py), ln, font=f_body, fill=pal["fg"])
                        py += 46
                    y += 210
            else:
                draw.rounded_rectangle([54, y, W - 54, y + 510], radius=28, fill=pal["card"], outline=pal["accent"], width=3)
                draw.text((92, y + 48), spec["cta_heading"], font=f_title, fill=pal["fg"])
                sy = y + 135
                for ln in wrap_text(draw, spec["summary"], f_body, W - 190, max_lines=3):
                    draw.text((92, sy), ln, font=f_body, fill=pal["muted"])
                    sy += 48
                draw.rounded_rectangle([92, y + 360, W - 92, y + 455], radius=22, fill=pal["accent"])
                cta_lines = wrap_text(draw, spec["cta"], f_cta, W - 230, max_lines=1)
                draw.text((120, y + 388), cta_lines[0], font=f_cta, fill=pal["pill_fg"])

            # Bottom progress indicator
            bar_w = W - 120
            draw.rounded_rectangle([60, H - 72, 60 + bar_w, H - 56], radius=8, fill=pal["border"])
            draw.rounded_rectangle([60, H - 72, 60 + int(bar_w * (slide_idx + 1) / 3), H - 56], radius=8, fill=pal["accent"])

        else:
            # 16:9 widescreen 1280x720 split composition
            hero_box_w = 500
            crop = ImageOps.fit(hero_rgb, (hero_box_w, H - 140), method=Image.Resampling.LANCZOS)
            canvas.paste(crop, (56, 70))
            draw.rounded_rectangle([56, 70, 56 + hero_box_w, H - 70], radius=22, outline=pal["accent"], width=4)

            panel_x = 594
            panel_w = W - panel_x - 56
            draw.rounded_rectangle([panel_x, 70, W - 56, H - 70], radius=24, fill=pal["card"], outline=pal["border"], width=2)

            f_step = _font(FONT_SANS_BOLD, 21)
            f_title = _font(FONT_SERIF_BOLD, 38)
            f_body = _font(FONT_SANS_REG, 26)
            f_cta = _font(FONT_SANS_BOLD, 24)

            step_lbl = f"0{slide_idx + 1} / 03  ·  {spec['category'].upper()}"
            draw.rounded_rectangle([panel_x + 32, 102, panel_x + 32 + draw.textbbox((0, 0), step_lbl, font=f_step)[2] + 34, 142], radius=16, fill=pal["accent"])
            draw.text((panel_x + 49, 109), step_lbl, font=f_step, fill=pal["pill_fg"])

            y = 175
            if slide_idx == 0:
                for ln in wrap_text(draw, spec["title"], f_title, panel_w - 64, max_lines=4):
                    draw.text((panel_x + 32, y), ln, font=f_title, fill=pal["fg"])
                    y += 48
                y += 22
                for ln in wrap_text(draw, spec["hook"], f_body, panel_w - 64, max_lines=4):
                    draw.text((panel_x + 32, y), ln, font=f_body, fill=pal["muted"])
                    y += 36
            elif slide_idx == 1:
                draw.text((panel_x + 32, y), spec["points_heading"], font=f_title, fill=pal["accent"])
                y += 62
                for idx_pt, pt in enumerate(spec["points"][:3], 1):
                    draw.ellipse([panel_x + 32, y + 6, panel_x + 70, y + 44], fill=pal["accent"])
                    draw.text((panel_x + 44, y + 13), str(idx_pt), font=f_step, fill=pal["pill_fg"])
                    py = y + 4
                    for ln in wrap_text(draw, pt, f_body, panel_w - 135, max_lines=2):
                        draw.text((panel_x + 88, py), ln, font=f_body, fill=pal["fg"])
                        py += 34
                    y += 104
            else:
                draw.text((panel_x + 32, y), spec["cta_heading"], font=f_title, fill=pal["fg"])
                y += 64
                for ln in wrap_text(draw, spec["summary"], f_body, panel_w - 64, max_lines=4):
                    draw.text((panel_x + 32, y), ln, font=f_body, fill=pal["muted"])
                    y += 36
                draw.rounded_rectangle([panel_x + 32, H - 170, W - 88, H - 102], radius=18, fill=pal["accent"])
                cta_line = wrap_text(draw, spec["cta"], f_cta, panel_w - 100, max_lines=1)[0]
                draw.text((panel_x + 52, H - 150), cta_line, font=f_cta, fill=pal["pill_fg"])

            draw.rounded_rectangle([panel_x + 32, H - 90, W - 88, H - 80], radius=5, fill=pal["border"])
            bw = int((panel_w - 64) * (slide_idx + 1) / 3)
            draw.rounded_rectangle([panel_x + 32, H - 90, panel_x + 32 + bw, H - 80], radius=5, fill=pal["accent"])

        slide_file = work / f"slide_{slide_idx}.jpg"
        canvas.save(slide_file, "JPEG", quality=95)
        slides.append(slide_file)

    f1, f2, f3 = spec["chord_hz"]
    # Convert full-range JPEG levels before xfade so H.264 is flagged as limited-range.
    slide_filter = f"scale={W}:{H}:out_range=tv,setsar=1,format=yuv420p"
    cmd = [
        "ffmpeg", "-y", "-hide_banner", "-loglevel", "error",
        "-loop", "1", "-framerate", "30", "-t", "4.0", "-i", str(slides[0]),
        "-loop", "1", "-framerate", "30", "-t", "4.4", "-i", str(slides[1]),
        "-loop", "1", "-framerate", "30", "-t", "4.4", "-i", str(slides[2]),
        "-f", "lavfi", "-t", "12.0", "-i", f"sine=frequency={f1}:sample_rate=44100",
        "-f", "lavfi", "-t", "12.0", "-i", f"sine=frequency={f2}:sample_rate=44100",
        "-f", "lavfi", "-t", "12.0", "-i", f"sine=frequency={f3}:sample_rate=44100",
        "-filter_complex",
        (
            f"[0:v]{slide_filter}[v0];"
            f"[1:v]{slide_filter}[v1];"
            f"[2:v]{slide_filter}[v2];"
            f"[v0][v1]xfade=transition=fade:duration=0.4:offset=3.6[vx1];"
            f"[vx1][v2]xfade=transition=fade:duration=0.4:offset=7.6,format=yuv420p[vout];"
            f"[3:a][4:a][5:a]amix=inputs=3:normalize=0,volume=0.03,"
            f"pan=stereo|c0=c0|c1=c0,afade=t=in:st=0:d=0.6,afade=t=out:st=11.2:d=0.8[aout]"
        ),
        "-map", "[vout]", "-map", "[aout]",
        "-c:v", "libx264", "-preset", "ultrafast", "-crf", "23", "-pix_fmt", "yuv420p",
        "-c:a", "aac", "-ar", "44100", "-ac", "2", "-b:a", "128k",
        "-movflags", "+faststart",
        str(out_mp4),
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True)
    if proc.returncode != 0:
        raise RuntimeError(f"ffmpeg fejl for {out_mp4}: {proc.stderr.strip()}")

    cues = [
        (0.0, 4.0, f"{spec['title']} — {spec['hook']}"),
        (4.0, 8.0, " · ".join(spec["points"][:3])),
        (8.0, 12.0, f"{spec['summary']} — {spec['cta']}"),
    ]
    out_srt.write_text(build_srt_text(cues), encoding="utf-8")

    return {
        "site": spec["site"],
        "slug": spec["slug"],
        "aspect": aspect,
        "width": W,
        "height": H,
        "duration_s": 12.0,
        "title": spec["title"],
        "category": spec["category"],
        "mp4_rel": f"{spec['site']}/videos/{Path(out_mp4).name}",
        "srt_rel": f"{spec['site']}/videos/{Path(out_srt).name}",
        "mp4_bytes": out_mp4.stat().st_size,
        "hero_source": str(hero_path),
        "slides": [
            {"t": "0-4s", "heading": spec["title"], "text": spec["hook"]},
            {"t": "4-8s", "heading": spec["points_heading"], "bullets": spec["points"][:3]},
            {"t": "8-12s", "heading": spec["cta_heading"], "summary": spec["summary"], "cta": spec["cta"]},
        ],
    }


def ffprobe_verify(mp4_path: Path, expected_w: int, expected_h: int) -> tuple[bool, str]:
    if not mp4_path.exists() or mp4_path.stat().st_size <= 50 * 1024:
        return False, f"{mp4_path}: mangler eller under 50 KB"
    res = subprocess.run(
        [
            "ffprobe", "-v", "error",
            "-show_entries", "stream=codec_type,codec_name,width,height,pix_fmt",
            "-show_entries", "format=duration,size",
            "-of", "json", str(mp4_path),
        ],
        capture_output=True, text=True, check=False,
    )
    if res.returncode != 0:
        return False, f"{mp4_path}: ffprobe fejlede ({res.stderr.strip()})"
    data = json.loads(res.stdout)
    streams = data.get("streams", [])
    v_streams = [s for s in streams if s.get("codec_type") == "video"]
    a_streams = [s for s in streams if s.get("codec_type") == "audio"]
    if not v_streams or not a_streams:
        return False, f"{mp4_path}: mangler video- eller lydspor"
    vs = v_streams[0]
    aus = a_streams[0]
    if vs.get("codec_name") != "h264" or vs.get("pix_fmt") != "yuv420p":
        return False, f"{mp4_path}: video {vs.get('codec_name')}/{vs.get('pix_fmt')} != h264/yuv420p"
    if (vs.get("width"), vs.get("height")) != (expected_w, expected_h):
        return False, f"{mp4_path}: mål {vs.get('width')}x{vs.get('height')} != {expected_w}x{expected_h}"
    if aus.get("codec_name") != "aac":
        return False, f"{mp4_path}: audio {aus.get('codec_name')} != aac"
    dur = float(data.get("format", {}).get("duration", 0.0))
    if dur < 11.5:
        return False, f"{mp4_path}: varighed {dur:.2f}s < 11.5s"
    return True, f"{expected_w}x{expected_h} {dur:.2f}s {mp4_path.stat().st_size} B"


def _find_artifact(artifacts_dir: Path, prefix: str, exact: bool = False) -> Path:
    if exact:
        cand = artifacts_dir / f"{prefix}.jpg"
        if not cand.exists():
            raise FileNotFoundError(f"Mangler artifact: {cand}")
        return cand
    matches = sorted(p for p in artifacts_dir.glob(f"{prefix}*.jpg"))
    if not matches:
        raise FileNotFoundError(f"Ingen artifact med præfiks {prefix!r} i {artifacts_dir}")
    # Undgå ved et uheld at ramme den kasserede ws_stripping_1796923529567.jpg
    filtered = [m for m in matches if m.name != "ws_stripping_1796923529567.jpg"]
    return filtered[-1]


def _load_brygguiden_pages() -> list[Any]:
    sys.path.insert(0, str(BRYGGUIDEN_ROOT / "tools"))
    try:
        from sitegen.pages import load_pages
        return load_pages(verbose=False)
    finally:
        if str(BRYGGUIDEN_ROOT / "tools") in sys.path:
            sys.path.remove(str(BRYGGUIDEN_ROOT / "tools"))


def _clean_html_snippet(raw: str) -> str:
    txt = re.sub(r"<script.*?</script>", " ", raw, flags=re.S | re.I)
    txt = re.sub(r"<style.*?</style>", " ", txt, flags=re.S | re.I)
    txt = re.sub(r"<!--.*?-->", " ", txt, flags=re.S)
    txt = re.sub(r"<[^>]+>", " ", txt)
    txt = html.unescape(txt)
    return re.sub(r"\s+", " ", txt).strip()


def _extract_photonsleep_brief_info(slug: str) -> tuple[str, str]:
    cfile = PHOTONSLEEP_ROOT / "content" / "articles" / f"{slug}.html"
    txt = cfile.read_text(encoding="utf-8")
    m = re.search(r"\[ps_tldr[^\]]*\](.*?)\[/ps_tldr\]", txt, re.S)
    hook = _clean_html_snippet(m.group(1)) if m else ""
    if not hook:
        h2s = [_clean_html_snippet(x) for x in re.findall(r"<h2>(.*?)</h2>", txt, re.S)]
        hook = " · ".join(h2s[:3])
    if len(hook) > 155:
        hook = hook[:152].rsplit(" ", 1)[0] + "..."
    return hook, "PhotonSleep · Evidence-first sleep guide"


def build_all_media(artifacts_dir: Path, backup_dir: Path) -> dict[str, Any]:
    palettes = {
        "steamgears.eu": {
            "bg": (22, 18, 15),
            "card": (33, 27, 22),
            "border": (110, 86, 52),
            "accent": (212, 168, 83),
            "fg": (245, 238, 225),
            "muted": (196, 184, 166),
            "pill_fg": (22, 18, 15),
        },
        "brygguiden.dk": {
            "bg": (28, 21, 17),
            "card": (42, 31, 25),
            "border": (112, 82, 58),
            "accent": (214, 152, 88),
            "fg": (248, 241, 232),
            "muted": (205, 191, 176),
            "pill_fg": (28, 21, 17),
        },
        "photonsleep.com": {
            "bg": (12, 16, 28),
            "card": (20, 26, 44),
            "border": (78, 56, 76),
            "accent": (235, 118, 82),
            "fg": (240, 243, 249),
            "muted": (182, 192, 212),
            "pill_fg": (12, 16, 28),
        },
        "warpstorm.online": {
            "bg": (15, 19, 27),
            "card": (24, 30, 42),
            "border": (76, 94, 124),
            "accent": (72, 198, 239),
            "fg": (238, 244, 252),
            "muted": (176, 189, 208),
            "pill_fg": (15, 19, 27),
        },
    }

    report: dict[str, Any] = {"sites": {}}

    # ------------------------------------------------------------------
    # 1. BRYGGUIDEN.DK: 39 AI (11 wip + 28 nye), 25 cards, 39 pins
    # ------------------------------------------------------------------
    bg_ill_dir = BRYGGUIDEN_ROOT / "assets" / "illustrations"
    bg_cards_dir = bg_ill_dir / "cards"
    bg_pins_dir = BRYGGUIDEN_ROOT / "assets" / "pins"
    bg_ill_dir.mkdir(parents=True, exist_ok=True)
    bg_cards_dir.mkdir(parents=True, exist_ok=True)
    bg_pins_dir.mkdir(parents=True, exist_ok=True)

    bg_pages = _load_brygguiden_pages()
    bg_page_map = {p.slug: p for p in bg_pages}

    wip_manifest = json.loads(
        subprocess.check_output(
            ["git", "-C", str(BRYGGUIDEN_ROOT), "show", "wip/ai-illustrations-pakke1:assets/illustrations/manifest.json"],
            text=True,
        )
    )
    manifest_entries: list[dict[str, Any]] = []
    ai_slug_set: set[str] = set()
    ai_hero_paths: dict[str, Path] = {}

    with tempfile.TemporaryDirectory() as wip_tmp:
        wip_tmp_p = Path(wip_tmp)
        for item in wip_manifest:
            slug = item["slug"]
            src_git_path = item["file"]
            raw_bytes = subprocess.check_output(
                ["git", "-C", str(BRYGGUIDEN_ROOT), "show", f"wip/ai-illustrations-pakke1:{src_git_path}"]
            )
            tmp_jpg = wip_tmp_p / f"{slug}.jpg"
            tmp_jpg.write_bytes(raw_bytes)
            out_webp = bg_ill_dir / f"{slug}.webp"
            with Image.open(tmp_jpg) as im:
                sz, _ = save_webp_under_budget(im, out_webp, max_bytes=MAX_BYTES_STANDARD, target_size=(1200, 675))

            page_obj = bg_page_map.get(slug)
            pin_title = page_obj.title.split(":")[0] if page_obj else "Brygguiden.dk — Friskbrygget hverdagskaffe"
            pin_sub = page_obj.description if page_obj else item["caption"].replace(" Illustration (AI)", "")
            out_pin = bg_pins_dir / f"{slug}-pin.webp"
            pin_sz = render_pin_card(
                out_webp, out_pin, "Kaffeguide", pin_title, pin_sub,
                "brygguiden.dk", palettes["brygguiden.dk"], MAX_BYTES_STANDARD,
            )
            manifest_entries.append({
                "slug": slug,
                "kind": "ai_illustration",
                "file": f"assets/illustrations/{slug}.webp",
                "pin_file": f"assets/pins/{slug}-pin.webp",
                "width": 1200,
                "height": 675,
                "bytes": sz,
                "pin_bytes": pin_sz,
                "sha256": sha256_file(out_webp),
                "wp_id": item.get("wp_id"),
                "wp_type": item.get("wp_type", "posts"),
                "alt": item["alt"],
                "caption": item["caption"],
            })
            ai_slug_set.add(slug)
            ai_hero_paths[slug] = out_webp

        for slug, (prefix, alt_txt, cap_txt) in sorted(BRYGGUIDEN_NEW_IMAGE_MAP.items()):
            art_jpg = _find_artifact(artifacts_dir, prefix)
            out_webp = bg_ill_dir / f"{slug}.webp"
            with Image.open(art_jpg) as im:
                sz, _ = save_webp_under_budget(im, out_webp, max_bytes=MAX_BYTES_STANDARD, target_size=(1200, 675))
            page_obj = bg_page_map.get(slug)
            pin_title = page_obj.title.split(":")[0] if page_obj else slug.replace("-", " ").title()
            pin_sub = page_obj.description if page_obj else cap_txt.replace(" Illustration (AI)", "")
            out_pin = bg_pins_dir / f"{slug}-pin.webp"
            pin_sz = render_pin_card(
                out_webp, out_pin, "Kaffeguide", pin_title, pin_sub,
                "brygguiden.dk", palettes["brygguiden.dk"], MAX_BYTES_STANDARD,
            )
            manifest_entries.append({
                "slug": slug,
                "kind": "ai_illustration",
                "file": f"assets/illustrations/{slug}.webp",
                "pin_file": f"assets/pins/{slug}-pin.webp",
                "width": 1200,
                "height": 675,
                "bytes": sz,
                "pin_bytes": pin_sz,
                "sha256": sha256_file(out_webp),
                "wp_id": None,
                "wp_type": "posts",
                "alt": alt_txt,
                "caption": cap_txt,
            })
            ai_slug_set.add(slug)
            ai_hero_paths[slug] = out_webp

        card_count = 0
        for p in sorted(bg_pages, key=lambda x: x.slug):
            if p.slug in ai_slug_set:
                continue
            out_card = bg_cards_dir / f"{p.slug}.webp"
            c_sz = render_brygguiden_editorial_card(out_card, p.slug, p.title, p.description)
            manifest_entries.append({
                "slug": p.slug,
                "kind": "editorial_card",
                "file": f"assets/illustrations/cards/{p.slug}.webp",
                "width": 1200,
                "height": 675,
                "bytes": c_sz,
                "sha256": sha256_file(out_card),
                "alt": f"Redaktionelt grafik-kort for {p.title}",
                "caption": f"{p.description} Grafik: Brygguiden.dk",
            })
            card_count += 1

    (bg_ill_dir / "manifest.json").write_text(
        json.dumps(manifest_entries, ensure_ascii=False, indent=2) + "\n",
        encoding="utf-8",
    )
    report["sites"]["brygguiden.dk"] = {
        "ai_illustrations": len(ai_slug_set),
        "editorial_cards": card_count,
        "pins": len(ai_slug_set),
    }

    # ------------------------------------------------------------------
    # 2. STEAMGEARS.EU: 21 featured + 21 pins + MANIFEST.{json,md}
    # ------------------------------------------------------------------
    sg_media_dir = STEAMGEARS_ROOT / "docs" / "relaunch-artikler" / "media"
    sg_feat_dir = sg_media_dir / "featured"
    sg_pins_dir = sg_media_dir / "pins"
    sg_feat_dir.mkdir(parents=True, exist_ok=True)
    sg_pins_dir.mkdir(parents=True, exist_ok=True)

    sg_manifest: list[dict[str, Any]] = []
    sg_hero_paths: dict[str, Path] = {}
    for slug, (prefix, pillar, title, bullets) in STEAMGEARS_IMAGE_MAP.items():
        art_jpg = _find_artifact(artifacts_dir, prefix)
        out_feat = sg_feat_dir / f"{slug}.webp"
        with Image.open(art_jpg) as im:
            f_sz, _ = save_webp_under_budget(im, out_feat, max_bytes=MAX_BYTES_STANDARD, target_size=(1200, 675))
        out_pin = sg_pins_dir / f"{slug}-pin.webp"
        p_sz = render_pin_card(
            out_feat, out_pin, pillar, title, " · ".join(bullets[:2]),
            "steamgears.eu", palettes["steamgears.eu"], MAX_BYTES_STANDARD,
        )
        sg_hero_paths[slug] = out_feat
        sg_manifest.append({
            "slug": slug,
            "pillar": pillar,
            "title": title,
            "featured_file": f"docs/relaunch-artikler/media/featured/{slug}.webp",
            "featured_bytes": f_sz,
            "pin_file": f"docs/relaunch-artikler/media/pins/{slug}-pin.webp",
            "pin_bytes": p_sz,
            "sha256_featured": sha256_file(out_feat),
            "sha256_pin": sha256_file(out_pin),
        })

    (sg_media_dir / "MANIFEST.json").write_text(
        json.dumps(sg_manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    sg_md_lines = [
        "# Steamgears.eu — Media Manifest (Relaunch & Evergreen)",
        "",
        f"Genereret med `tools/build_portfolio_media_backup.py`: {len(sg_manifest)} `1200x675` WebP featured-billeder og {len(sg_manifest)} `1000x1500` Pinterest-pins.",
        "",
        "| Slug | Søjle | Featured (B) | Pin (B) |",
        "| --- | --- | ---: | ---: |",
    ]
    for m in sg_manifest:
        sg_md_lines.append(f"| `{m['slug']}` | {m['pillar']} | {m['featured_bytes']} | {m['pin_bytes']} |")
    (sg_media_dir / "MANIFEST.md").write_text("\n".join(sg_md_lines) + "\n", encoding="utf-8")
    report["sites"]["steamgears.eu"] = {
        "featured": len(sg_manifest),
        "pins": len(sg_manifest),
    }

    # ------------------------------------------------------------------
    # 3. WARPSTORM.ONLINE: 5 digital-guide WebPs <= 97 KB + 2 backup copies + 14 non-40K pins in backup
    # ------------------------------------------------------------------
    ws_dg_media = WARPSTORM_ROOT / "docs" / "digital-guides" / "media"
    ws_bg_media = WARPSTORM_ROOT / "docs" / "backup-guides" / "media"
    ws_dg_media.mkdir(parents=True, exist_ok=True)
    ws_bg_media.mkdir(parents=True, exist_ok=True)

    ws_dg_manifest: list[dict[str, Any]] = []
    for slug, prefix in WARPSTORM_DIGITAL_IMAGE_MAP.items():
        art_jpg = _find_artifact(artifacts_dir, prefix, exact=prefix.endswith(".jpg") or prefix[-1].isdigit())
        out_webp = ws_dg_media / f"{slug}.webp"
        with Image.open(art_jpg) as im:
            sz, _ = save_webp_under_budget(im, out_webp, max_bytes=MAX_BYTES_WARPSTORM, target_size=(1200, 675))
        if slug in ("how-to-base-miniatures", "how-to-strip-paint-from-miniatures"):
            shutil.copy2(out_webp, ws_bg_media / f"{slug}.webp")
        ws_dg_manifest.append({
            "slug": slug,
            "file": f"docs/digital-guides/media/{slug}.webp",
            "bytes": sz,
            "sha256": sha256_file(out_webp),
        })
    (ws_dg_media / "manifest.json").write_text(
        json.dumps(ws_dg_manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )

    ws_backup_pins = backup_dir / "warpstorm.online" / "images" / "pins"
    ws_backup_pins.mkdir(parents=True, exist_ok=True)
    for slug, cat, title, bullets in WARPSTORM_14_ARTICLES:
        check_gw_clean(f"{cat} {title} {' '.join(bullets)}", f"warpstorm pin {slug}")
        hero_webp = WARPSTORM_ROOT / "images" / "featured" / f"{slug}.webp"
        render_pin_card(
            hero_webp,
            ws_backup_pins / f"{slug}-pin.webp",
            cat, title, " · ".join(bullets[:2]),
            "warpstorm.online", palettes["warpstorm.online"], MAX_BYTES_WARPSTORM,
        )
    report["sites"]["warpstorm.online"] = {
        "digital_media": len(ws_dg_manifest),
        "backup_guide_media": 2,
        "backup_only_pins": len(WARPSTORM_14_ARTICLES),
    }

    # ------------------------------------------------------------------
    # 4. PHOTONSLEEP.COM: 16 live pins in repo + all 45 pins in backup
    # ------------------------------------------------------------------
    ps_repo_pins = PHOTONSLEEP_ROOT / "assets" / "pins"
    ps_backup_pins = backup_dir / "photonsleep.com" / "images" / "pins"
    ps_repo_pins.mkdir(parents=True, exist_ok=True)
    ps_backup_pins.mkdir(parents=True, exist_ok=True)

    ps_manifest: list[dict[str, Any]] = []
    for pid, (slug, silo, title, bullets) in sorted(PHOTONSLEEP_16_LIVE.items()):
        check_photonsleep_casing(f"{silo} {title} {' '.join(bullets)}", f"photonsleep live pin {pid}")
        hero_webp = PHOTONSLEEP_ROOT / "assets" / "featured" / f"{pid}-{slug}.webp"
        sub_txt, _ = _extract_photonsleep_brief_info(slug)
        check_photonsleep_casing(sub_txt, f"photonsleep brief {slug}")
        pin_repo = ps_repo_pins / f"{slug}-pin.webp"
        p_sz = render_pin_card(
            hero_webp, pin_repo, silo, title, " · ".join(bullets[:2]),
            "photonsleep.com", palettes["photonsleep.com"], MAX_BYTES_STANDARD,
        )
        shutil.copy2(pin_repo, ps_backup_pins / f"{slug}-pin.webp")
        ps_manifest.append({
            "post_id": pid,
            "slug": slug,
            "silo": silo,
            "title": title,
            "pin_file": f"assets/pins/{slug}-pin.webp",
            "bytes": p_sz,
            "sha256": sha256_file(pin_repo),
        })

    (ps_repo_pins / "MANIFEST.json").write_text(
        json.dumps(ps_manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    ps_md_lines = [
        "# PhotonSleep — Pinterest Pins Manifest (16 Live Articles)",
        "",
        "Only the 16 live published guides are stored in `assets/pins/`; draft pins are backed up outside git.",
        "",
        "| Post ID | Slug | Silo | Size (B) |",
        "| --- | --- | --- | ---: |",
    ]
    for item in ps_manifest:
        ps_md_lines.append(f"| {item['post_id']} | `{item['slug']}` | {item['silo']} | {item['bytes']} |")
    (ps_repo_pins / "MANIFEST.md").write_text("\n".join(ps_md_lines) + "\n", encoding="utf-8")

    silo_names = {
        "red-light-therapy": "Red Light & NIR Therapy",
        "circadian-lighting": "Circadian Lighting",
        "sleep-tech": "Sleep Tech & Recovery",
        "sleep-protocols": "Sleep Protocols & Science",
    }
    draft_pin_count = 0
    for pid, (silo_key, title) in sorted(PHOTONSLEEP_DRAFTS_EXTRA.items()):
        matches = sorted((PHOTONSLEEP_ROOT / "assets" / "featured").glob(f"{pid}-*.webp"))
        hero_webp = matches[0]
        slug = hero_webp.stem.split("-", 1)[1]
        sub_txt, _ = _extract_photonsleep_brief_info(slug)
        check_photonsleep_casing(f"{title} {sub_txt}", f"photonsleep draft pin {pid}")
        render_pin_card(
            hero_webp,
            ps_backup_pins / f"{slug}-pin.webp",
            silo_names[silo_key], title, sub_txt,
            "photonsleep.com", palettes["photonsleep.com"], MAX_BYTES_STANDARD,
        )
        draft_pin_count += 1

    report["sites"]["photonsleep.com"] = {
        "live_repo_pins": len(ps_manifest),
        "backup_total_pins": len(ps_manifest) + draft_pin_count,
    }

    # ------------------------------------------------------------------
    # 5. VIDEO SPECS (85 MP4 + 85 .srt i backup_dir/<site>/videos/)
    # ------------------------------------------------------------------
    video_specs: list[dict[str, Any]] = []

    # 5A. Steamgears: 20 9:16 + 5 16:9 = 25
    sg_relaunch_20 = [s for s in STEAMGEARS_IMAGE_MAP if s != "babbage-difference-engine-steampunk"]
    for slug in sg_relaunch_20:
        _, pillar, title, bullets = STEAMGEARS_IMAGE_MAP[slug]
        video_specs.append({
            "site": "steamgears.eu",
            "slug": slug,
            "aspect": "9:16",
            "category": pillar,
            "title": title,
            "hook": "Practical buyer & maker guide — zero fluff.",
            "points_heading": "Key Takeaways",
            "points": bullets,
            "cta_heading": "Read the Full Guide",
            "summary": f"Full comparison, specs and checklist for {title.lower()}.",
            "cta": f"steamgears.eu/{slug}/",
            "hero_image": str(sg_hero_paths[slug]),
            "palette": palettes["steamgears.eu"],
            "chord_hz": (220.0, 277.18, 329.63),
            "mp4_path": str(backup_dir / "steamgears.eu" / "videos" / f"{slug}-9x16.mp4"),
            "srt_path": str(backup_dir / "steamgears.eu" / "videos" / f"{slug}-9x16.srt"),
        })

    sg_hubs = [
        ("pillar-mechanical-model-kits", "best-mechanical-model-kits-for-adults", "Pillar Overview", "Mechanical Model Kits & 3D Wooden Puzzles", ["Laser-cut birch gears that run purely on springs", "Beginner builds vs multi-day clockwork engines", "Compare tolerances, waxing & moving mechanisms"], "steamgears.eu/mechanical-kits/"),
        ("pillar-steampunk-home-decor", "best-steampunk-desk-lamps", "Pillar Overview", "Steampunk Home Decor, Lamps & Wall Clocks", ["Warm filament lighting & weathered brass tones", "Quiet studio clocks & organized shelving ideas", "Cohesive desk setups without visual clutter"], "steamgears.eu/home-decor/"),
        ("pillar-steampunk-gift-guides", "gifts-for-steampunk-lovers", "Pillar Overview", "Gifts for Builders, Clock & Puzzle Fans", ["Curated ideas across every budget under $50+", "Kinetic models, pocket timepieces & brass safes", "Hand-picked mechanical gifts that actually get built"], "steamgears.eu/gift-guides/"),
        ("pillar-costumes-and-accessories", "steampunk-halloween-outfit-shop-the-look", "Pillar Overview", "Steampunk Costumes & Budget Outfits", ["Layer tailored basics before adding brass props", "Thrift-friendly festival builds & 5-piece look", "Durable leather & dark bronze patina checklist"], "steamgears.eu/costumes/"),
        ("pillar-subgenres-and-history", "babbage-difference-engine-steampunk", "Pillar Overview", "Steampunk vs. Dieselpunk, Atompunk & Babbage", ["Victorian brass gears vs 1930s diesel & 1950s atom", "Charles Babbage's mechanical engine heritage", "Clear visual timeline for writers & builders"], "steamgears.eu/subgenres-history/"),
    ]
    for hub_slug, hero_slug, cat, title, pts, cta in sg_hubs:
        video_specs.append({
            "site": "steamgears.eu",
            "slug": hub_slug,
            "aspect": "16:9",
            "category": cat,
            "title": title,
            "hook": "Five editorial pillars powering steamgears.eu.",
            "points_heading": "Inside This Hub",
            "points": pts,
            "cta_heading": "Explore the Hub",
            "summary": "Explore detailed comparison guides, checklists and build ideas.",
            "cta": cta,
            "hero_image": str(sg_hero_paths[hero_slug]),
            "palette": palettes["steamgears.eu"],
            "chord_hz": (220.0, 277.18, 329.63),
            "mp4_path": str(backup_dir / "steamgears.eu" / "videos" / f"{hub_slug}-16x9.mp4"),
            "srt_path": str(backup_dir / "steamgears.eu" / "videos" / f"{hub_slug}-16x9.srt"),
        })

    # 5B. Brygguiden: 20 9:16 + 4 16:9 = 24
    for slug in BRYGGUIDEN_20_VIDEO_SLUGS:
        p = bg_page_map[slug]
        h2s = [_clean_html_snippet(x) for x in re.findall(r"<h2[^>]*>(.*?)</h2>", p.body, re.S)]
        pts = [x for x in h2s if x and "kilder" not in x.lower() and "faq" not in x.lower()][:3]
        while len(pts) < 3:
            pts.append("Klar dansk trin-for-trin vejledning uden gætværk")
        clean_title = p.title.split(":")[0].strip()
        video_specs.append({
            "site": "brygguiden.dk",
            "slug": slug,
            "aspect": "9:16",
            "category": "Kaffeguide",
            "title": clean_title,
            "hook": p.description,
            "points_heading": "3 hurtige pointer",
            "points": pts,
            "cta_heading": "Læs hele guiden",
            "summary": "Få præcise forhold, temperaturer og fejlfinding.",
            "cta": f"brygguiden.dk/{slug}/",
            "hero_image": str(ai_hero_paths[slug]),
            "palette": palettes["brygguiden.dk"],
            "chord_hz": (196.0, 246.94, 293.66),
            "mp4_path": str(backup_dir / "brygguiden.dk" / "videos" / f"{slug}-9x16.mp4"),
            "srt_path": str(backup_dir / "brygguiden.dk" / "videos" / f"{slug}-9x16.srt"),
        })

    bg_hubs = [
        ("guides-oversigt", "guides-oversigt", "Overblik", "Alle kaffeguides samlet ét sted", ["Dosering i gram og præcis formalingsgrad", "Filter, stempelkande, mokkakande og espresso", "Afkalkning, vandkvalitet og opbevaring"], "brygguiden.dk/guides-oversigt/"),
        ("bryggemetoder-overblik", "pour-over", "Bryggemetoder", "Filter, stempelkande, AeroPress og espresso", ["Sammenlign klarhed, krop og bryggetid", "Optimer vandtemperatur mellem 90 og 96 °C", "Find metoden der passer til din hverdag"], "brygguiden.dk/pour-over/"),
        ("udstyr-og-kvaern-overblik", "espressokvaern", "Kaffegrej", "Kaffekværn, vægt og vandkvalitet", ["Koniske og flade stålknive slår billige blade", "Digital vægt giver ens smag hver morgen", "Filtreret vand fremhæver kaffens sødme"], "brygguiden.dk/kaffens-formaling/"),
        ("vedligeholdelse-og-smag-overblik", "hvorfor-smager-kaffe-sur-eller-bitter", "Vedligeholdelse", "Afkalkning, smagsbalance og opbevaring", ["Ret hurtigt op på sur eller bitter kaffe", "Hold knive og maskine fri for kaffeolie", "Bevar aromaen længere med korrekt opbevaring"], "brygguiden.dk/afkalkning-af-kaffemaskine/"),
    ]
    for hub_slug, hero_slug, cat, title, pts, cta in bg_hubs:
        video_specs.append({
            "site": "brygguiden.dk",
            "slug": hub_slug,
            "aspect": "16:9",
            "category": cat,
            "title": title,
            "hook": "Praktisk dansk kaffeguide baseret på faste tal.",
            "points_heading": "I denne oversigt",
            "points": pts,
            "cta_heading": "Se guiden på Brygguiden",
            "summary": "Komplette danske bryggevejledninger uden produkthype.",
            "cta": cta,
            "hero_image": str(ai_hero_paths[hero_slug]),
            "palette": palettes["brygguiden.dk"],
            "chord_hz": (196.0, 246.94, 293.66),
            "mp4_path": str(backup_dir / "brygguiden.dk" / "videos" / f"{hub_slug}-16x9.mp4"),
            "srt_path": str(backup_dir / "brygguiden.dk" / "videos" / f"{hub_slug}-16x9.srt"),
        })

    # 5C. PhotonSleep: 16 9:16 + 4 16:9 = 20
    for pid, (slug, silo, title, bullets) in sorted(PHOTONSLEEP_16_LIVE.items()):
        hero_webp = PHOTONSLEEP_ROOT / "assets" / "featured" / f"{pid}-{slug}.webp"
        hook_txt, _ = _extract_photonsleep_brief_info(slug)
        check_photonsleep_casing(f"{silo} {title} {hook_txt} {' '.join(bullets)}", f"photonsleep video {slug}")
        video_specs.append({
            "site": "photonsleep.com",
            "slug": slug,
            "aspect": "9:16",
            "category": silo,
            "title": title,
            "hook": hook_txt,
            "points_heading": "Evidence Takeaways",
            "points": bullets,
            "cta_heading": "Read at PhotonSleep",
            "summary": "Science-first sleep lighting and recovery protocols.",
            "cta": f"photonsleep.com/{slug}/",
            "hero_image": str(hero_webp),
            "palette": palettes["photonsleep.com"],
            "chord_hz": (130.81, 196.0, 246.94),
            "mp4_path": str(backup_dir / "photonsleep.com" / "videos" / f"{slug}-9x16.mp4"),
            "srt_path": str(backup_dir / "photonsleep.com" / "videos" / f"{slug}-9x16.srt"),
        })

    ps_hubs = [
        ("silo-red-light-therapy", "26-red-light-therapy-sleep-guide.webp", "Red Light & NIR Therapy", "Red Light Therapy for Deep Sleep Hub", ["630–850 nm mechanisms vs circadian alerting light", "Practical evening distance, timing and eye safety", "What controlled human trials support and leave open"], "photonsleep.com/red-light-therapy-sleep-guide/"),
        ("silo-circadian-lighting", "31-circadian-lighting-guide.webp", "Circadian Lighting", "Circadian Lighting & Night Bulbs Hub", ["Bright daytime melanopic EDI before dim evenings", "Compare flicker-free amber and deep red night bulbs", "Step-by-step bedroom lighting transitions"], "photonsleep.com/circadian-lighting-guide/"),
        ("silo-sleep-tech", "36-sleep-technology-guide.webp", "Sleep Tech & Recovery", "Sleep Technology Buyer & Validation Hub", ["Active thermal bed cooling vs wearable sensors", "Reading PSG sleep tracker validation honestly", "Practical noise masking without marketing hype"], "photonsleep.com/sleep-technology-guide/"),
        ("silo-sleep-protocols", "41-evening-wind-down-protocol.webp", "Sleep Protocols & Science", "Circadian Wind-Down & Sunlight Protocols", ["90-minute light & core temperature drop routine", "Morning outdoor sunlight lux vs cloudy sky rules", "Practical jet lag & shift-work light schedules"], "photonsleep.com/evening-wind-down-protocol/"),
    ]
    for hub_slug, hero_name, cat, title, pts, cta in ps_hubs:
        check_photonsleep_casing(f"{cat} {title} {' '.join(pts)}", f"photonsleep hub {hub_slug}")
        video_specs.append({
            "site": "photonsleep.com",
            "slug": hub_slug,
            "aspect": "16:9",
            "category": cat,
            "title": title,
            "hook": "PhotonSleep clinical & consumer sleep hardware summaries.",
            "points_heading": "Inside This Pillar",
            "points": pts,
            "cta_heading": "Explore on PhotonSleep",
            "summary": "Evidence-grounded guides without unverified device hype.",
            "cta": cta,
            "hero_image": str(PHOTONSLEEP_ROOT / "assets" / "featured" / hero_name),
            "palette": palettes["photonsleep.com"],
            "chord_hz": (130.81, 196.0, 246.94),
            "mp4_path": str(backup_dir / "photonsleep.com" / "videos" / f"{hub_slug}-16x9.mp4"),
            "srt_path": str(backup_dir / "photonsleep.com" / "videos" / f"{hub_slug}-16x9.srt"),
        })

    # 5D. Warpstorm: 14 9:16 + 2 16:9 = 16 (100% GW-IP free!)
    for slug, cat, title, bullets in WARPSTORM_14_ARTICLES:
        hero_webp = WARPSTORM_ROOT / "images" / "featured" / f"{slug}.webp"
        summary = "Independent sci-fi miniature craft & lore guide."
        hook = "Clear hobby technique & step-by-step results." if cat == "Workbench" else "Original dark sci-fi lore from the outer void."
        check_gw_clean(f"{cat} {title} {hook} {' '.join(bullets)} {summary}", f"warpstorm video {slug}")
        video_specs.append({
            "site": "warpstorm.online",
            "slug": slug,
            "aspect": "9:16",
            "category": cat,
            "title": title,
            "hook": hook,
            "points_heading": "Workbench Steps" if cat == "Workbench" else "Archive Highlights",
            "points": bullets,
            "cta_heading": "Full Dossier Online",
            "summary": summary,
            "cta": f"warpstorm.online/{slug}/",
            "hero_image": str(hero_webp),
            "palette": palettes["warpstorm.online"],
            "chord_hz": (146.83, 220.0, 293.66),
            "mp4_path": str(backup_dir / "warpstorm.online" / "videos" / f"{slug}-9x16.mp4"),
            "srt_path": str(backup_dir / "warpstorm.online" / "videos" / f"{slug}-9x16.srt"),
        })

    ws_hubs = [
        ("hub-workbench-painting", "best-hobby-tools.webp", "Workbench Hub", "Miniature Painting, Weathering & Terrain", ["Brushwork, wet palettes, airbrush & OSL light", "Modular 3D printed terrain & rust battle damage", "Independent techniques for any sci-fi kit"], "warpstorm.online/workbench/"),
        ("hub-warpstorm-lore", "what-is-the-warpstorm.webp", "Original Lore Hub", "The Warpstorm: Original Dark Sci-Fi Archive", ["Independent dark sci-fi frontier universe", "Anchor beacons, deep drift routes & rival powers", "Bespoke lore & painting guides for custom armies"], "warpstorm.online/lore/"),
    ]
    for hub_slug, hero_name, cat, title, pts, cta in ws_hubs:
        check_gw_clean(f"{cat} {title} {' '.join(pts)}", f"warpstorm hub {hub_slug}")
        video_specs.append({
            "site": "warpstorm.online",
            "slug": hub_slug,
            "aspect": "16:9",
            "category": cat,
            "title": title,
            "hook": "Independent hobby craft & original sci-fi lore.",
            "points_heading": "Explore the Archive",
            "points": pts,
            "cta_heading": "Visit Warpstorm Online",
            "summary": "Zero franchise baggage — pure miniature craft & worldbuilding.",
            "cta": cta,
            "hero_image": str(WARPSTORM_ROOT / "images" / "featured" / hero_name),
            "palette": palettes["warpstorm.online"],
            "chord_hz": (146.83, 220.0, 293.66),
            "mp4_path": str(backup_dir / "warpstorm.online" / "videos" / f"{hub_slug}-16x9.mp4"),
            "srt_path": str(backup_dir / "warpstorm.online" / "videos" / f"{hub_slug}-16x9.srt"),
        })

    assert len(video_specs) == 85, f"Forventede 85 videoer, fik {len(video_specs)}"

    storyboards: list[dict[str, Any]] = []
    with tempfile.TemporaryDirectory() as vtmp:
        vtmp_p = Path(vtmp)
        with ThreadPoolExecutor(max_workers=2) as pool:
            futs = [pool.submit(render_video_slides_and_encode, spec, vtmp_p) for spec in video_specs]
            for fut in as_completed(futs):
                storyboards.append(fut.result())

    storyboards.sort(key=lambda x: (x["site"], x["aspect"], x["slug"]))
    backup_dir.mkdir(parents=True, exist_ok=True)
    (backup_dir / "VIDEO-STORYBOARDS.json").write_text(
        json.dumps(storyboards, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    sb_md = [
        "# Portfolio Video Storyboards (85 MP4 + 85 SRT)",
        "",
        "Genereret med `tools/build_portfolio_media_backup.py`. Alle videoer er 12,0 s H.264 (`yuv420p`, `+faststart`) med 30 fps og blød ambient stereo-lyd (AAC 44,1 kHz).",
        "",
        "| Site | Format | Slug | Størrelse (B) | MP4-sti |",
        "| --- | --- | --- | ---: | --- |",
    ]
    for s in storyboards:
        sb_md.append(f"| `{s['site']}` | {s['aspect']} | `{s['slug']}` | {s['mp4_bytes']} | `{s['mp4_rel']}` |")
    (backup_dir / "VIDEO-STORYBOARDS.md").write_text("\n".join(sb_md) + "\n", encoding="utf-8")

    # Per-site storyboard copies i videos/
    for site_key in ("steamgears.eu", "brygguiden.dk", "photonsleep.com", "warpstorm.online"):
        sub = [s for s in storyboards if s["site"] == site_key]
        vdir = backup_dir / site_key / "videos"
        (vdir / "VIDEO-STORYBOARDS.json").write_text(
            json.dumps(sub, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
        )

    report["videos"] = {
        "total": len(storyboards),
        "by_site": {
            k: len([s for s in storyboards if s["site"] == k])
            for k in ("steamgears.eu", "brygguiden.dk", "photonsleep.com", "warpstorm.online")
        },
    }
    return report


def pack_backup_archives(backup_dir: Path) -> dict[str, Any]:
    # 1. Build fresh brygguiden.dk static site first
    subprocess.run(
        ["python3", "-B", "tools/build_site.py", "--check"],
        cwd=BRYGGUIDEN_ROOT,
        check=True,
    )

    def copy_tree(src: Path, dst: Path) -> None:
        if dst.exists():
            shutil.rmtree(dst)
        if src.is_dir():
            shutil.copytree(src, dst, ignore=shutil.ignore_patterns("__pycache__", "*.pyc", ".git"))

    def copy_glob(files: list[Path], dst_dir: Path) -> None:
        dst_dir.mkdir(parents=True, exist_ok=True)
        for f in files:
            if f.is_file():
                shutil.copy2(f, dst_dir / f.name)

    # Steamgears backup tree (bevar videos/)
    sg_dst = backup_dir / "steamgears.eu"
    copy_tree(STEAMGEARS_ROOT / "adsense-kopi", sg_dst / "adsense-kopi")
    copy_tree(STEAMGEARS_ROOT / "docs" / "relaunch-artikler", sg_dst / "relaunch-artikler")
    copy_tree(STEAMGEARS_ROOT / "docs" / "library", sg_dst / "library-docs")

    # Brygguiden backup tree (bevar videos/)
    bg_dst = backup_dir / "brygguiden.dk"
    copy_tree(BRYGGUIDEN_ROOT / "drafts", bg_dst / "drafts")
    copy_tree(BRYGGUIDEN_ROOT / "site", bg_dst / "site")
    bg_img_dst = bg_dst / "images"
    copy_tree(BRYGGUIDEN_ROOT / "assets" / "illustrations", bg_img_dst / "illustrations")
    copy_tree(BRYGGUIDEN_ROOT / "assets" / "pins", bg_img_dst / "pins")
    copy_tree(BRYGGUIDEN_ROOT / "assets" / "img", bg_img_dst / "img")

    # PhotonSleep backup tree (bevar videos/ og images/pins/ med alle 45 pins!)
    ps_dst = backup_dir / "photonsleep.com"
    copy_tree(PHOTONSLEEP_ROOT / "content", ps_dst / "content")
    copy_tree(PHOTONSLEEP_ROOT / "assets" / "featured", ps_dst / "images" / "featured")
    shutil.copy2(PHOTONSLEEP_ROOT / "assets" / "pins" / "MANIFEST.json", ps_dst / "images" / "pins" / "MANIFEST.json")
    shutil.copy2(PHOTONSLEEP_ROOT / "assets" / "pins" / "MANIFEST.md", ps_dst / "images" / "pins" / "MANIFEST.md")

    # Warpstorm backup tree (bevar videos/ og images/pins/ med de 14 non-40K pins!)
    ws_dst = backup_dir / "warpstorm.online"
    copy_tree(WARPSTORM_ROOT / "articles-v2", ws_dst / "articles-v2")
    copy_tree(WARPSTORM_ROOT / "html-v2", ws_dst / "html-v2")
    copy_tree(WARPSTORM_ROOT / "html", ws_dst / "html")
    copy_tree(WARPSTORM_ROOT / "docs" / "digital-guides", ws_dst / "digital-guides")
    shutil.copy2(WARPSTORM_ROOT / "docs" / "digital-products-catalog.md", ws_dst / "digital-guides" / "digital-products-catalog.md")
    copy_tree(WARPSTORM_ROOT / "docs" / "backup-guides", ws_dst / "backup-guides")
    copy_tree(WARPSTORM_ROOT / "images" / "featured", ws_dst / "images" / "featured")
    copy_glob(list((WARPSTORM_ROOT / "images").glob("*.webp")), ws_dst / "images" / "beginner")

    # Compute SHA256SUMS.txt over all files inside site folders + top manifests first
    sha_lines: list[str] = []
    manifest_files: list[dict[str, Any]] = []
    for p in sorted(backup_dir.rglob("*")):
        if not p.is_file():
            continue
        if p.name in {"SHA256SUMS.txt", "BACKUP-MANIFEST.json", "BACKUP-MANIFEST.md"} or p.name.endswith(".tar.gz"):
            continue
        rel = p.relative_to(backup_dir).as_posix()
        digest = sha256_file(p)
        sz = p.stat().st_size
        sha_lines.append(f"{digest}  {rel}")
        manifest_files.append({"path": rel, "bytes": sz, "sha256": digest})

    # Pack 4 .tar.gz archives and verify each with tar -tzf
    archives: dict[str, dict[str, Any]] = {}
    for site_key in ("steamgears.eu", "brygguiden.dk", "photonsleep.com", "warpstorm.online"):
        tar_name = f"{site_key}-backup-2026-12-10.tar.gz"
        tar_path = backup_dir / tar_name
        with tarfile.open(tar_path, "w:gz") as tf:
            tf.add(backup_dir / site_key, arcname=site_key)
        check = subprocess.run(["tar", "-tzf", str(tar_path)], capture_output=True, text=True, check=False)
        if check.returncode != 0:
            raise RuntimeError(f"tar -tzf fejlede for {tar_name}: {check.stderr}")
        members = [ln for ln in check.stdout.splitlines() if ln.strip()]
        t_sha = sha256_file(tar_path)
        t_sz = tar_path.stat().st_size
        archives[tar_name] = {"bytes": t_sz, "sha256": t_sha, "entries": len(members)}
        sha_lines.append(f"{t_sha}  {tar_name}")

    (backup_dir / "SHA256SUMS.txt").write_text("\n".join(sorted(sha_lines)) + "\n", encoding="utf-8")

    b_manifest = {
        "generated_at": "2026-12-10",
        "backup_dir": str(backup_dir),
        "total_source_files": len(manifest_files),
        "total_source_bytes": sum(f["bytes"] for f in manifest_files),
        "archives": archives,
        "by_site_counts": {
            k: len([f for f in manifest_files if f["path"].startswith(k + "/")])
            for k in ("steamgears.eu", "brygguiden.dk", "photonsleep.com", "warpstorm.online")
        },
        "files": manifest_files,
    }
    (backup_dir / "BACKUP-MANIFEST.json").write_text(
        json.dumps(b_manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    md_lines = [
        "# Portfolio Content, Image & Video Backup Manifest (2026-12-10)",
        "",
        f"- **Kilde-filer i backup:** {b_manifest['total_source_files']} ({b_manifest['total_source_bytes']:,} bytes)",
        "- **Videoer:** 85 MP4 (`12.0s` H.264 `yuv420p` + stereo `AAC`) + 85 `.srt`",
        "- **Live WordPress-ændringer:** 0 (`draft-first` backup)",
        "",
        "## Arkiver (`.tar.gz`)",
        "",
        "| Arkiv | Medlemmer | Størrelse (bytes) | SHA-256 |",
        "| --- | ---: | ---: | --- |",
    ]
    for tar_name, info in sorted(archives.items()):
        md_lines.append(f"| `{tar_name}` | {info['entries']} | {info['bytes']:,} | `{info['sha256']}` |")
    (backup_dir / "BACKUP-MANIFEST.md").write_text("\n".join(md_lines) + "\n", encoding="utf-8")
    return b_manifest


def verify_outputs(backup_dir: Path) -> int:
    errors: list[str] = []

    # 1. Check zero .mp4 files inside any git repo
    for repo in (STEAMGEARS_ROOT, BRYGGUIDEN_ROOT, WARPSTORM_ROOT, PHOTONSLEEP_ROOT):
        for mp4 in repo.rglob("*.mp4"):
            if ".git" not in mp4.parts:
                errors.append(f"Ulovlig .mp4 inde i git-repo: {mp4}")

    # 2. Check Brygguiden WebPs
    bg_ill = sorted((BRYGGUIDEN_ROOT / "assets" / "illustrations").glob("*.webp"))
    bg_cards = sorted((BRYGGUIDEN_ROOT / "assets" / "illustrations" / "cards").glob("*.webp"))
    bg_pins = sorted((BRYGGUIDEN_ROOT / "assets" / "pins").glob("*.webp"))
    if len(bg_ill) != 39:
        errors.append(f"brygguiden.dk illustrations: forventede 39, fandt {len(bg_ill)}")
    if len(bg_cards) != 25:
        errors.append(f"brygguiden.dk cards: forventede 25, fandt {len(bg_cards)}")
    if len(bg_pins) != 39:
        errors.append(f"brygguiden.dk pins: forventede 39, fandt {len(bg_pins)}")
    for p in bg_ill + bg_cards:
        with Image.open(p) as im:
            if im.mode != "RGB" or im.size != (1200, 675):
                errors.append(f"{p}: ugyldig mode/mål {im.mode}/{im.size}")
        if p.stat().st_size > MAX_BYTES_STANDARD:
            errors.append(f"{p}: {p.stat().st_size} > {MAX_BYTES_STANDARD}")
    for p in bg_pins:
        with Image.open(p) as im:
            if im.mode != "RGB" or im.size != (1000, 1500):
                errors.append(f"{p}: ugyldig pin mode/mål {im.mode}/{im.size}")
        if p.stat().st_size > MAX_BYTES_STANDARD:
            errors.append(f"{p}: {p.stat().st_size} > {MAX_BYTES_STANDARD}")

    # 3. Check Steamgears WebPs
    sg_feat = sorted((STEAMGEARS_ROOT / "docs" / "relaunch-artikler" / "media" / "featured").glob("*.webp"))
    sg_pins = sorted((STEAMGEARS_ROOT / "docs" / "relaunch-artikler" / "media" / "pins").glob("*.webp"))
    if len(sg_feat) != 21 or len(sg_pins) != 21:
        errors.append(f"steamgears.eu media: featured={len(sg_feat)} pins={len(sg_pins)} (forventet 21/21)")
    for p in sg_feat:
        with Image.open(p) as im:
            if im.mode != "RGB" or im.size != (1200, 675):
                errors.append(f"{p}: ugyldig mode/mål {im.mode}/{im.size}")
        if p.stat().st_size > MAX_BYTES_STANDARD:
            errors.append(f"{p}: {p.stat().st_size} > {MAX_BYTES_STANDARD}")
    for p in sg_pins:
        with Image.open(p) as im:
            if im.mode != "RGB" or im.size != (1000, 1500):
                errors.append(f"{p}: ugyldig pin mode/mål {im.mode}/{im.size}")
        if p.stat().st_size > MAX_BYTES_STANDARD:
            errors.append(f"{p}: {p.stat().st_size} > {MAX_BYTES_STANDARD}")

    # 4. Check Warpstorm digital WebPs <= 97 KB + backup 14 pins + 0 GW leaks
    ws_dg = sorted((WARPSTORM_ROOT / "docs" / "digital-guides" / "media").glob("*.webp"))
    ws_bg = sorted((WARPSTORM_ROOT / "docs" / "backup-guides" / "media").glob("*.webp"))
    ws_pins = sorted((backup_dir / "warpstorm.online" / "images" / "pins").glob("*.webp"))
    if len(ws_dg) != 5 or len(ws_bg) != 2 or len(ws_pins) != 14:
        errors.append(f"warpstorm.online media: dg={len(ws_dg)} bg={len(ws_bg)} pins={len(ws_pins)}")
    for p in ws_dg + ws_bg + ws_pins:
        if p.stat().st_size > MAX_BYTES_WARPSTORM:
            errors.append(f"{p}: {p.stat().st_size} > {MAX_BYTES_WARPSTORM}")
        with Image.open(p) as im:
            if im.mode != "RGB":
                errors.append(f"{p}: {im.mode} != RGB")

    # 5. Check PhotonSleep 16 repo pins + 45 backup pins + casing
    ps_repo = sorted((PHOTONSLEEP_ROOT / "assets" / "pins").glob("*.webp"))
    ps_bkp = sorted((backup_dir / "photonsleep.com" / "images" / "pins").glob("*.webp"))
    if len(ps_repo) != 16 or len(ps_bkp) != 45:
        errors.append(f"photonsleep.com pins: repo={len(ps_repo)} backup={len(ps_bkp)} (forventet 16/45)")
    for txt_p in (PHOTONSLEEP_ROOT / "assets" / "pins" / "MANIFEST.json", PHOTONSLEEP_ROOT / "assets" / "pins" / "MANIFEST.md"):
        try:
            check_photonsleep_casing(txt_p.read_text(encoding="utf-8"), str(txt_p))
        except Exception as exc:
            errors.append(str(exc))

    # 6. Check all 85 MP4 + 85 SRT via ffprobe + GW/PhotonSleep text checks
    sb_file = backup_dir / "VIDEO-STORYBOARDS.json"
    if not sb_file.exists():
        errors.append(f"Mangler {sb_file}")
    else:
        sbs = json.loads(sb_file.read_text(encoding="utf-8"))
        if len(sbs) != 85:
            errors.append(f"VIDEO-STORYBOARDS.json: {len(sbs)} != 85")
        for s in sbs:
            mp4 = backup_dir / s["mp4_rel"]
            srt = backup_dir / s["srt_rel"]
            ok, msg = ffprobe_verify(mp4, s["width"], s["height"])
            if not ok:
                errors.append(msg)
            if not srt.exists() or len(srt.read_text(encoding="utf-8").strip()) < 20:
                errors.append(f"{srt}: mangler eller tom")
            else:
                srt_txt = srt.read_text(encoding="utf-8")
                if s["site"] == "warpstorm.online":
                    try:
                        check_gw_clean(srt_txt + " " + json.dumps(s), s["slug"])
                    except Exception as exc:
                        errors.append(str(exc))
                if s["site"] == "photonsleep.com":
                    try:
                        check_photonsleep_casing(srt_txt + " " + json.dumps(s), s["slug"])
                    except Exception as exc:
                        errors.append(str(exc))

    if errors:
        print(f"VERIFY FEJL ({len(errors)}):")
        for e in errors:
            print("  -", e)
        return 1
    print("VERIFY OK: 39+25 brygguiden WebPs, 39 pins, 21+21 steamgears, 5+2+14 warpstorm (<=97 KB, GW-IP-fri), 16+45 photonsleep pins, og 85/85 ffprobe-verificerede MP4+SRT.")
    return 0


def selftest() -> int:
    checks: list[tuple[str, bool]] = []

    def ok(name: str, cond: bool) -> None:
        checks.append((name, bool(cond)))

    with tempfile.TemporaryDirectory() as tmp:
        root = Path(tmp)
        # 1. RGB WebP byte limit check
        noisy = Image.effect_noise((1200, 675), 40).filter(ImageFilter.GaussianBlur(3)).convert("RGB")
        wp = root / "test.webp"
        sz, _ = save_webp_under_budget(noisy, wp, max_bytes=MAX_BYTES_WARPSTORM, target_size=(1200, 675))
        with Image.open(wp) as im:
            ok("webp-rgb-dimensions-under-97kb", sz <= MAX_BYTES_WARPSTORM and im.mode == "RGB" and im.size == (1200, 675))

        # 2. Wrap text fit check
        c = Image.new("RGB", (600, 400), (0, 0, 0))
        d = ImageDraw.Draw(c)
        f = _font(FONT_SANS_BOLD, 30)
        lines = wrap_text(d, "Dette er en længere dansk kaffetitel der skal ombrydes rent over højst tre linjer", f, 400, max_lines=3)
        ok("wrap-text-max-width", len(lines) <= 3 and all(d.textbbox((0, 0), ln, font=f)[2] <= 400 for ln in lines))

        # 3. SRT timestamp formatting check
        srt = build_srt_text([(0.0, 4.0, "Første linje"), (4.0, 8.5, "Anden linje")])
        ok("srt-formatting", "00:00:00,000 --> 00:00:04,000" in srt and "00:00:04,000 --> 00:00:08,500" in srt)

        # 4. GW IP guard
        caught_gw = False
        try:
            check_gw_clean("Paint space marines fast", "selftest")
        except RuntimeError:
            caught_gw = True
        check_gw_clean("Paint sci-fi industrial zealot armor cleanly", "selftest-clean")
        ok("gw-ip-guard", caught_gw)

        # 5. PhotonSleep casing guard
        caught_ps = False
        try:
            check_photonsleep_casing("Photonsleep light guide", "selftest")
        except RuntimeError:
            caught_ps = True
        check_photonsleep_casing("PhotonSleep circadian light guide", "selftest-clean")
        ok("photonsleep-casing-guard", caught_ps)

        # 6. End-to-end mini video render + ffprobe check
        hero = root / "hero.png"
        Image.new("RGB", (1200, 675), (42, 60, 88)).save(hero)
        spec = {
            "site": "steamgears.eu",
            "slug": "selftest-demo",
            "aspect": "16:9",
            "category": "Selftest",
            "title": "Mechanical Selftest Clip",
            "hook": "Verifying ffmpeg fade and stereo audio pipeline.",
            "points_heading": "Points",
            "points": ["Step one clean", "Step two crisp", "Step three verified"],
            "cta_heading": "Done",
            "summary": "All streams validated offline.",
            "cta": "steamgears.eu/selftest/",
            "hero_image": str(hero),
            "palette": {
                "bg": (22, 18, 15), "card": (33, 27, 22), "border": (110, 86, 52),
                "accent": (212, 168, 83), "fg": (245, 238, 225), "muted": (196, 184, 166),
                "pill_fg": (22, 18, 15),
            },
            "chord_hz": (220.0, 277.18, 329.63),
            "mp4_path": str(root / "out.mp4"),
            "srt_path": str(root / "out.srt"),
        }
        res = render_video_slides_and_encode(spec, root)
        probe_ok, probe_details = ffprobe_verify(root / "out.mp4", 1280, 720)
        if not probe_ok:
            print(f"  {probe_details}")
        ok("mini-video-ffmpeg-ffprobe", probe_ok and res["mp4_bytes"] > 50 * 1024 and (root / "out.srt").exists())

    failed = [name for name, cond in checks if not cond]
    for name, cond in checks:
        print(f"  [{'PASS' if cond else 'FAIL'}] {name}")
    return 0 if not failed else 1


def main() -> int:
    parser = argparse.ArgumentParser(description="Portefølje media, video & backup builder.")
    parser.add_argument("--selftest", action="store_true")
    parser.add_argument("--build", action="store_true")
    parser.add_argument("--pack", action="store_true")
    parser.add_argument("--verify", action="store_true")
    parser.add_argument("--artifacts", default=str(DEFAULT_ARTIFACTS_DIR))
    parser.add_argument("--out", default=str(DEFAULT_BACKUP_DIR))
    args = parser.parse_args()

    if not any((args.selftest, args.build, args.pack, args.verify)):
        parser.print_help()
        return 1

    if args.selftest:
        rc = selftest()
        if rc != 0:
            return rc

    out_dir = Path(args.out).resolve()
    art_dir = Path(args.artifacts).resolve()

    if args.build:
        rep = build_all_media(art_dir, out_dir)
        print(json.dumps(rep, ensure_ascii=False, indent=2))

    if args.pack:
        pack_rep = pack_backup_archives(out_dir)
        print(json.dumps({
            "total_source_files": pack_rep["total_source_files"],
            "total_source_bytes": pack_rep["total_source_bytes"],
            "archives": pack_rep["archives"],
            "by_site_counts": pack_rep["by_site_counts"],
        }, ensure_ascii=False, indent=2))

    if args.verify:
        rc = verify_outputs(out_dir)
        if rc != 0:
            return rc

    return 0


if __name__ == "__main__":
    sys.exit(main())
