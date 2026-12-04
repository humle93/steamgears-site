---
description: Implementér projektets roadmap autonomt med tests og dokumenteret fremdrift
---
# /gsd — humle93/steamgears-site

Arbejd på dette repository. $ARGUMENTS kan afgrænse en opgave; uden argumenter følges hele roadmap.

Læs AGENTS.md, CLAUDE.md (hvis tilgængelig), docs/agent-profil.md, projektstatus.json, docs/roadmap.md og plugins/steamgears-autopilot/ROADMAP.md. Prioritér plugin-CI, social integrationer, SEO og mobil UX efter aktuelle dokumenter. Opdater status via projektstatus.py --update og verificér --check; ændr aldrig AUTO-blokke manuelt.

1. Kontrollér git-status, aktuelle branches, CI og eksisterende ændringer. Bevar andres arbejde; brug separat branch.
2. Kortlæg åbne roadmap-punkter og afhængigheder. Vælg højeste prioritet, der kan gennemføres sikkert.
3. Implementér konkret kode, tests, indhold eller dokumentation. Stop ikke ved en analyse. Foretræk gratis løsninger og mobil-first.
4. Kør relevante tests, lint og sikkerhedskontroller; ret fejl og gentag. WordPress-indhold forbliver kladder; ingen automatisk live-publicering eller ændringer af credentials, betalinger eller adgangsrettigheder.
5. Commit og push verificerede ændringer, opret eller opdater PR og kontrollér CI. Ingen påstande om grøn CI uden bevis.
6. Opdatér roadmap og dokumenteret status. Angiv før/efter-procent kun med målbart grundlag; 100% kræver verifikation.
7. Registrér blokeringer, ejerhandling og næste skridt; fortsæt med næste ublokerede punkt inden for sessionens muligheder. Rapportér commits, tests, PR, resterende arbejde og blokeringer. Ingen falske løfter om baggrundsarbejde.

Bevar alle eksisterende projektspecifikke regler. Kommandoen giver ikke yderligere adgang eller tilladelser.

Steamgears: følg commit-besked-værnet før push. Angiv Modul, Før, Efter, Δ og Grundlag baseret på projektstatus.json. Ved uændret roadmapstatus bruges samme dokumenterede procent og Grundlag: ingen ændring. Kør tools/commit_check.py før commit; release-tags må aldrig genbruges eller ændres for at få en dokumentations-PR grøn.
