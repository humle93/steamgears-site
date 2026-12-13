# Gendannelsesprøve for steamgears.eu

13. december 2026 · S5.8 og S5.11

Den seneste godkendte prøve gendannede **285 af 285 tabeller med samme rækkeantal** på **11 sekunder**. Alle 285 midlertidige tabeller og fire visninger blev ryddet op. En separat kontrol i databasen fandt **0 rester**. 31-dagesværnet består med næste frist **13. januar 2027**.

| Prøve | Komprimeret dump | Gendannelse | Tabeller | Rækkeafvigelser | Mangler | Rester |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 13/12, første forsøg | 8 455 063 bytes | 11 s | 285 af 285 | 2 | 0 | 0 |
| 13/12, andet forsøg | 8 458 239 bytes | 11 s | 285 af 285 | 0 | 0 | 0 |

## Gennemførelse

Ejeren godkendte en prøve via Novamira. Før første forsøg bekræftede et læseopslag, at testpræfikset var ledigt, og at der var 289 produktionsobjekter. Prøven gendannede dumpet under testpræfikset i den eksisterende database. Tolv objekter uden det aktive WordPress-præfiks blev udeladt fra dumpet. Der var 289 produktionsobjekter ved efterkontrollen, og testpræfikset var igen tomt.

Det første forsøg havde to rækkeafvigelser. Før andet forsøg blev der tilføjet midlertidig diagnostik til at identificere tabeller med afvigelser, og den første statusforespørgsel blev udsat i 30 sekunder. Andet forsøg havde nul rækkeafvigelser. Årsagen til afvigelserne i første forsøg er uafklaret. Begge målinger er bevaret i historikken.

## Åbne acceptkriterier

- **Staging og opbevaring.** TLS for `staging.steamgears.eu` fejler på værtsnavnet. Simply beskriver daglig backup med 30 dages opbevaring. Kontoens gendannelsespunkter og en prøve til staging afventer kontrol. [Simplys backupsupport](https://www.simply.com/dk/support/faq/general/121-genskabelse-af-filer-data/)
- **Mail-DNS.** Både Google og Cloudflare returnerede en DKIM-nøgle via `simplycom2._domainkey`. `simplycom1` peger på `dkim1.simply.com`, som ikke gav en nøgle. DMARC bruger Simplys `p=reject` og sender rapporter til `robot.simply.com`. Acceptkravet om rapporter til projektets egen adresse udestår. [Simplys mail-DNS](https://www.simply.com/dk/support/faq/mail/136-spf-dkim-og-dmarc/)
- **GitHub.** Repoet er offentligt og kan bruge branch protection på GitHub Free. API'et viser hverken branch protection eller aktive regler på `main`. En automatisk backupprøve afventer de fire `DB_*`-secrets. [GitHubs branch protection](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches)

Miljøprojektet står på 1,9 af 3,15 udviklerdage (60,3 %).

Kilder er [første prøve](../../reports/db-drill-2026-12-13.json), [anden prøve](../../reports/db-drill-2026-12-13-retry.json) og [backuphistorikken](../../reports/db-drill-history.json).
