#!/usr/bin/env python3
"""build_social_packages.py — bygger og verificerer komplette social media-pakker til alle 4 sites og alle 13 kanaler i Steamgears Autopilot.

Dækker:
  Sites (4):
    - steamgears.eu      (engelsk, Steampunk DIY / Clockwork / Retrofuturism, Meta: afventer verifikation)
    - brygguiden.dk      (100 % dansk, kaffebrygning og udstyr, Meta Page ID: 1480369375162549 · Kaffeguiden)
    - warpstorm.online   (engelsk, miniature painting & Dune/grimdark hobby, Meta Page ID: 1492291893974085 · Warpstorm)
    - photonsleep.com    (engelsk, døgnrytme, rødt/ravfarvet lys & søvnhygiejne m. disclaimer, Meta Page ID: 1592274733962632 · PhotonSleep)

  Kanaler i Steamgears Autopilot 7.120.9 (13):
    - 11 kø-/direkte kanaler (SGAP_Publer::CHANNELS / SGAP_Direct / SGAP_YouTube):
        facebook, instagram, pinterest, threads, twitter, linkedin,
        bluesky, mastodon, telegram, youtube (private som standard), google
    - 2 supplerende distributionskanaler (SGAP_Channel_Setup / SGAP_Reddit / SGAP_RSS):
        reddit (Spor A manuel UTM + Spor B SGAP_Reddit), rss_publer (/feed/steamgears-autopilot + Publer)

Kommandoer:
    python3 tools/build_social_packages.py --build     # skriv social-packages/ og kør fuld kontrol
    python3 tools/build_social_packages.py --check     # kontrollér eksisterende filer mod alle værn
    python3 tools/build_social_packages.py --selftest  # offline værn-kontrol
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from datetime import datetime
from pathlib import Path
from typing import Any

ROOT = Path(__file__).resolve().parent.parent
OUT_DIR = ROOT / "social-packages"

sys.path.insert(0, str(ROOT / "tools"))
import load_campaign  # noqa: E402

ALL_13_CHANNELS = (
    "facebook",
    "instagram",
    "pinterest",
    "threads",
    "twitter",
    "linkedin",
    "bluesky",
    "mastodon",
    "telegram",
    "youtube",
    "google",
    "reddit",
    "rss_publer",
)

QUEUE_11_CHANNELS = load_campaign.CHANNELS

CHANNEL_META: dict[str, dict[str, Any]] = {
    "facebook": {
        "label": "Facebook Page",
        "adapter": "SGAP_Facebook (direkte) / SGAP_Publer",
        "keys": ["facebook_page_id", "facebook_access_token"],
        "limits": "Op til 63.206 tegn · dedikeret linkfelt · ingen stille-timer 23–07",
    },
    "instagram": {
        "label": "Instagram Professional",
        "adapter": "SGAP_Instagram + SGAP_IG_Image (direkte) / SGAP_Publer",
        "keys": ["instagram_user_id", "instagram_access_token"],
        "limits": "Op til 2.200 tegn · maks. 30 hashtags · kræver billede (>= 320 px, ratio 0,8–1,91)",
    },
    "pinterest": {
        "label": "Pinterest Business",
        "adapter": "SGAP_Pinterest (direkte) / SGAP_Publer",
        "keys": [
            "pinterest_client_id",
            "pinterest_client_secret",
            "pinterest_access_token",
            "pinterest_refresh_token",
            "pinterest_board_id",
        ],
        "limits": "Titel <= 100 tegn · beskrivelse <= 500 tegn · kræver billede + board",
    },
    "threads": {
        "label": "Threads",
        "adapter": "SGAP_Threads (direkte) / SGAP_Publer",
        "keys": ["threads_user_id", "threads_access_token"],
        "limits": "500 tegn inkl. link+2 · præcis maks. 1 hashtag (SGAP_Preflight::HASHTAGS)",
    },
    "twitter": {
        "label": "X / Twitter",
        "adapter": "SGAP_Twitter (direkte) / SGAP_Publer",
        "keys": ["twitter_username", "twitter_access_token"],
        "limits": "280 tegn total · 255 tegn tekstbudget efter 25 tegn reserveret til link",
    },
    "linkedin": {
        "label": "LinkedIn",
        "adapter": "SGAP_LinkedIn (direkte) / SGAP_Publer",
        "keys": ["linkedin_author_urn", "linkedin_access_token"],
        "limits": "Op til 3.000 tegn · artikelkort med eget linkfelt",
    },
    "bluesky": {
        "label": "Bluesky",
        "adapter": "SGAP_Bluesky (direkte) / SGAP_Publer",
        "keys": ["bluesky_handle", "bluesky_app_password"],
        "limits": "300 tegn inkl. link+2 · rich-text link-facet",
    },
    "mastodon": {
        "label": "Mastodon",
        "adapter": "SGAP_Mastodon (direkte) / SGAP_Publer",
        "keys": ["mastodon_instance", "mastodon_token"],
        "limits": "500 tegn inkl. link+2 · instansspecifikt write:statuses-token",
    },
    "telegram": {
        "label": "Telegram-kanal",
        "adapter": "SGAP_Telegram (direkte) / SGAP_Publer",
        "keys": ["telegram_bot_token", "telegram_chat_id"],
        "limits": "4.096 tegn inkl. link+2 · BotFather-token + kanal/gruppe chat-ID",
    },
    "youtube": {
        "label": "YouTube (Shorts & Video)",
        "adapter": "SGAP_YouTube (OAuth2 direkte, private default) / SGAP_Publer",
        "keys": ["youtube_client_id", "youtube_client_secret", "youtube_refresh_token"],
        "limits": "Titel <= 100 tegn · beskrivelse <= 5.000 tegn · starter ALTID som privacy='private'",
    },
    "google": {
        "label": "Google Business Profile",
        "adapter": "SGAP_Publer (provider 'google') + SGAP_Preflight",
        "keys": ["publer_api_key", "publer_workspace_id"],
        "limits": "1.500 tegn inkl. link+2 · udgives via Publer-arbejdsrum",
    },
    "reddit": {
        "label": "Reddit & Forum",
        "adapter": "SGAP_Reddit + SGAP_Forum (Spor A manuel UTM / Spor B script-app)",
        "keys": [
            "reddit_client_id",
            "reddit_client_secret",
            "reddit_username",
            "reddit_password",
            "reddit_refresh_token",
        ],
        "limits": "Maks. 2 link-posts/døgn, 90 min interval · Spor A bruger manuel UTM uden API-nøgle",
    },
    "rss_publer": {
        "label": "RSS-feed & Publer-bro",
        "adapter": "SGAP_RSS (/feed/steamgears-autopilot) + SGAP_Publer",
        "keys": ["publer_api_key", "publer_workspace_id"],
        "limits": "Automatisk RSS-fallback; sluk Publer-auto pr. kanal før *_direct sættes til 'yes'",
    },
}


SITES: dict[str, dict[str, Any]] = {
    "steamgears.eu": {
        "site_name": "Steamgears Workshop",
        "editorial": "Steamgears Workshop Editorial",
        "language": "en",
        "campaign": "steamgears_social_2027q1",
        "meta_page_id": "",
        "meta_page_name": "Steamgears",
        "meta_status": "Afventer Meta-verifikation (intet Page-token endnu)",
        "handle_base": "steamgears",
        "rss_feed": "https://steamgears.eu/feed/steamgears-autopilot",
        "youtube_callback": "https://steamgears.eu/wp-admin/admin-post.php?action=sgap_youtube_oauth",
        "pinterest_boards": [
            "Steampunk",
            "Steampunk Clockwork & Mechanical Kits",
            "Dieselpunk gear",
        ],
        "compliance_note": "100 % engelsk · kun EUR/DIY-guides · 0 DKK/kr. · 0 /shop/-links",
        "bios": {
            "short": "Hands-on steampunk DIY builds, clockwork mechanics, brass props & retrofuturism guides.",
            "long": "Practical steampunk workshop guides: EVA foam & leather builds, Edison pipe lamps, planetary orreries, clockwork history, and retrofuturism explainers.",
        },
        "waves": [
            {
                "date_a": "2027-01-05",
                "date_b": "2027-01-06",
                "board": "Steampunk",
                "url": "https://steamgears.eu/how-to-make-steampunk-goggles/",
                "img": "https://steamgears.eu/wp-content/uploads/2026/11/how-to-make-steampunk-goggles-handmade-brass-finished-goggles.jpg",
                "alt": "Handmade brass-finished steampunk goggles with riveted leather strap on a workbench",
                "topic": "Steampunk Goggles Scratch Build",
                "posts": {
                    "facebook": (
                        "How to Make Steampunk Goggles from Scratch",
                        "Want goggles that look like workshop-aged brass instead of shiny costume plastic? Our step-by-step build covers template sizing, beveled EVA rings, rivet spacing, tinted lens inserts, and a two-layer metallic dry-brush patina you can finish in one afternoon.",
                    ),
                    "instagram": (
                        "Scratch-Built Brass-Look Steampunk Goggles",
                        "Skip flimsy costume plastic and build steampunk goggles that actually sit comfortably on a hat brim or leather brow strap. We break down ring templates, clean 45-degree foam bevels, faux hex rivets, safe polycarbonate lenses, and antique Rub 'n Buff layering for realistic workshop wear.\n\n#steampunk #steampunkdiy #cosplayprops #evafoam #makersgonnamake #propbuilding",
                    ),
                    "pinterest": (
                        "How to Make Steampunk Goggles from Scratch (Beginner DIY)",
                        "Step-by-step tutorial for crafting brass-finished steampunk goggles with templates, EVA foam rings, faux rivets, and antique metallic patina.",
                    ),
                    "threads": (
                        "DIY Steampunk Goggles Patina Tip",
                        "The fastest way to make foam steampunk goggles read like real aged brass: seal with black Plasti Dip first, then dry-brush warm gold only on raised edges #steampunk",
                    ),
                    "twitter": (
                        "Build Brass-Look Steampunk Goggles",
                        "Flat gold paint makes DIY props look like toys. Seal foam rings in matte black first, dry-brush antique brass on the bevels, and leave oil-dark recesses around every rivet.",
                    ),
                    "linkedin": (
                        "Material Finishing Techniques: Turning Low-Cost Foam into Aged Brass Props",
                        "Great prop craftsmanship comes down to surface prep and edge geometry rather than expensive raw brass. In this beginner-friendly workshop guide, we document cutting templates, lens retention, strap hardware, and layered metallic weathering for durable steampunk goggles.",
                    ),
                    "bluesky": (
                        "Scratch-Built Steampunk Goggles Guide",
                        "New workshop tutorial: template measurements, clean bevel cuts, safe lens rings, and layered brass weathering for scratch-built steampunk goggles.",
                    ),
                    "mastodon": (
                        "Workshop Guide: Scratch-Built Steampunk Goggles",
                        "For makers and cosplayers building props without a metal lathe: here is our complete pattern-to-patina guide for crafting lightweight brass-look steampunk goggles with realistic rivet wear. #Steampunk #DIY #Cosplay",
                    ),
                    "telegram": (
                        "New Workshop Guide: Scratch-Built Steampunk Goggles",
                        "Full bench breakdown now live on Steamgears: ring sizing, foam beveling, strap hardware, safe polycarbonate lens fitting, and two-tone antique brass weathering.",
                    ),
                    "youtube": (
                        "Make Brass-Look Steampunk Goggles in One Afternoon #Shorts",
                        "60-second workshop breakdown of cutting EVA goggle cups, setting faux rivets, sealing in matte black, and dry-brushing antique brass highlights. Full measurements and printable checklist in the linked guide.",
                    ),
                    "google": (
                        "Beginner Guide: Handmade Steampunk Goggles",
                        "Learn how to build durable, brass-finished steampunk goggles at home using simple hand tools, foam rings, leather straps, and layered metallic wax.",
                    ),
                },
            },
            {
                "date_a": "2027-01-08",
                "date_b": "2027-01-09",
                "board": "Steampunk",
                "url": "https://steamgears.eu/steampunk-lamp-diy/",
                "img": "https://steamgears.eu/wp-content/uploads/2026/12/steampunk-lamp-diy.webp",
                "alt": "Industrial pipe desk lamp with warm Edison filament bulb and brass valve switch",
                "topic": "Industrial Pipe & Edison Bulb Desk Lamp",
                "posts": {
                    "facebook": (
                        "Steampunk Pipe Lamp DIY With an Edison Bulb",
                        "Black malleable iron pipe fittings make a rock-solid desk lamp, provided you degrease the factory oil coating and add proper cord strain relief. Here is our complete parts list, wiring path, dimmer choice, and brass-accent finishing workflow.",
                    ),
                    "instagram": (
                        "Build an Industrial Edison Bulb Pipe Lamp",
                        "Factory pipe fittings arrive coated in dark machine oil—degrease them thoroughly before assembly or your clear coat will peel within weeks. Our desk lamp build walks through half-inch tees, flange stability, cord relief bushings, warm LED filament bulbs, and brass valve accents.\n\n#steampunkdecor #pipelamp #edisonbulb #industrialdiy #lightingdesign #workshopbuild",
                    ),
                    "pinterest": (
                        "Steampunk Pipe Lamp DIY: Build an Edison Bulb Desk Light",
                        "Complete parts list, degreasing steps, safe cord strain relief, and warm LED Edison bulb pairing for a sturdy industrial pipe desk lamp.",
                    ),
                    "threads": (
                        "Pipe Lamp DIY Mistake to Avoid",
                        "Never thread lamp wire straight through raw iron pipe nipples without a smooth bushing at both ends—sharp internal burrs chew insulation fast #diy",
                    ),
                    "twitter": (
                        "Safe Wiring for DIY Pipe Lamps",
                        "Building an Edison-bulb pipe lamp? De-burr every nipple interior, degrease the mill oil in warm dish soap, and fit strain-relief bushings before pulling cloth-covered cord.",
                    ),
                    "linkedin": (
                        "Functional Industrial Design: Safe Cord Routing in DIY Pipe Luminaires",
                        "Repurposing standard threaded iron fittings into desk lighting is a classic weekend fabrication project, but mechanical burr removal and strain relief matter most. Our guide covers fitting selection, base weight distribution, and low-heat LED filament bulbs.",
                    ),
                    "bluesky": (
                        "DIY Steampunk Edison Pipe Lamp",
                        "Degreasing mill oil, de-burring internal threads, and adding proper strain relief: step-by-step guide to building an industrial Edison desk lamp.",
                    ),
                    "mastodon": (
                        "Weekend Bench Project: Edison Pipe Desk Lamp",
                        "Put together a heavy iron-and-brass desk lamp without mystery wiring shortcuts. Covers fitting layout, internal thread de-burring, cloth cord routing, and warm low-wattage LED filament bulbs. #DIY #Steampunk #HomeWorkshop",
                    ),
                    "telegram": (
                        "Steampunk Pipe Lamp Build Guide",
                        "Step-by-step parts list and safety checklist for building a flanged iron-and-brass desk lamp with warm LED Edison filament lighting.",
                    ),
                    "youtube": (
                        "3 Rules for a Safe DIY Steampunk Pipe Lamp #Shorts",
                        "Before you thread cloth lamp cord through iron fittings: degrease the factory oil, file internal thread burrs, and lock a strain-relief bushing into the base flange.",
                    ),
                    "google": (
                        "Steampunk Pipe Lamp DIY Tutorial",
                        "Step-by-step workshop instructions for assembling, degreasing, and wiring a stable industrial desk lamp with brass accents and a warm filament bulb.",
                    ),
                },
            },
            {
                "date_a": "2027-01-12",
                "date_b": "2027-01-13",
                "board": "Steampunk Clockwork & Mechanical Kits",
                "url": "https://steamgears.eu/what-is-an-orrery/",
                "img": "https://steamgears.eu/wp-content/uploads/2026/12/what-is-an-orrery.webp",
                "alt": "Brass clockwork planetary orrery showing geared orbital arms around a central sun",
                "topic": "What Is an Orrery? Clockwork Solar System",
                "posts": {
                    "facebook": (
                        "What Is an Orrery? Inside the Clockwork Solar System",
                        "Long before digital planetariums, 18th-century clockmakers calculated tooth counts to make brass planets orbit a central sun at true relative speeds. Discover how George Graham, John Rowley, and modern wooden or brass gear kits recreate celestial mechanics on a desk.",
                    ),
                    "instagram": (
                        "Inside the Clockwork Solar System: How Orreries Work",
                        "An orrery is pure gear-train storytelling: concentric brass tubes driven by precise tooth ratios so Mercury races while Saturn creeps across the dial. Learn the history from 1704 London clockmakers to modern mechanical kits you can assemble at home.\n\n#orrery #clockwork #horology #steampunkstyle #mechanicalengineering #darkacademia",
                    ),
                    "pinterest": (
                        "What Is an Orrery? The Clockwork Solar System Explained",
                        "Explore how brass gear trains and concentric shafts model planetary orbits, eclipses, and moon phases—from 18th-century clockmakers to modern kits.",
                    ),
                    "threads": (
                        "How Clockmakers Modeled Planetary Orbits",
                        "An 18th-century orrery stacks hollow brass tubes inside one another so six planets can spin around the same central shaft at different gear ratios #horology",
                    ),
                    "twitter": (
                        "How a Brass Orrery Tracks Orbit Ratios",
                        "How do six planets orbit one central brass post at different speeds? Concentric nested sleeves, each driven by its own calculated gear train underneath the zodiac plate.",
                    ),
                    "linkedin": (
                        "Mechanical Computing History: Gear Ratios Inside 18th-Century Orreries",
                        "Before electronic simulation, horologists used compound gear trains and nested concentric arbors to demonstrate Keplerian orbital periods on a tabletop. Here is a clear breakdown of how classical and modern mechanical orreries work.",
                    ),
                    "bluesky": (
                        "What Is an Orrery? Clockwork Astronomy",
                        "Concentric brass sleeves and compound gear ratios: how 18th-century clockmakers built working tabletop models of the solar system.",
                    ),
                    "mastodon": (
                        "Horology & Astronomy: How Mechanical Orreries Work",
                        "A deep dive into the nested shafts, tooth-count approximations, and Enlightenment history behind mechanical solar system models—plus what to look for in modern build kits. #Horology #Astronomy #Clockwork",
                    ),
                    "telegram": (
                        "Explainer: What Is a Clockwork Orrery?",
                        "From 1704 clockmaker George Graham to modern tabletop gear kits—see how nested concentric shafts turn simple hand cranks into accurate orbital motion.",
                    ),
                    "youtube": (
                        "How a Clockwork Orrery Moves Every Planet at Once #Shorts",
                        "Look underneath the engraved zodiac plate of an orrery to see how nested brass tubes and stepped gear ratios keep inner planets fast and outer planets slow.",
                    ),
                    "google": (
                        "What Is an Orrery? Clockwork Astronomy Guide",
                        "Read our illustrated guide to mechanical solar system models, concentric gear trains, horological history, and modern tabletop assembly kits.",
                    ),
                },
            },
        ],
        "reddit": [
            {
                "board": "workshop-builds",
                "subreddit": "r/steampunk",
                "title": "Scratch-building foam steampunk goggles: matte-black basecoat vs. bare primer under brass wax",
                "destination_url": "https://steamgears.eu/how-to-make-steampunk-goggles/",
                "utm_url": "https://steamgears.eu/how-to-make-steampunk-goggles/?utm_source=reddit&utm_medium=forum&utm_campaign=workshop-builds",
                "discussion_starter": "Put together a full bench breakdown on beveling 5mm EVA rings and layering metallic wax so rivets keep dark recesses. Curious whether folks here prefer Rub 'n Buff Grecian Gold or acrylic bronze over black Plasti Dip?",
            },
            {
                "board": "props-and-costume",
                "subreddit": "r/Props",
                "title": "Cardboard + craft foam steampunk goggles pattern notes for first-time builders",
                "destination_url": "https://steamgears.eu/cardboard-foam-steampunk-goggles/",
                "utm_url": "https://steamgears.eu/cardboard-foam-steampunk-goggles/?utm_source=reddit&utm_medium=forum&utm_campaign=props-and-costume",
                "discussion_starter": "Documented a low-cost classroom/beginner version using cereal-box gussets and 2mm foam skins without heat-gun warping. Feedback welcome on lens ring retention tricks.",
            },
            {
                "board": "home-workshop",
                "subreddit": "r/DIY",
                "title": "Degreasing malleable iron fittings and adding strain relief on an Edison pipe desk lamp",
                "destination_url": "https://steamgears.eu/steampunk-lamp-diy/",
                "utm_url": "https://steamgears.eu/steampunk-lamp-diy/?utm_source=reddit&utm_medium=forum&utm_campaign=home-workshop",
                "discussion_starter": "Shared our parts checklist for a half-inch iron pipe lamp—especially de-burring internal threads and fitting cord bushings so cloth wire never rubs raw steel.",
            },
            {
                "board": "clockwork-history",
                "subreddit": "r/RetroFuturism",
                "title": "What defines retrofuturism across Victorian, streamlined Deco, and atomic-age design?",
                "destination_url": "https://steamgears.eu/what-is-retrofuturism/",
                "utm_url": "https://steamgears.eu/what-is-retrofuturism/?utm_source=reddit&utm_medium=forum&utm_campaign=clockwork-history",
                "discussion_starter": "Wrote an illustrated overview comparing how 1890s airship illustrators, 1930s streamline designers, and 1950s atomic optimists each pictured tomorrow.",
            },
            {
                "board": "leather-and-brass",
                "subreddit": "r/Leathercraft",
                "title": "Gear-topped leather wrist bracer: rivet backing washers so thin decorative gears don't snag sleeves",
                "destination_url": "https://steamgears.eu/steampunk-leather-bracer-build-a-gear-topped-wrist-cuff/",
                "utm_url": "https://steamgears.eu/steampunk-leather-bracer-build-a-gear-topped-wrist-cuff/?utm_source=reddit&utm_medium=forum&utm_campaign=leather-and-brass",
                "discussion_starter": "Sharing our cuff template and hardware layout for mounting watch gears flush against veg-tan leather using double-cap rivets.",
            },
        ],
        "shorts": [
            {
                "title": "Make Brass-Look Steampunk Goggles in One Afternoon #Shorts",
                "url": "https://steamgears.eu/how-to-make-steampunk-goggles/",
                "hook_0_5s": "Stop painting foam props straight gold—here is why they look like plastic.",
                "body_5_48s": "Cut two beveled 5mm EVA rings, press faux hex rivets along the seam, and seal everything in matte black first. Once dry, sweep a nearly dry brush of antique brass across only the raised edges so dark shadow stays around every rivet.",
                "cta_48_60s": "Grab the full measurements and lens template on Steamgears.eu—link in description.",
                "tags": ["steampunk", "cosplayprops", "evafoam", "diycrafts", "propbuilding"],
            },
            {
                "title": "3 Rules for a Safe DIY Steampunk Pipe Lamp #Shorts",
                "url": "https://steamgears.eu/steampunk-lamp-diy/",
                "hook_0_5s": "Raw hardware-store iron pipe will ruin both your clear coat and your lamp cord if you skip prep.",
                "body_5_48s": "Rule one: scrub off the black factory mill oil in warm degreaser. Rule two: file sharp internal burrs inside every threaded nipple. Rule three: lock a smooth strain-relief bushing into the base before wiring an LED filament bulb.",
                "cta_48_60s": "Full fitting list and wiring diagram at Steamgears.eu.",
                "tags": ["pipelamp", "steampunkdecor", "diyhomedecor", "edisonbulb", "workshop"],
            },
            {
                "title": "How a Clockwork Orrery Moves Every Planet at Once #Shorts",
                "url": "https://steamgears.eu/what-is-an-orrery/",
                "hook_0_5s": "How did 1704 clockmakers make six brass planets orbit one post at totally different speeds?",
                "body_5_48s": "They nested hollow concentric brass tubes one inside another like a telescope. Hidden beneath the engraved zodiac plate, each sleeve meshes with its own stepped gear ratio so Mercury flies while outer planets crawl.",
                "cta_48_60s": "Read the full clockwork astronomy guide on Steamgears.eu.",
                "tags": ["orrery", "clockwork", "horology", "astronomy", "steampunk"],
            },
        ],
    },
    "brygguiden.dk": {
        "site_name": "Brygguiden",
        "editorial": "Kaffeguiden Redaktionen",
        "language": "da",
        "campaign": "brygguiden_social_2027q1",
        "meta_page_id": "1480369375162549",
        "meta_page_name": "Kaffeguiden",
        "meta_status": "Verificeret Graph-side-ID (1480369375162549) — klar til --save-page-token / --push-wp",
        "handle_base": "brygguiden",
        "rss_feed": "https://brygguiden.dk/feed/steamgears-autopilot",
        "youtube_callback": "https://brygguiden.dk/wp-admin/admin-post.php?action=sgap_youtube_oauth",
        "pinterest_boards": [
            "Espresso & Hjemmebarista",
            "Kaffebønner & Bryggemetoder",
            "Rengøring & Vedligehold af Kaffeudstyr",
        ],
        "compliance_note": "100 % dansk sprog · kun kaffebrygning og udstyr · klar affiliate-transparens",
        "bios": {
            "short": "Danske guides til bedre kaffe hjemme: espresso, pour-over, kværne, bønner og vedligehold.",
            "long": "Praktiske, danske kaffeguides uden snobberi: lær at ramme formalingsgrad, bryggetid, vandkvalitet, mælkeskum og rengøring af dit kaffeudstyr derhjemme.",
        },
        "waves": [
            {
                "date_a": "2027-01-05",
                "date_b": "2027-01-06",
                "board": "Espresso & Hjemmebarista",
                "url": "https://brygguiden.dk/ristretto-espresso-lungo/",
                "img": "https://brygguiden.dk/wp-content/uploads/2026/12/espresso-typer-illustration-ai.png",
                "alt": "Illustration af ristretto, espresso og lungo brygget i tre glas med forskelligt bryggeforhold",
                "topic": "Ristretto, espresso og lungo",
                "posts": {
                    "facebook": (
                        "Ristretto, espresso og lungo: tre skud fra samme kværn",
                        "Forskellen ligger ikke bare i vandmængden på koppen, men i hvad der trækkes ud af bønnen undervejs: syre og frugt kommer først, sødme i midten og tør bitterhed til sidst. Se de præcise gram-forhold (1:1,5, 1:2 og 1:3) og hvordan du justerer kværnen.",
                    ),
                    "instagram": (
                        "Ristretto vs. espresso vs. lungo i gram og sekunder",
                        "Bruger du bare lungo-knappen uden at ændre formalingsgraden, trækker du tørre bitterstoffer ud af den samme puck. Her er tommelfingerreglen med 18 gram kaffe i kurven: ristretto omkring 27 g ud, klassisk espresso omkring 36 g ud, og lungo omkring 50–54 g med lidt grovere kværn.\n\n#kaffe #espresso #hjemmebarista #brygguiden #kaffebønner #kaffetid",
                    ),
                    "pinterest": (
                        "Ristretto, espresso og lungo: forskellen i gram og smag",
                        "Lær bryggeforholdene 1:1,5, 1:2 og 1:3 at kende, og se hvordan du indstiller kværnen til ristretto, klassisk espresso og lungo derhjemme.",
                    ),
                    "threads": (
                        "Derfor smager en lang espresso ofte bittert",
                        "En god lungo kræver en anelse grovere formaling end en almindelig espresso—ellers overekstraherer det sidste vand pucken #kaffe",
                    ),
                    "twitter": (
                        "Ristretto, espresso og lungo på vægten",
                        "Med 18 g i filterkurven: ristretto stopper ved ca. 27 g for tæt mundfylde, espresso ved 36 g for balance, og lungo ved 50+ g med et hak grovere kværn.",
                    ),
                    "linkedin": (
                        "Præcision ved kaffemaskinen: Hvorfor bryggeforhold slår øjemål i koppen",
                        "Små udsving i ekstraktion ændrer kaffen markant. Når man måler input og output i gram frem for sekunder alene, bliver forskellen mellem ristretto (1:1,5), espresso (1:2) og lungo (1:3) helt forudsigelig—også på en travl morgen.",
                    ),
                    "bluesky": (
                        "Ristretto, espresso og lungo forklaret",
                        "Syre først, sødme i midten, bitterhed sidst: sådan bruger du bryggeforhold på vægten til at ramme ristretto, espresso og lungo.",
                    ),
                    "mastodon": (
                        "Hjemmebarista-guide: Ristretto, espresso og lungo",
                        " Samme bønne og samme kurv kan give tre vidt forskellige kopper. Vi gennemgår ekstraktionsfaserne, forholdet på kaffevægten og hvornår kværnen skal justeres. #Kaffe #Espresso #Hjemmebarista",
                    ),
                    "telegram": (
                        "Ny kaffeguide: Ristretto, espresso og lungo",
                        "Se de konkrete bryggeforhold på vægten (1:1,5 · 1:2 · 1:3), smagsforskellen i koppen og hvordan du undgår en tynd eller bitter lungo.",
                    ),
                    "youtube": (
                        "Ristretto, espresso og lungo på 60 sekunder #Shorts",
                        "Kort dansk gennemgang af forskellen på 1:1,5 ristretto, 1:2 espresso og 1:3 lungo målt på kaffevægten—og hvorfor lungo kræver lidt grovere formaling.",
                    ),
                    "google": (
                        "Forskellen på ristretto, espresso og lungo",
                        "Læs vores danske trin-for-trin guide til bryggeforhold, ekstraktionstid og kværnindstilling på hjemme-espressomaskinen.",
                    ),
                },
            },
            {
                "date_a": "2027-01-08",
                "date_b": "2027-01-09",
                "board": "Kaffebønner & Bryggemetoder",
                "url": "https://brygguiden.dk/ristedato-kaffe/",
                "img": "https://brygguiden.dk/wp-content/uploads/2026/12/ristedato-illustration-ai.png",
                "alt": "Kaffepose med tydelig ristedato ved siden af friskkværnede hele kaffebønner",
                "topic": "Ristedato på kaffebønner",
                "posts": {
                    "facebook": (
                        "Ristedato på kaffe: sådan rammer du bønnernes bedste vindue",
                        "Står der kun 'bedst før' 18 måneder ude i fremtiden på posen, gætter du i blinde. Friskristede bønner skal faktisk hvile et par dage for at slippe kuldioxid og topper typisk mellem dag 7 og uge 5 efter ristning.",
                    ),
                    "instagram": (
                        "Kig efter ristedato — ikke kun bedst før-dato",
                        "Helt nyristede bønner direkte fra tromlen bruser voldsomt af CO2 og kan smage uroligt de første dage. Til filterkaffe åbner aromaen sig ofte smukkest fra dag 5–7, mens espresso som regel bliver langt mere stabil i løbet fra dag 10–14.\n\n#kaffebønner #ristedato #specialkaffe #filterkaffe #espressokaffe #brygguiden",
                    ),
                    "pinterest": (
                        "Ristedato på kaffe: hvornår smager hele bønner bedst?",
                        "Forstå forskellen på ristedato og bedst før, hviletid til afgasning af CO2, og hvornår bønner topper til både filterkaffe og espresso.",
                    ),
                    "threads": (
                        "Kan kaffebønner være for friske?",
                        "Ja—de første 4–7 dage efter ristning holder bønnerne på så meget CO2, at vandet har svært ved at trække jævn sødme ud #kaffebønner",
                    ),
                    "twitter": (
                        "Derfor betyder ristedato alt på kaffeposen",
                        "En 'bedst før'-dato et år frem siger intet om friskhed. Gå efter poser med trykt ristedato: filterkaffe topper fra dag 5–30, espresso fra dag 10–35.",
                    ),
                    "linkedin": (
                        "Kvalitet i hverdagsrutinen: Hvorfor ristedato fortæller mere end udløbsdato",
                        "Kaffe bliver ikke farlig af at ligge på hylden, men de flygtige aromastoffer fordamper støt efter få uger. Her gennemgår vi afgasning, opbevaring i pose med envejsventil og det optimale smagsvindue.",
                    ),
                    "bluesky": (
                        "Ristedato på kaffe: det optimale vindue",
                        "Hvorfor helt nyristede bønner skal hvile et par dage, og hvordan du aflæser ristedato frem for en lang bedst før-dato.",
                    ),
                    "mastodon": (
                        "Sådan finder du friskere bønner med ristedato",
                        "Afgasning af CO2, envejsventiler og forskellen på hviletid til pour-over og espresso—her er vores danske guide til ristedato på kaffe. #Kaffe #Filterkaffe",
                    ),
                    "telegram": (
                        "Guide: Sådan bruger du ristedato på kaffeposen",
                        "Lær hvor længe nyristede bønner bør hvile til filter og espresso, og hvordan du holder aromaen tæt uden ilt og sollys.",
                    ),
                    "youtube": (
                        "Ristedato vs. bedst før på kaffebønner #Shorts",
                        "På 60 sekunder: hvorfor kaffe de første dage efter ristning skal afgasse CO2, og hvordan du finder det bedste smagsvindue til filter og espresso.",
                    ),
                    "google": (
                        "Guide til ristedato og friskhed på kaffe",
                        "Se hvornår hele kaffebønner smager bedst efter ristning, og hvordan du opbevarer posen rigtigt derhjemme.",
                    ),
                },
            },
            {
                "date_a": "2027-01-12",
                "date_b": "2027-01-13",
                "board": "Rengøring & Vedligehold af Kaffeudstyr",
                "url": "https://brygguiden.dk/rengoering-af-maelkeskummer/",
                "img": "https://brygguiden.dk/wp-content/uploads/2026/12/rengoer-maelkeskummer-illustration-ai.png",
                "alt": "Rengøring af dampdyse på espressomaskine med fugtig mikrofiberklud efter mælkeskumning",
                "topic": "Rengøring af mælkeskummer og dampdyse",
                "posts": {
                    "facebook": (
                        "Sådan rengør du mælkeskummer og dampdyse uden brændt mælk",
                        "Mælkeproteiner brænder sig fast på få sekunder, hvis dampdysen får lov at køle ned uden aftørring og et kort pust damp. Følg vores hurtige hverdagsrutine og ugentlige iblødsætning til både dampdyse og automatisk mælkeskummer.",
                    ),
                    "instagram": (
                        "10 sekunders vane der redder din dampdyse hver gang",
                        "Hav altid en fugtig klud klar, før du overhovedet tænder for dampen. Tør røret af straks kanden fjernes, blæs et kort pust damp ud gennem dysen, og skru spidsen af til et mælkerens-bad én gang om ugen.\n\n#mælkeskum #latteart #kaffeudstyr #espressomaskine #rengøring #brygguiden",
                    ),
                    "pinterest": (
                        "Rengøring af mælkeskummer og dampdyse: trin for trin",
                        "Undgå tilstoppede dysehuller og sur mælkesmag med den hurtige 10-sekunders rutine efter hver kop og grundig ugentlig rens.",
                    ),
                    "threads": (
                        "Vigtigste vane efter mælkeskumning",
                        "Blæs altid et sekunds damp ud efter aftørring—ellers suges varm mælk op i damprøret, når trykket falder #hjemmebarista",
                    ),
                    "twitter": (
                        "Hold dampdysen fri for fastbrændt mælk",
                        "Fugtig klud FØR du skummer, aftørring i samme sekund kanden tages væk, og et kort pust damp til sidst. Så stopper dysehullerne aldrig til.",
                    ),
                    "linkedin": (
                        "Vedligehold af kaffeudstyr: Små vaner der forlænger maskinens levetid",
                        "På både kontorets og hjemmets kaffemaskine skyldes dårligt mælkeskum næsten altid indtørrede mælkerester i dyse eller slange. Her er en enkel daglig og ugentlig rutine, der holder hygiejne og skumkvalitet i top.",
                    ),
                    "bluesky": (
                        "Rengøring af mælkeskummer og dampdyse",
                        "Sådan undgår du tilstoppede dysehuller og fastbrændt mælk på både manuel dampdyse og elektrisk mælkeskummer.",
                    ),
                    "mastodon": (
                        "Vedligehold: Ren dampdyse og bedre mikroskum",
                        "Svagt damptryk skyldes ofte mælkerester inde i dysespidsen. Her gennemgår vi både den hurtige hverdagsrutine og ugentlig rens af slanger og piskeris. #Kaffe #Vedligehold",
                    ),
                    "telegram": (
                        "Trin-for-trin: Rengøring af mælkeskummer og dampdyse",
                        "Hold damptrykket stærkt og smagen ren med den hurtige rutine efter hver kop samt ugentlig rens af dysehuller og piskeris.",
                    ),
                    "youtube": (
                        "Red din dampdyse på 10 sekunder efter hver latte #Shorts",
                        "Se den hurtige rækkefølge professionelle baristaer bruger ved dampdysen, så mælkerester aldrig suges baglæns op i røret.",
                    ),
                    "google": (
                        "Sådan rengør du mælkeskummer og dampdyse",
                        "Praktisk dansk guide til daglig aftørring, udblæsning og grundig rens af dampdyse samt automatisk mælkeskummer.",
                    ),
                },
            },
        ],
        "reddit": [
            {
                "board": "espresso-dk",
                "subreddit": "r/Denmark",
                "title": "Hjemmebarista-spørgsmål: Hvilket bryggeforhold rammer I oftest på danske mellemristede espressobønner?",
                "destination_url": "https://brygguiden.dk/ristretto-espresso-lungo/",
                "utm_url": "https://brygguiden.dk/ristretto-espresso-lungo/?utm_source=reddit&utm_medium=forum&utm_campaign=espresso-dk",
                "discussion_starter": "Vi har samlet en oversigt over 1:1,5 ristretto, 1:2 espresso og 1:3 lungo målt på vægt i stedet for kop-volumen. Hvad fungerer bedst på jeres bønner derhjemme?",
            },
            {
                "board": "boenner-friskhed",
                "subreddit": "r/espresso",
                "title": "Resting window notes (Danish guide): filter day 5–30 vs. espresso day 10–35 after roast date",
                "destination_url": "https://brygguiden.dk/ristedato-kaffe/",
                "utm_url": "https://brygguiden.dk/ristedato-kaffe/?utm_source=reddit&utm_medium=forum&utm_campaign=boenner-friskhed",
                "discussion_starter": "Skrev en praktisk dansk gennemgang til begyndere, der køber supermarkedskaffe uden ristedato og undrer sig over tynd crema eller urolig blooming.",
            },
            {
                "board": "udstyr-vedligehold",
                "subreddit": "r/coffee",
                "title": "Citronsyre vs. dedikeret afkalker til almindelige filterkaffemaskiner i hårdt dansk kalkvand",
                "destination_url": "https://brygguiden.dk/afkalkning-kaffemaskine-med-citronsyre/",
                "utm_url": "https://brygguiden.dk/afkalkning-kaffemaskine-med-citronsyre/?utm_source=reddit&utm_medium=forum&utm_campaign=udstyr-vedligehold",
                "discussion_starter": " Gennemgang af blandingsforhold, hviletid og grundig gennemskylning i områder med meget hårdt postevand—uden eddikelugt i de næste ti kander.",
            },
            {
                "board": "maelk-og-skum",
                "subreddit": "r/barista",
                "title": "Cortado, flat white og cappuccino forklaret uden kaffebar-forvirring (dansk oversigt)",
                "destination_url": "https://brygguiden.dk/cortado-flat-white-cappuccino/",
                "utm_url": "https://brygguiden.dk/cortado-flat-white-cappuccino/?utm_source=reddit&utm_medium=forum&utm_campaign=maelk-og-skum",
                "discussion_starter": "Kort visuel sammenligning af mælkemængde, skumtykkelse og kopstørrelse til danske hjemmebryggere.",
            },
            {
                "board": "smagstraening",
                "subreddit": "r/pourover",
                "title": "Sådan bruger begyndere kaffens smagshjul uden at gå i stå ved syre vs. bitterhed",
                "destination_url": "https://brygguiden.dk/smagshjulet-for-kaffe/",
                "utm_url": "https://brygguiden.dk/smagshjulet-for-kaffe/?utm_source=reddit&utm_medium=forum&utm_campaign=smagstraening",
                "discussion_starter": "En enkel måde at starte indefra på smagshjulet (frugt, nød, karamel) ved sammenligning af to kopper side om side.",
            },
        ],
        "shorts": [
            {
                "title": "Ristretto, espresso og lungo på 60 sekunder #Shorts",
                "url": "https://brygguiden.dk/ristretto-espresso-lungo/",
                "hook_0_5s": "Trykker du bare på den store kop-knap, får du sjældent en god lungo.",
                "body_5_48s": "Med 18 gram kaffe i kurven stopper en tæt ristretto omkring 27 gram, en klassisk balanceret espresso ved 36 gram, og en lungo ved 50 gram—men med et hak grovere kværn, så du ikke trækker tør bitterhed ud til sidst.",
                "cta_48_60s": "Se hele skemaet på Brygguiden.dk.",
                "tags": ["espresso", "hjemmebarista", "kaffe", "brygguiden", "kaffetips"],
            },
            {
                "title": "Ristedato vs. bedst før på kaffebønner #Shorts",
                "url": "https://brygguiden.dk/ristedato-kaffe/",
                "hook_0_5s": "En bedst før-dato næste år fortæller dig intet om, hvornår kaffen blev ristet.",
                "body_5_48s": "Kig altid efter ristedato. De første par dage skal bønnerne afgasse CO2, derefter topper filterkaffe typisk fra dag 5 til dag 30, mens espresso løber mest stabilt fra dag 10 til 35.",
                "cta_48_60s": "Læs hele friskhedsguiden på Brygguiden.dk.",
                "tags": ["kaffebønner", "ristedato", "filterkaffe", "specialkaffe", "brygguiden"],
            },
            {
                "title": "Red din dampdyse på 10 sekunder efter hver latte #Shorts",
                "url": "https://brygguiden.dk/rengoering-af-maelkeskummer/",
                "hook_0_5s": "Venter du bare ét minut med at tørre dampdysen af, brænder mælken sig fast.",
                "body_5_48s": "Læg en fugtig mikrofiberklud klar før du skummer. Tør røret af i samme sekund kanden tages væk, og giv et kort pust damp, så ingen mælkerester suges op i røret når det køler ned.",
                "cta_48_60s": "Find hele rengøringsguiden på Brygguiden.dk.",
                "tags": ["latteart", "espressomaskine", "mælkeskummer", "kaffeudstyr", "brygguiden"],
            },
        ],
    },
    "warpstorm.online": {
        "site_name": "Warpstorm Hobby Desk",
        "editorial": "Warpstorm Hobby Desk",
        "language": "en",
        "campaign": "warpstorm_social_2027q1",
        "meta_page_id": "1492291893974085",
        "meta_page_name": "Warpstorm",
        "meta_status": "Verificeret Graph-side-ID (1492291893974085) — klar til --save-page-token / --push-wp",
        "handle_base": "warpstormonline",
        "rss_feed": "https://warpstorm.online/feed/steamgears-autopilot",
        "youtube_callback": "https://warpstorm.online/wp-admin/admin-post.php?action=sgap_youtube_oauth",
        "pinterest_boards": [
            "Miniature Painting & Basing Tutorials",
            "Dune Tabletop & Desert Wargaming",
            "Grimdark Hobby Techniques",
        ],
        "compliance_note": "100 % engelsk · uofficiel fan-/hobby-kontekst · respekterer tredjeparts IP-rettigheder",
        "bios": {
            "short": "Unofficial tabletop hobby guides: miniature painting, desert & grimdark basing, and sci-fi lore.",
            "long": "Independent hobby desk covering practical miniature painting recipes, desert & grimdark basing workflows, tabletop board games, and deep-dive sci-fi lore explainers.",
        },
        "waves": [
            {
                "date_a": "2027-01-05",
                "date_b": "2027-01-06",
                "board": "Miniature Painting & Basing Tutorials",
                "url": "https://warpstorm.online/painting-stillsuits-and-desert-robes/",
                "img": "https://warpstorm.online/wp-content/uploads/2026/12/robes-stillsuits.webp",
                "alt": "Painted desert miniatures wearing weathered slate stillsuits and dusty ochre cloaks",
                "topic": "3-Layer Method for Stillsuits & Desert Robes",
                "posts": {
                    "facebook": (
                        "Painting Stillsuits and Desert Robes: A Simple 3-Layer Method",
                        "Desert skirmish armies can look muddy if the armor plates and flowing cloaks share the same tan shade. Our 3-layer recipe separates cool charcoal-slate tubing from sun-bleached ochre cloth, then ties both together with a light dry-pigment dust along the hem.",
                    ),
                    "instagram": (
                        "Contrast Trick for Painting Stillsuits & Desert Cloaks",
                        "Keep desert miniatures readable across the tabletop by pairing cool dark-slate suit panels against warm parchment-and-ochre robes. Finish with matte varnish before tapping dry sand pigment onto boots and lower folds so your highlights stay crisp.\n\n#minipainting #tabletopgaming #wargaming #miniaturepainting #boardgamegeek #hobbydesk",
                    ),
                    "pinterest": (
                        "How to Paint Stillsuits & Desert Robes on Miniatures (3-Layer Guide)",
                        "Fast tabletop painting recipe contrasting cool slate armor panels with sun-bleached desert cloth and realistic dry-pigment hem dusting.",
                    ),
                    "threads": (
                        "Keep Desert Miniatures From Turning Into One Tan Blob",
                        "Pair cool blue-grey suit panels with warm ochre cloth—then unify just the boots and lower hem with dry sand pigment #minipainting",
                    ),
                    "twitter": (
                        "3-Layer Recipe for Desert Robes & Stillsuits",
                        "Why do desert armies blur together on the table? Too much mid-tone brown. Push the under-suit toward cool charcoal grey and keep warm bone highlights on the outer cloak folds.",
                    ),
                    "linkedin": (
                        "Color Value Separation on Small-Scale Models: Making Tabletop Pieces Readable at Three Feet",
                        "At 28–32mm scale, value contrast matters far more than microscopic blending. Here is a repeatable three-step workflow for separating dark technical suit textures from sun-faded fabric across an entire board-game set.",
                    ),
                    "bluesky": (
                        "3-Layer Stillsuits & Desert Robes Recipe",
                        "Cool charcoal under-suits, warm sun-bleached ochre cloaks, and targeted hem dusting: a fast, high-contrast tabletop painting recipe.",
                    ),
                    "mastodon": (
                        "Hobby Tutorial: Painting Stillsuits and Desert Cloaks",
                        "Batch-painting desert squads without losing contrast at arm's length: basecoat pairings, wash control on flat cloak folds, and pigment dusting. #MiniPainting #Tabletop #Wargaming",
                    ),
                    "telegram": (
                        "New Painting Guide: Stillsuits & Desert Robes in 3 Layers",
                        "Step-by-step paint mixes, cloak highlight placement, and lower-hem pigment weathering for fast tabletop-ready desert miniatures.",
                    ),
                    "youtube": (
                        "Paint Crisp Stillsuits & Desert Cloaks in 3 Layers #Shorts",
                        "Quick tabletop recipe: cool slate suit panels, stain-free recess shading on sand-colored robes, and dry pigment tying boots to the base.",
                    ),
                    "google": (
                        "3-Layer Miniature Painting Guide: Desert Robes",
                        "Follow our beginner-friendly hobby guide for painting high-contrast stillsuits and weathered desert cloaks on tabletop miniatures.",
                    ),
                },
            },
            {
                "date_a": "2027-01-08",
                "date_b": "2027-01-09",
                "board": "Miniature Painting & Basing Tutorials",
                "url": "https://warpstorm.online/desert-basing-guide-for-miniatures/",
                "img": "https://warpstorm.online/wp-content/uploads/2026/12/desert-basing.webp",
                "alt": "Miniature bases sculpted with wind-swept desert sand ripples, cork rock outcrops, and crisp black rims",
                "topic": "Arrakis-Style Desert Basing in 5 Steps",
                "posts": {
                    "facebook": (
                        "Desert Basing Guide: Sculpt Wind-Swept Sand Bases in 5 Steps",
                        "Flat PVA glue dipped in play sand looks like gravel boulders at 28mm scale. Using fine acrylic texture paste, torn cork shale, diluted wash, pale bone dry-brushing, and a clean black rim gives you wind-carved dunes in minutes per squad.",
                    ),
                    "instagram": (
                        "5-Step Wind-Swept Desert Bases for Whole Squads",
                        "Play sand grains scale up to fist-sized cobbles on a 32mm base. Switch to fine sandy paste sculpted into parallel wind ripples, add one angled cork rock chip for shadow, wash with warm sepia, dry-brush ivory crests, and finish the rim matte black.\n\n#miniaturebasing #minipainting #terrainbuilding #wargamingterrain #tabletopminiatures #warpstorm",
                    ),
                    "pinterest": (
                        "Desert Basing Guide for Miniatures: Dune Sand Bases in 5 Steps",
                        "Create realistic wind-rippled desert miniature bases using fine acrylic paste, cork rock chips, sepia shading, and pale bone dry-brushing.",
                    ),
                    "threads": (
                        "Why Play Sand Looks Off on 32mm Bases",
                        "Standard craft sand scales like beach cobbles—sculpt fine pumice paste into parallel wind ridges instead for true desert dunes #minipainting",
                    ),
                    "twitter": (
                        "5-Step Wind-Rippled Desert Bases",
                        "Ditch coarse gravel for desert bases: press parallel dune ripples into fine pumice paste with a damp silicone shaper, shade warm sepia, and dry-brush pale ivory.",
                    ),
                    "linkedin": (
                        "Scale Texture Fidelity in Miniature Dioramas and Tabletop Basing",
                        "Matching grain size to miniature scale instantly elevates finished game pieces. Our five-step basing workflow uses fine pumice gel, directional dune ridges, and batch shading to finish entire board-game armies consistently.",
                    ),
                    "bluesky": (
                        "Arrakis-Style Desert Basing in 5 Steps",
                        "Fine pumice gel, parallel wind ridges, cork shale outcrops, and crisp matte-black rims: a fast batch-basing tutorial for desert armies.",
                    ),
                    "mastodon": (
                        "5-Step Desert Basing Workflow for Tabletop Squads",
                        "How to get true scale sand ripples instead of chunky gravel on 25–40mm bases, plus sealing pigment so it survives game night handling. #MiniPainting #TerrainBuilding",
                    ),
                    "telegram": (
                        "Hobby Desk Guide: 5-Step Desert Bases for Miniatures",
                        "Batch-friendly recipe for wind-swept dune ripples, cork rock chips, warm sepia shading, and durable matte sealing.",
                    ),
                    "youtube": (
                        "Make Wind-Rippled Desert Bases in 5 Easy Steps #Shorts",
                        "Stop gluing chunky gravel to desert bases—watch how fine pumice paste and a damp tool sculpt instant wind-carved sand dunes.",
                    ),
                    "google": (
                        "5-Step Desert Basing Tutorial for Miniatures",
                        "Learn how to sculpt, shade, and seal realistic wind-swept desert sand bases for tabletop board games and skirmish miniatures.",
                    ),
                },
            },
            {
                "date_a": "2027-01-12",
                "date_b": "2027-01-13",
                "board": "Dune Tabletop & Desert Wargaming",
                "url": "https://warpstorm.online/how-to-paint-dune-war-for-arrakis-miniatures/",
                "img": "https://warpstorm.online/wp-content/uploads/2026/12/paint-war-for-arrakis.webp",
                "alt": "Tabletop faction miniatures painted in distinct house palettes ready for board-game play",
                "topic": "Painting Dune: War for Arrakis Miniatures",
                "posts": {
                    "facebook": (
                        "How to Paint Dune: War for Arrakis Miniatures Without Burnout",
                        "Faced with dozens of soft-plastic board-game troopers, harvesters, and sandworms? Start with a warm wash-and-zenithal batch plan that gives each faction instant board readability while protecting soft PVC from sticky aerosol primers.",
                    ),
                    "instagram": (
                        "Finish Your Whole War for Arrakis Box Without Hobby Burnout",
                        "Rule number one on PVC board-game plastic: test your spray primer or brush on polyurethane airbrush primer so soft figures never turn tacky. We map out fast faction color schemes, worm mouth gradients, and protective varnish for heavy table play.\n\n#boardgames #dunewarforarrakis #minipainting #speedpainting #tabletopgames #boardgamepainting",
                    ),
                    "pinterest": (
                        "How to Paint Dune: War for Arrakis Miniatures (Beginner Batch Guide)",
                        "Safe priming for PVC board-game plastic, high-contrast faction palettes, sandworm shading, and durable varnishing for tabletop play.",
                    ),
                    "threads": (
                        "Critical Warning Before Priming Board-Game PVC Minis",
                        "Some rattle-can propellants react with soft PVC plastic and stay sticky forever—use brush-on or airbrush acrylic-polyurethane primer #boardgames",
                    ),
                    "twitter": (
                        "Batch-Painting War for Arrakis Without Sticky PVC",
                        "Before rattle-canning a board-game box: soft PVC plastic can react with solvent propellants and stay tacky. Prime safely, zenithal highlight, and keep faction silhouettes bold.",
                    ),
                    "linkedin": (
                        "Batch Production Workflows: Painting High-Count Board Game Sets Efficiently",
                        "Finishing a 100+ piece tabletop box requires assembly-line discipline and material-safe primers. Our beginner guide covers PVC-safe priming, faction color coding for instant board clarity, and handling-proof matte coats.",
                    ),
                    "bluesky": (
                        "Beginner Guide: Painting War for Arrakis",
                        "PVC-safe priming, fast zenithal contrast palettes per faction, sandworm shading, and varnish protection for heavy tabletop play.",
                    ),
                    "mastodon": (
                        "Board-Game Painting Guide: War for Arrakis",
                        "How to get an entire box of soft-plastic troops, vehicles, and sandworms painted to a clean tabletop standard over a couple of weekends—without sticky primer disasters. #BoardGames #MiniPainting",
                    ),
                    "telegram": (
                        "Full Box Guide: Painting Dune: War for Arrakis Miniatures",
                        "Covers PVC-safe primer choices, fast faction color coding, sandworm mouth shading, and tough varnish for regular game nights.",
                    ),
                    "youtube": (
                        "Don't Ruin Board-Game Minis With the Wrong Spray Primer #Shorts",
                        "Why soft PVC board-game figures turn sticky under certain rattle cans—and the fast zenithal batch recipe that gets a whole box onto the table.",
                    ),
                    "google": (
                        "Beginner Guide: Painting War for Arrakis Minis",
                        "Step-by-step hobby guide to priming soft board-game plastic safely and batch-painting distinct faction color schemes.",
                    ),
                },
            },
        ],
        "reddit": [
            {
                "board": "desert-painting",
                "subreddit": "r/minipainting",
                "title": "Keeping desert squads readable at 3 feet: cool slate under-suits vs. warm ochre cloaks",
                "destination_url": "https://warpstorm.online/painting-stillsuits-and-desert-robes/",
                "utm_url": "https://warpstorm.online/painting-stillsuits-and-desert-robes/?utm_source=reddit&utm_medium=forum&utm_campaign=desert-painting",
                "discussion_starter": "Wrote up a quick 3-layer tabletop recipe after watching my first test models disappear into one tan blur. What's your go-to shadow color under sun-bleached cloth?",
            },
            {
                "board": "scale-basing",
                "subreddit": "r/TerrainBuilding",
                "title": "Sculpting parallel wind ripples in fine pumice paste instead of play sand on 32mm desert bases",
                "destination_url": "https://warpstorm.online/desert-basing-guide-for-miniatures/",
                "utm_url": "https://warpstorm.online/desert-basing-guide-for-miniatures/?utm_source=reddit&utm_medium=forum&utm_campaign=scale-basing",
                "discussion_starter": "Shared a 5-step batch workflow using fine acrylic sandy paste + a damp silicone shaper so sand grains actually look in-scale.",
            },
            {
                "board": "boardgame-pvc",
                "subreddit": "r/boardgames",
                "title": "PVC primer warning + fast faction color-coding plan for Dune: War for Arrakis miniatures",
                "destination_url": "https://warpstorm.online/how-to-paint-dune-war-for-arrakis-miniatures/",
                "utm_url": "https://warpstorm.online/how-to-paint-dune-war-for-arrakis-miniatures/?utm_source=reddit&utm_medium=forum&utm_campaign=boardgame-pvc",
                "discussion_starter": "Put together an unofficial beginner batch guide focused on avoiding tacky rattle-can reactions on PVC figures and keeping factions distinct across the map.",
            },
            {
                "board": "dune-lore",
                "subreddit": "r/dune",
                "title": "Quick A–Z reference glossary for newcomers joining tabletop game nights in the Imperium",
                "destination_url": "https://warpstorm.online/dune-glossary/",
                "utm_url": "https://warpstorm.online/dune-glossary/?utm_source=reddit&utm_medium=forum&utm_campaign=dune-lore",
                "discussion_starter": "Compiled a spoiler-conscious A–Z glossary so friends sitting down for Dune board games can look up terms like Landsraad, CHOAM, and Kanly in seconds.",
            },
            {
                "board": "great-houses",
                "subreddit": "r/boardgames",
                "title": "Faction overview of the Great Houses for players diving into Dune tabletop games",
                "destination_url": "https://warpstorm.online/dune-great-houses-explained/",
                "utm_url": "https://warpstorm.online/dune-great-houses-explained/?utm_source=reddit&utm_medium=forum&utm_campaign=great-houses",
                "discussion_starter": "Breakdown of Atreides, Harkonnen, Corrino, and the wider Landsraad power balance for new tabletop groups.",
            },
        ],
        "shorts": [
            {
                "title": "Paint Crisp Stillsuits & Desert Cloaks in 3 Layers #Shorts",
                "url": "https://warpstorm.online/painting-stillsuits-and-desert-robes/",
                "hook_0_5s": "If your desert miniatures look like one muddy brown blob on the table, fix your temperature contrast.",
                "body_5_48s": "Paint the technical under-suit in cool charcoal-slate, keep the outer cloak in warm ochre and parchment, and tie them together at the end by tapping dry sand pigment only along the boots and lower hem.",
                "cta_48_60s": "Full paint recipe on Warpstorm.online.",
                "tags": ["minipainting", "wargaming", "miniatures", "tabletop", "warpstorm"],
            },
            {
                "title": "Make Wind-Rippled Desert Bases in 5 Easy Steps #Shorts",
                "url": "https://warpstorm.online/desert-basing-guide-for-miniatures/",
                "hook_0_5s": "Ordinary craft sand scales up to fist-sized gravel on a 32-millimeter base.",
                "body_5_48s": "Spread fine acrylic pumice paste instead, press parallel wind ridges with a damp shaper, tuck in one cork rock chip, wash warm sepia, and dry-brush pale ivory across the crests before painting a crisp black rim.",
                "cta_48_60s": "Step-by-step basing guide at Warpstorm.online.",
                "tags": ["miniaturebasing", "terrainbuilding", "minipainting", "wargaming", "hobby"],
            },
            {
                "title": "Don't Ruin Board-Game Minis With the Wrong Spray Primer #Shorts",
                "url": "https://warpstorm.online/how-to-paint-dune-war-for-arrakis-miniatures/",
                "hook_0_5s": "Wait before spraying rattle-can primer onto soft PVC board-game miniatures!",
                "body_5_48s": "Certain aerosol propellants react with plasticizers in PVC and stay sticky forever. Brush or airbrush a water-based polyurethane primer first, zenithal highlight in warm bone, and batch-block each faction in high-contrast colors.",
                "cta_48_60s": "Read the full War for Arrakis painting plan on Warpstorm.online.",
                "tags": ["boardgames", "dunewarforarrakis", "minipainting", "speedpainting", "tabletop"],
            },
        ],
    },
    "photonsleep.com": {
        "site_name": "PhotonSleep",
        "editorial": "PhotonSleep Editorial Team",
        "language": "en",
        "campaign": "photonsleep_social_2027q1",
        "meta_page_id": "1592274733962632",
        "meta_page_name": "PhotonSleep",
        "meta_status": "Verificeret Graph-side-ID (1592274733962632) — klar til --save-page-token / --push-wp",
        "handle_base": "photonsleep",
        "rss_feed": "https://photonsleep.com/feed/steamgears-autopilot",
        "youtube_callback": "https://photonsleep.com/wp-admin/admin-post.php?action=sgap_youtube_oauth",
        "pinterest_boards": [
            "Circadian Lighting & Evening Wind-Down",
            "Red & Amber Night Light Guides",
            "Sleep Environment & Spec Comparisons",
        ],
        "compliance_note": "100 % engelsk · evidensbaseret · Educational only — not medical advice · ingen WooCommerce",
        "bios": {
            "short": "Circadian lighting, red & amber wavelength guides, and sleep environment specs. Educational only.",
            "long": "Evidence-informed guides to evening light hygiene, 660nm/850nm wavelength specs, flicker-free amber bulbs, and circadian wind-down routines. Educational only — not medical advice.",
        },
        "waves": [
            {
                "date_a": "2027-01-05",
                "date_b": "2027-01-06",
                "board": "Circadian Lighting & Evening Wind-Down",
                "url": "https://photonsleep.com/90-minute-circadian-wind-down-protocol/",
                "img": "https://photonsleep.com/wp-content/uploads/2026/12/90-minute-circadian-wind-down-protocol-launch-923dd5d067.jpg",
                "alt": "Calm bedroom lit by a low warm amber bedside lamp during a 90-minute evening wind-down",
                "topic": "90-Minute Circadian Wind-Down Protocol",
                "posts": {
                    "facebook": (
                        "The 90-Minute Circadian Wind-Down Protocol: Light, Temperature & Timing",
                        "Bright overhead LEDs at 10 PM send a midday signal straight to melanopsin receptors in your eyes. Our practical 90-minute evening checklist pairs eye-level warm lamps, screen dimming, and a cooler bedroom environment. Educational only — not medical advice.",
                    ),
                    "instagram": (
                        "Your 90-Minute Evening Light & Temperature Wind-Down",
                        "Switching off ceiling downlights 90 minutes before bed lowers melanopic lux far more effectively than app night-shift filters alone. Combine low eye-level amber lamps, a warm shower 60–90 minutes pre-bed to aid peripheral cooling, and a cool dark bedroom. Educational only — not medical advice.\n\n#circadianrhythm #sleephygiene #eveningroutine #amberlight #lightingdesign #photonsleep",
                    ),
                    "pinterest": (
                        "90-Minute Circadian Wind-Down Protocol: Evening Light & Bedroom Checklist",
                        "Step-by-step evening light, screen, and bedroom temperature timeline for calmer nights. Educational only — not medical advice.",
                    ),
                    "threads": (
                        "Why Lamp Height Matters in the Evening",
                        "Floor and bedside lamps below eye level cut melanopic light input dramatically compared to bright ceiling LEDs (educational, not medical advice) #sleephygiene",
                    ),
                    "twitter": (
                        "90-Minute Circadian Evening Wind-Down",
                        "At T-90 min before sleep: kill bright overhead ceiling LEDs, switch to low amber lamps below eye level, and cool the bedroom. Educational only—not medical advice.",
                    ),
                    "linkedin": (
                        "Evening Light Architecture: Why Overhead Lux Placement Shapes Sleep Readiness",
                        "Most home offices and living rooms run 4000K overhead LEDs right up until bedtime. Moving evening illumination below eye level with low-lux warm lamps is one of the simplest environmental upgrades for consistent sleep routines. Educational only — not medical advice.",
                    ),
                    "bluesky": (
                        "90-Minute Circadian Wind-Down Checklist",
                        "Overhead LEDs off at T-90, warm lamps below eye level, and thermal cues for sleep readiness. Educational only — not medical advice.",
                    ),
                    "mastodon": (
                        "Evening Light Hygiene: A Practical 90-Minute Wind-Down",
                        "How lamp placement, spectral warmth, and bedroom temperature work together in the final 90 minutes before bed. Educational resource only — not medical advice. #SleepHygiene #CircadianRhythm",
                    ),
                    "telegram": (
                        "Guide: The 90-Minute Circadian Wind-Down Protocol",
                        "Timeline for T-90, T-60, and T-30 minutes before bed covering melanopic light reduction, lamp height, and thermal cues (educational only — not medical advice).",
                    ),
                    "youtube": (
                        "The 90-Minute Circadian Wind-Down Checklist #Shorts",
                        "Three simple evening environment shifts—overhead LEDs off, amber lamps below eye level, and cooler room air. Educational only, not medical advice.",
                    ),
                    "google": (
                        "90-Minute Circadian Wind-Down Guide",
                        "Explore our practical evening lighting, screen, and bedroom temperature timeline. Educational information only — not medical advice.",
                    ),
                },
            },
            {
                "date_a": "2027-01-08",
                "date_b": "2027-01-09",
                "board": "Red & Amber Night Light Guides",
                "url": "https://photonsleep.com/660nm-vs-850nm-red-light-therapy-sleep/",
                "img": "https://photonsleep.com/wp-content/uploads/2026/12/660nm-vs-850nm-red-light-therapy-sleep-launch-5016a2ddd0.jpg",
                "alt": "Spectral comparison graphic contrasting visible 660nm deep red light and invisible 850nm near-infrared",
                "topic": "660nm vs 850nm Wavelength & Dosing Specs",
                "posts": {
                    "facebook": (
                        "660nm vs 850nm Wavelengths Explained: Specs, Irradiance & Timing",
                        "Shopping panels and confused why half the LEDs look completely dark? Visible 660nm red and invisible 850nm near-infrared behave very differently in penetration depth and visual brightness. Here is how to read irradiance (mW/cm²) and J/cm² math honestly. Educational only — not medical advice.",
                    ),
                    "instagram": (
                        "660nm Visible Red vs. 850nm Near-Infrared: Spec Breakdown",
                        "If 850nm LEDs look switched off to the naked eye, that is normal—850nm sits outside visible human vision, while 660nm produces a deep ruby glow. Learn how to check third-party spectrometer numbers, real working-distance irradiance, and sensible evening timing. Educational only — not medical advice.\n\n#redlight #photobiomodulation #circadianlighting #sleepenvironment #biohacking #photonsleep",
                    ),
                    "pinterest": (
                        "660nm vs 850nm Wavelength Guide: Specs, Distance & J/cm² Math",
                        "Clear spec breakdown comparing visible 660nm red and invisible 850nm near-infrared wavelengths, irradiance claims, and evening timing. Educational only.",
                    ),
                    "threads": (
                        "Why Solar-Meter Numbers Inflate Panel Specs",
                        "Cheap solar power meters often overstate LED panel irradiance by 2x—always look for spectrometer data at 6–12 inches (educational, not medical advice) #redlight",
                    ),
                    "twitter": (
                        "660nm vs 850nm Spec Guide & J/cm² Math",
                        "660nm is visible deep red; 850nm is invisible near-infrared. Before trusting huge wattage stickers, calculate real dose (J/cm²) at actual distance. Educational only.",
                    ),
                    "linkedin": (
                        "Reading Optical Hardware Specs Critically: Spectrometer vs. Solar-Meter Irradiance",
                        "Consumer wellness lighting frequently advertises surface solar-meter figures rather than calibrated spectrometer irradiance at realistic working distances. Our technical guide walks through 660nm vs 850nm optics and straightforward J/cm² dose math. Educational only — not medical advice.",
                    ),
                    "bluesky": (
                        "660nm vs 850nm Optical Specs Explained",
                        "Visible 660nm vs invisible 850nm NIR, spectrometer irradiance vs inflated solar-meter numbers, and J/cm² math. Educational only — not medical advice.",
                    ),
                    "mastodon": (
                        "Optical Spec Guide: 660nm Red vs. 850nm Near-Infrared",
                        "Why half the diodes on a dual-wavelength panel appear dark, how to compute J/cm² from real mW/cm² distance data, and why bright close-range light late at night can still feel alerting. Educational only — not medical advice. #Lighting #Sleep",
                    ),
                    "telegram": (
                        "Spec Breakdown: 660nm vs 850nm Wavelengths & Dose Math",
                        "Plain-English guide to visible red vs near-infrared optics, spectrometer measurements, and evening timing. Educational only — not medical advice.",
                    ),
                    "youtube": (
                        "660nm vs 850nm Explained: Why Half the LEDs Look Off #Shorts",
                        "60-second optical breakdown of visible 660nm red vs invisible 850nm near-infrared and how to calculate real J/cm² dose. Educational only, not medical advice.",
                    ),
                    "google": (
                        "660nm vs 850nm Wavelength & Spec Guide",
                        "Compare 660nm and 850nm optical specs, working distance irradiance, and J/cm² dose math. Educational only — not medical advice.",
                    ),
                },
            },
            {
                "date_a": "2027-01-12",
                "date_b": "2027-01-13",
                "board": "Red & Amber Night Light Guides",
                "url": "https://photonsleep.com/best-blue-light-blocking-glasses-melatonin/",
                "img": "https://photonsleep.com/wp-content/uploads/2026/12/best-blue-light-blocking-glasses-melatonin-launch-19d203439b.jpg",
                "alt": "Comparison of clear computer lenses, amber evening lenses, and deep red dark-tinted lenses",
                "topic": "Blue Light Blocking Glasses: Spectrum Buying Guide",
                "posts": {
                    "facebook": (
                        "Blue-Blocking Glasses by Cutoff Spectrum: Clear vs. Amber vs. Deep Red",
                        "Clear 'computer glasses' typically block only 15–30% of short-wavelength blue light—fine for daytime glare, not for protecting evening darkness cues. Learn how to read 450nm, 500nm, and 550nm spectral transmission charts before buying. Educational only — not medical advice.",
                    ),
                    "instagram": (
                        "Clear vs. Amber vs. Red Lenses: Read the Cutoff Nanometers",
                        "Don't buy evening glasses without seeing a spectral transmission curve. Clear lenses filter mostly violet around 400–420nm, while true evening amber and red lenses cut across the 460–530nm melanopsin sensitivity peak—and wrap-around frames stop top leakage. Educational only — not medical advice.\n\n#bluelightglasses #circadianhealth #melatonin #eveninglight #sleepbetter #photonsleep",
                    ),
                    "pinterest": (
                        "Blue Light Blocking Glasses Guide: Clear vs. Amber vs. Red Cutoff Specs",
                        "How to check nanometer cutoff charts (450nm vs 530nm vs 550nm) and frame peripheral seal for evening wear. Educational only — not medical advice.",
                    ),
                    "threads": (
                        "Clear Computer Glasses Are Not Evening Lenses",
                        "Clear lenses block roughly 20% of blue light around 410nm; evening melanopsin peaks closer to 480nm where amber/red tints work (not medical advice) #circadian",
                    ),
                    "twitter": (
                        "Check Nanometer Cutoff Before Buying Blue Blockers",
                        "Clear lenses target ~410nm screen glare. If your goal is low evening melanopic input around 480nm, ask for a spectral transmission chart up to 530–550nm. Educational only.",
                    ),
                    "linkedin": (
                        "Product Spec Transparency: Reading Spectral Transmission Curves on Eyewear",
                        "Marketing terms like 'blue blocker' cover everything from 15% violet-filtering clear lenses to 99% 550nm amber tints. Here is how to match lens transmission curves and frame geometry to daytime desk work versus late-evening wear. Educational only — not medical advice.",
                    ),
                    "bluesky": (
                        "Spectrum Guide: Clear vs. Amber Evening Lenses",
                        "Why 480nm melanopsin sensitivity matters when comparing clear computer glasses against 530–550nm amber tints. Educational only — not medical advice.",
                    ),
                    "mastodon": (
                        "How to Read Spectral Cutoff Charts on Blue-Blocking Lenses",
                        "Comparing clear 410nm lenses, 530nm amber tints, and wrap-around peripheral seals so you know what a pair actually filters. Educational only — not medical advice. #Circadian #Optics",
                    ),
                    "telegram": (
                        "Buying Guide: Blue-Blocking Glasses by Nanometer Cutoff",
                        "Compare clear daytime lenses against 530nm amber and 550nm red evening tints using real spectral cutoff criteria (educational only — not medical advice).",
                    ),
                    "youtube": (
                        "Why Clear Blue-Light Glasses Miss the 480nm Evening Peak #Shorts",
                        "See the difference between 410nm clear computer lenses and 530nm amber evening tints on a spectrum chart. Educational only, not medical advice.",
                    ),
                    "google": (
                        "Spectrum Buying Guide: Blue-Blocking Glasses",
                        "Learn how to compare clear, amber, and red lens nanometer cutoff charts and frame fit. Educational only — not medical advice.",
                    ),
                },
            },
        ],
        "reddit": [
            {
                "board": "evening-protocol",
                "subreddit": "r/sleep",
                "title": "Switching from ceiling LEDs to below-eye-level amber lamps 90 minutes before bed: practical checklist",
                "destination_url": "https://photonsleep.com/90-minute-circadian-wind-down-protocol/",
                "utm_url": "https://photonsleep.com/90-minute-circadian-wind-down-protocol/?utm_source=reddit&utm_medium=forum&utm_campaign=evening-protocol",
                "discussion_starter": "Put together a simple T-90 / T-60 / T-30 evening environment checklist focused on lamp height and room cooling (educational only, not medical advice). What single bedroom lighting swap made the biggest difference for you?",
            },
            {
                "board": "wavelength-specs",
                "subreddit": "r/RedLightTherapy",
                "title": "660nm vs 850nm spec checklist: spectrometer irradiance vs solar-meter numbers and evening timing",
                "destination_url": "https://photonsleep.com/660nm-vs-850nm-red-light-therapy-sleep/",
                "utm_url": "https://photonsleep.com/660nm-vs-850nm-red-light-therapy-sleep/?utm_source=reddit&utm_medium=forum&utm_campaign=wavelength-specs",
                "discussion_starter": "Wrote up a clear optical comparison + J/cm² calculator reference so newcomers stop comparing inflated surface solar-meter stickers (educational only, not medical advice).",
            },
            {
                "board": "lens-spectrum",
                "subreddit": "r/Biohackers",
                "title": "Clear (~410nm) vs Amber (530nm) vs Red (550nm) lenses: matching cutoff charts to 480nm melanopsin peak",
                "destination_url": "https://photonsleep.com/best-blue-light-blocking-glasses-melatonin/",
                "utm_url": "https://photonsleep.com/best-blue-light-blocking-glasses-melatonin/?utm_source=reddit&utm_medium=forum&utm_campaign=lens-spectrum",
                "discussion_starter": "Compiled a non-medical buying checklist on spectral transmission curves and peripheral frame leakage from overhead room lights.",
            },
            {
                "board": "sunrise-bulbs",
                "subreddit": "r/sleep",
                "title": "Flicker-free amber night bulbs + gradual sunrise lamps for dark winter mornings",
                "destination_url": "https://photonsleep.com/best-sunrise-alarm-clocks-amber-bulbs/",
                "utm_url": "https://photonsleep.com/best-sunrise-alarm-clocks-amber-bulbs/?utm_source=reddit&utm_medium=forum&utm_campaign=sunrise-bulbs",
                "discussion_starter": "Compared PWM flicker behavior on dimmable bulbs alongside sunrise ramp durations for gentle winter wake-ups (educational only).",
            },
            {
                "board": "sleep-trackers",
                "subreddit": "r/Biohackers",
                "title": "Subscription-free smart sleep rings vs monthly-fee trackers: sensor & battery spec table",
                "destination_url": "https://photonsleep.com/best-smart-sleep-rings-comparison/",
                "utm_url": "https://photonsleep.com/best-smart-sleep-rings-comparison/?utm_source=reddit&utm_medium=forum&utm_campaign=sleep-trackers",
                "discussion_starter": "Side-by-side spec breakdown of Oura, WHOOP, and subscription-free ring hardware for tracking HRV and temperature trends (educational only, not medical advice).",
            },
        ],
        "shorts": [
            {
                "title": "The 90-Minute Circadian Wind-Down Checklist #Shorts",
                "url": "https://photonsleep.com/90-minute-circadian-wind-down-protocol/",
                "hook_0_5s": "Phone night-shift mode won't help much while bright 4000K ceiling LEDs shine down into your eyes.",
                "body_5_48s": "Ninety minutes before sleep, switch off overhead fixtures and use warm amber lamps placed below eye level. Pair low melanopic lux with a warm shower sixty minutes pre-bed and a cool dark room. Educational only—not medical advice.",
                "cta_48_60s": "Full 90-minute checklist at PhotonSleep.com.",
                "tags": ["circadianrhythm", "sleephygiene", "amberlight", "eveningroutine", "photonsleep"],
            },
            {
                "title": "660nm vs 850nm Explained: Why Half the LEDs Look Off #Shorts",
                "url": "https://photonsleep.com/660nm-vs-850nm-red-light-therapy-sleep/",
                "hook_0_5s": "Think half the LEDs on a dual-wavelength panel are broken? Here is what you're seeing.",
                "body_5_48s": "660 nanometers sits in the visible deep-red spectrum, while 850 nanometers is invisible near-infrared. Always check calibrated spectrometer irradiance in milliwatts per square centimeter at real working distance. Educational only—not medical advice.",
                "cta_48_60s": "See the J/cm² dose guide on PhotonSleep.com.",
                "tags": ["redlight", "optics", "wavelength", "circadian", "photonsleep"],
            },
            {
                "title": "Why Clear Blue-Light Glasses Miss the 480nm Evening Peak #Shorts",
                "url": "https://photonsleep.com/best-blue-light-blocking-glasses-melatonin/",
                "hook_0_5s": "Clear computer glasses are built for daytime screen glare—not evening darkness signaling.",
                "body_5_48s": "Most clear lenses filter only around 410 nanometers, whereas human circadian melanopsin sensitivity peaks near 480 nanometers. For late-evening wear, look for verified 530-to-550nm amber or red transmission charts. Educational only—not medical advice.",
                "cta_48_60s": "Read the full spectrum guide on PhotonSleep.com.",
                "tags": ["bluelightglasses", "sleepenvironment", "circadianhealth", "optics", "photonsleep"],
            },
        ],
    },
}

# 11 channels split across two consecutive days (6 + 5 <= DAILY_CAP=8, all outside 23:00-07:00)
SCHEDULE_SLOTS: dict[str, tuple[str, str]] = {
    "facebook": ("a", "08:30:00"),
    "pinterest": ("a", "10:15:00"),
    "linkedin": ("a", "12:00:00"),
    "instagram": ("a", "15:30:00"),
    "twitter": ("a", "17:45:00"),
    "telegram": ("a", "19:30:00"),
    "bluesky": ("b", "08:45:00"),
    "mastodon": ("b", "11:00:00"),
    "google": ("b", "13:30:00"),
    "threads": ("b", "17:15:00"),
    "youtube": ("b", "19:45:00"),
}


def build_queue_payload(domain: str, spec: dict[str, Any]) -> dict[str, Any]:
    items: list[dict[str, Any]] = []
    for wave_idx, wave in enumerate(spec["waves"], start=1):
        for ch in QUEUE_11_CHANNELS:
            day_key, clock = SCHEDULE_SLOTS[ch]
            day = wave["date_a"] if day_key == "a" else wave["date_b"]
            title, body = wave["posts"][ch]
            row: dict[str, Any] = {
                "dag": wave_idx,
                "produkt": wave["topic"],
                "channel": ch,
                "angle": f"wave_{wave_idx}",
                "content_type": "guide",
                "format": "pin" if ch == "pinterest" else ("short" if ch == "youtube" else "post"),
                "title": title,
                "body": body,
                "destination_url": wave["url"],
                "image_url": wave["img"],
                "alt_text": wave["alt"],
                "scheduled_at": f"{day} {clock}",
                "status": "queued",
                "campaign": spec["campaign"],
            }
            if ch == "pinterest":
                row["board"] = wave["board"]
            if ch == "youtube":
                row["privacy"] = "private"
            items.append(row)
    return {
        "navn": f"{spec['site_name']} — komplet 11-kanals køpakke (Q1 2027)",
        "site_host": domain,
        "site_name": spec["site_name"],
        "language": spec["language"],
        "campaign": spec["campaign"],
        "meta_page_id": spec["meta_page_id"] or None,
        "meta_page_name": spec["meta_page_name"],
        "meta_status": spec["meta_status"],
        "generated_at": "2026-12-19",
        "channels_included": list(QUEUE_11_CHANNELS),
        "items": items,
    }


def build_channel_profiles() -> dict[str, Any]:
    matrix: dict[str, Any] = {
        "schema": 1,
        "generated_at": "2026-12-19",
        "plugin_version": "7.120.9",
        "total_sites": len(SITES),
        "total_channels": len(ALL_13_CHANNELS),
        "total_combinations": len(SITES) * len(ALL_13_CHANNELS),
        "channels_catalog": CHANNEL_META,
        "sites": {},
    }
    for domain, spec in SITES.items():
        per_channel: dict[str, Any] = {}
        for ch in ALL_13_CHANNELS:
            meta = CHANNEL_META[ch]
            entry: dict[str, Any] = {
                "label": meta["label"],
                "adapter": meta["adapter"],
                "required_keys": meta["keys"],
                "limits": meta["limits"],
                "display_name": spec["site_name"],
                "suggested_handle": f"@{spec['handle_base']}",
                "bio": spec["bios"]["short"] if ch in ("twitter", "bluesky", "threads", "pinterest") else spec["bios"]["long"],
                "utm_template": f"https://{domain}/<slug>/?utm_source={ch}&utm_medium=social&utm_campaign={spec['campaign']}",
            }
            if ch == "facebook":
                entry["graph_page_id"] = spec["meta_page_id"] or None
                entry["graph_page_name"] = spec["meta_page_name"]
                entry["meta_status"] = spec["meta_status"]
                if spec["meta_page_id"]:
                    entry["deploy_cmd_dry_run"] = f"python3 tools/meta_connect.py --push-wp --via-novamira --site {domain}"
                    entry["deploy_cmd_apply"] = f"python3 tools/meta_connect.py --push-wp --via-novamira --site {domain} --apply"
            elif ch == "pinterest":
                entry["boards"] = spec["pinterest_boards"]
            elif ch == "youtube":
                entry["oauth_redirect_uri"] = spec["youtube_callback"]
                entry["default_privacy"] = "private"
            elif ch == "reddit":
                entry["mode"] = "Spor A (manuel UTM uden API-nøgle) · Spor B (SGAP_Reddit script-app valgfri)"
                entry["target_subreddits"] = sorted({r["subreddit"] for r in spec["reddit"]})
            elif ch == "rss_publer":
                entry["rss_feed_url"] = spec["rss_feed"]
                entry["cutover_rule"] = "Sluk Publer-auto pr. kanal før *_direct sættes til 'yes' i Autopilot."
            per_channel[ch] = entry
        matrix["sites"][domain] = {
            "site_name": spec["site_name"],
            "editorial": spec["editorial"],
            "language": spec["language"],
            "compliance_note": spec["compliance_note"],
            "meta_page_id": spec["meta_page_id"] or None,
            "channels": per_channel,
        }
    return matrix


def render_shorts_md(domain: str, spec: dict[str, Any]) -> str:
    lines = [
        f"# YouTube Shorts & Video-pakke — {spec['site_name']} (`{domain}`)",
        "",
        f"- **Sprog:** `{spec['language']}` · **Standard-synlighed i Autopilot (`SGAP_YouTube`):** `private`",
        f"- **OAuth Redirect URI:** `{spec['youtube_callback']}`",
        f"- **Regel:** Alle uploads lander som `private`, indtil ejeren har gennemset video og lyd i YouTube Studio.",
        "",
    ]
    for idx, sh in enumerate(spec["shorts"], start=1):
        utm = f"{sh['url']}?utm_source=youtube&utm_medium=shorts&utm_campaign={spec['campaign']}"
        lines.extend([
            f"## Short {idx}: {sh['title']}",
            "",
            f"- **Destinations-URL:** {sh['url']}",
            f"- **UTM-link til beskrivelse:** `{utm}`",
            f"- **Synlighed ved upload:** `private`",
            f"- **Tags:** `{', '.join(sh['tags'])}`",
            "",
            "### Manuskript (0–60 sek.)",
            "",
            f"1. **Hook (0–5 s):** {sh['hook_0_5s']}",
            f"2. **Kerne (5–48 s):** {sh['body_5_48s']}",
            f"3. **CTA (48–60 s):** {sh['cta_48_60s']}",
            "",
        ])
    return "\n".join(lines).rstrip() + "\n"


def render_site_pakke_md(domain: str, spec: dict[str, Any], queue_payload: dict[str, Any]) -> str:
    meta_line = (
        f"`{spec['meta_page_id']}` ({spec['meta_page_name']}) — klar til `tools/meta_connect.py --save-page-token --site {domain}`"
        if spec["meta_page_id"]
        else "Afventer Meta-verifikation (intet Page-ID/token endnu)"
    )
    lines = [
        f"# Komplet Social Media-pakke — {spec['site_name']} (`{domain}`)",
        "",
        f"- **Redaktion:** {spec['editorial']} · **Sprog:** `{spec['language']}`",
        f"- **Compliance:** {spec['compliance_note']}",
        f"- **Facebook Graph Page-ID:** {meta_line}",
        f"- **Autopilot RSS-feed:** `{spec['rss_feed']}`",
        f"- **YouTube OAuth Callback:** `{spec['youtube_callback']}` (`privacy='private'` som standard)",
        f"- **Kø-opslag i `queue-all-channels.json`:** **{len(queue_payload['items'])}** (3 bølger × 11 kø-kanaler, valideret med `tools/load_campaign.py`)",
        f"- **Reddit community-opslag i `reddit-spor-a.json`:** **{len(spec['reddit'])}**",
        f"- **YouTube Shorts-manuskripter i `youtube-shorts-scripts.md`:** **{len(spec['shorts'])}**",
        "",
        "## 1. Profiltekster & kanalkonfiguration (alle 13 kanaler)",
        "",
        f"- **Kort bio (X, Bluesky, Threads, Pinterest):** {spec['bios']['short']}",
        f"- **Lang bio (Facebook, Instagram, LinkedIn, Mastodon, YouTube, Google, Telegram):** {spec['bios']['long']}",
        f"- **Pinterest-boards:** {', '.join('`' + b + '`' for b in spec['pinterest_boards'])}",
        "",
        "| Kanal | Adapter i Autopilot | Nøglefelter (`SGAP_Channel_Setup`) | Budget / Værn |",
        "| --- | --- | --- | --- |",
    ]
    for ch in ALL_13_CHANNELS:
        m = CHANNEL_META[ch]
        lines.append(f"| **{m['label']}** (`{ch}`) | `{m['adapter']}` | `{', '.join(m['keys'])}` | {m['limits']} |")
    lines.extend([
        "",
        "## 2. Verifikation og kø-indlæsning (`dry-run` som standard)",
        "",
        "```bash",
        f"# 1) Tørkørsel / kvalitets- og preflight-kontrol (0 netværkskald)",
        f"python3 tools/load_campaign.py social-packages/{domain}/queue-all-channels.json",
        "",
        f"# 2) Indlæs i køen på {domain} (kræver aktiv MCP/OAuth-forbindelse til {domain})",
        f"SGAP_SITE_HOST={domain} python3 tools/load_campaign.py social-packages/{domain}/queue-all-channels.json --post",
    ])
    if spec["meta_page_id"]:
        lines.extend([
            "",
            f"# 3) Gem og udrul Facebook Page-token ({spec['meta_page_name']} · {spec['meta_page_id']})",
            f"python3 tools/meta_connect.py --save-page-token --site {domain} --token-stdin",
            f"python3 tools/meta_connect.py --push-wp --via-novamira --site {domain}          # dry-run",
            f"python3 tools/meta_connect.py --push-wp --via-novamira --site {domain} --apply  # skriv til WP",
        ])
    lines.extend([
        "```",
        "",
        "## 3. Indholdsoversigt (3 bølger × 11 kø-kanaler + 5 Reddit + 3 Shorts)",
        "",
        "| Bølge | Artikel | Datoer | Kanaler |",
        "| --- | --- | --- | --- |",
    ])
    for idx, w in enumerate(spec["waves"], start=1):
        lines.append(f"| Bølge {idx} | [{w['topic']}]({w['url']}) | `{w['date_a']}` – `{w['date_b']}` | Alle 11 kø-kanaler |")
    lines.append("")
    return "\n".join(lines)


def render_master_readme() -> str:
    lines = [
        "# Social Media-pakker — Alle 4 Websites × Alle 13 Kanaler i Steamgears Autopilot",
        "",
        "Genereret og maskinvalideret med `tools/build_social_packages.py` og `tools/load_campaign.py` mod plugin `7.120.9`.",
        "",
        "## 1. Portefølje- og Meta Page-ID-oversigt",
        "",
        "| Website | Sprog | Facebook Graph Page-ID | Kø-opslag (11 kanaler) | Reddit-pakker | YouTube Shorts | Mappe |",
        "| --- | --- | --- | ---: | ---: | ---: | --- |",
    ]
    for domain, spec in SITES.items():
        pid = f"`{spec['meta_page_id']}` ({spec['meta_page_name']})" if spec["meta_page_id"] else "*Afventer Meta-verifikation*"
        lines.append(
            f"| `{domain}` | `{spec['language']}` | {pid} | 33 | 5 | 3 | [`{domain}/`]({domain}/PAKKE.md) |"
        )
    lines.extend([
        "| **I alt (4 sites)** | `da` + `en` | **3 verificerede side-ID'er + 1 afventende** | **132** | **20** | **12** | [`channel-profiles-4sites.json`](channel-profiles-4sites.json) |",
        "",
        "## 2. Alle 13 kanaler dækket pr. website (`4 × 13 = 52` kanalkonfigurationer)",
        "",
        "1. **Facebook Page** (`facebook` — `SGAP_Facebook` / `tools/meta_connect.py`)",
        "2. **Instagram Professional** (`instagram` — `SGAP_Instagram` + `SGAP_IG_Image`)",
        "3. **Pinterest Business** (`pinterest` — `SGAP_Pinterest`, titel <= 100, board-mapping)",
        "4. **Threads** (`threads` — `SGAP_Threads`, maks. 1 hashtag, link i tekstbudget)",
        "5. **X / Twitter** (`twitter` — `SGAP_Twitter`, 255-tegns tekstbudget + 25 tegn til link)",
        "6. **LinkedIn** (`linkedin` — `SGAP_LinkedIn`, faglig vinkel + artikelkort)",
        "7. **Bluesky** (`bluesky` — `SGAP_Bluesky`, 300 tegn inkl. link + rich-text facet)",
        "8. **Mastodon** (`mastodon` — `SGAP_Mastodon`, 500 tegn inkl. link)",
        "9. **Telegram-kanal** (`telegram` — `SGAP_Telegram`, BotFather + kanal chat-ID)",
        "10. **YouTube Shorts & Video** (`youtube` — `SGAP_YouTube`, altid `privacy='private'` ved upload)",
        "11. **Google Business Profile** (`google` — `SGAP_Publer` + `SGAP_Preflight`, 1.500 tegn inkl. link)",
        "12. **Reddit & Forum** (`reddit` — `SGAP_Reddit` + `SGAP_Forum`, Spor A manuel UTM + Spor B script-app)",
        "13. **RSS-feed & Publer-bro** (`rss_publer` — `SGAP_RSS` `/feed/steamgears-autopilot` + `SGAP_Publer`)",
        "",
        "## 3. Hurtig verifikation (0 netværkskald)",
        "",
        "```bash",
        "python3 tools/build_social_packages.py --check",
        "for s in steamgears.eu brygguiden.dk warpstorm.online photonsleep.com; do",
        "  python3 tools/load_campaign.py \"social-packages/$s/queue-all-channels.json\"",
        "done",
        "python3 tools/meta_connect.py --site-map",
        "```",
        "",
    ])
    return "\n".join(lines)


def check_compliance(domain: str, queue_payload: dict[str, Any], reddit_rows: list[dict[str, Any]], shorts_md: str) -> list[str]:
    errors: list[str] = []
    blob = json.dumps(queue_payload, ensure_ascii=False) + "\n" + json.dumps(reddit_rows, ensure_ascii=False) + "\n" + shorts_md
    low = blob.lower()

    if domain == "steamgears.eu":
        for bad in ("/shop/", " dkk", " kr.", "/go/"):
            if bad in low:
                errors.append(f"{domain}: forbudt butiks-/DKK-rest fundet ({bad!r})")
    elif domain == "brygguiden.dk":
        for bad in ("banan", "smør"):
            if bad in low:
                errors.append(f"{domain}: præferencebrud fundet ({bad!r})")
        if not any(ch in low for ch in ("æ", "ø", "å")):
            errors.append(f"{domain}: mangler dansk tekst (æ/ø/å)")
    elif domain == "photonsleep.com":
        for item in queue_payload["items"]:
            if "not medical advice" not in item["body"].lower() and "educational only" not in item["body"].lower():
                errors.append(f"{domain}: post ({item['channel']} / {item['title']}) mangler educational/not medical advice-markering")
    elif domain == "warpstorm.online":
        if "official games workshop" in low or "endorsed by games workshop" in low:
            errors.append(f"{domain}: må ikke påstå officiel Games Workshop-godkendelse")
    return errors


def build_all(write_files: bool = True) -> dict[str, Any]:
    errors: list[str] = []
    summary: dict[str, Any] = {"sites": {}, "total_queue_posts": 0, "total_reddit": 0, "total_shorts": 0}

    if write_files:
        OUT_DIR.mkdir(parents=True, exist_ok=True)
        profiles = build_channel_profiles()
        (OUT_DIR / "channel-profiles-4sites.json").write_text(
            json.dumps(profiles, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
        )
        (OUT_DIR / "README.md").write_text(render_master_readme(), encoding="utf-8")

    profiles_path = OUT_DIR / "channel-profiles-4sites.json"
    if not profiles_path.is_file():
        errors.append("Mangler social-packages/channel-profiles-4sites.json")
    else:
        prof = json.loads(profiles_path.read_text(encoding="utf-8"))
        if prof.get("total_combinations") != 52:
            errors.append(f"Forventede 52 site×kanal-kombinationer, fandt {prof.get('total_combinations')}")
        for domain in SITES:
            ch_map = ((prof.get("sites") or {}).get(domain) or {}).get("channels") or {}
            missing_ch = set(ALL_13_CHANNELS) - set(ch_map)
            if missing_ch:
                errors.append(f"{domain}: mangler kanaler i channel-profiles-4sites.json: {sorted(missing_ch)}")

    for domain, spec in SITES.items():
        site_dir = OUT_DIR / domain
        queue_payload = build_queue_payload(domain, spec)
        shorts_md = render_shorts_md(domain, spec)
        pakke_md = render_site_pakke_md(domain, spec, queue_payload)

        if write_files:
            site_dir.mkdir(parents=True, exist_ok=True)
            (site_dir / "queue-all-channels.json").write_text(
                json.dumps(queue_payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
            )
            (site_dir / "reddit-spor-a.json").write_text(
                json.dumps(
                    {
                        "site_host": domain,
                        "site_name": spec["site_name"],
                        "mode": "Spor A (manuel UTM) + Spor B (SGAP_Reddit kompatibel)",
                        "items": spec["reddit"],
                    },
                    ensure_ascii=False,
                    indent=2,
                )
                + "\n",
                encoding="utf-8",
            )
            (site_dir / "youtube-shorts-scripts.md").write_text(shorts_md, encoding="utf-8")
            (site_dir / "PAKKE.md").write_text(pakke_md, encoding="utf-8")

        # Læs fra disk ved --check så drift fanges
        q_file = site_dir / "queue-all-channels.json"
        r_file = site_dir / "reddit-spor-a.json"
        s_file = site_dir / "youtube-shorts-scripts.md"
        p_file = site_dir / "PAKKE.md"
        for required_file in (q_file, r_file, s_file, p_file):
            if not required_file.is_file():
                errors.append(f"Mangler fil: {required_file}")
        if errors:
            continue

        disk_q = json.loads(q_file.read_text(encoding="utf-8"))
        disk_r = json.loads(r_file.read_text(encoding="utf-8")).get("items") or []
        disk_s = s_file.read_text(encoding="utf-8")

        val = load_campaign.validate(disk_q, now=datetime(2026, 12, 19, 12, 0, 0), site_host=domain)
        if not val["ok"]:
            for err in val["errors"]:
                errors.append(f"{domain}: {err}")

        present_channels = {it["channel"] for it in disk_q.get("items", [])}
        if present_channels != set(QUEUE_11_CHANNELS):
            errors.append(f"{domain}: køpakken dækker ikke alle 11 kø-kanaler (mangler {sorted(set(QUEUE_11_CHANNELS) - present_channels)})")

        if len(disk_q.get("items", [])) != 33:
            errors.append(f"{domain}: forventede 33 kø-opslag, fandt {len(disk_q.get('items', []))}")
        if len(disk_r) != 5:
            errors.append(f"{domain}: forventede 5 Reddit-pakker, fandt {len(disk_r)}")
        for r_idx, r_item in enumerate(disk_r, start=1):
            if f"https://{domain}/" not in str(r_item.get("utm_url", "")) or "utm_source=reddit" not in str(r_item.get("utm_url", "")):
                errors.append(f"{domain}: Reddit #{r_idx} mangler gyldig UTM-URL")
        if disk_s.count("## Short ") != 3:
            errors.append(f"{domain}: forventede 3 YouTube Shorts-manuskripter")

        errors.extend(check_compliance(domain, disk_q, disk_r, disk_s))

        summary["sites"][domain] = {
            "meta_page_id": disk_q.get("meta_page_id"),
            "queue_posts": len(disk_q["items"]),
            "channels_validated": len(present_channels),
            "reddit_items": len(disk_r),
            "youtube_shorts": 3,
            "warnings": len(val["warnings"]),
        }
        summary["total_queue_posts"] += len(disk_q["items"])
        summary["total_reddit"] += len(disk_r)
        summary["total_shorts"] += 3

    summary["ok"] = not errors
    summary["errors"] = errors
    return summary


def selftest() -> int:
    # Verificér compliance-værnene fanger brud
    fake_sg = {"items": [{"channel": "facebook", "title": "T", "body": "Buy in our /shop/ for 99 DKK today right now!"}]}
    if not check_compliance("steamgears.eu", fake_sg, [], ""):
        print("[FEJL] steamgears.eu compliance fangede ikke /shop/ og DKK")
        return 1
    fake_ps = {"items": [{"channel": "twitter", "title": "T", "body": "Red light cures insomnia overnight without caveats!"}]}
    if not check_compliance("photonsleep.com", fake_ps, [], ""):
        print("[FEJL] photonsleep.com compliance fangede ikke manglende disclaimer")
        return 1
    res = build_all(write_files=False)
    if not res["ok"]:
        for err in res["errors"]:
            print("[FEJL]", err)
        return 1
    print(
        f"[OK] social-packages selftest: 4 sites · 52 kanalkonfigurationer · "
        f"{res['total_queue_posts']} kø-opslag · {res['total_reddit']} Reddit-pakker · "
        f"{res['total_shorts']} YouTube Shorts · 0 fejl"
    )
    return 0


def main() -> int:
    ap = argparse.ArgumentParser(description="Byg og verificér komplette social media-pakker (4 sites × 13 kanaler).")
    ap.add_argument("--build", action="store_true", help="skriv alle filer i social-packages/ og verificér")
    ap.add_argument("--check", action="store_true", help="verificér eksisterende filer i social-packages/")
    ap.add_argument("--selftest", action="store_true", help="kør offline værn- og pakkekontrol")
    args = ap.parse_args()

    if args.selftest:
        return selftest()
    if args.build:
        res = build_all(write_files=True)
        print(json.dumps(res, ensure_ascii=False, indent=2))
        return 0 if res["ok"] else 1
    if args.check:
        res = build_all(write_files=False)
        print(json.dumps(res, ensure_ascii=False, indent=2))
        return 0 if res["ok"] else 1

    ap.print_help()
    return 2


if __name__ == "__main__":
    raise SystemExit(main())
