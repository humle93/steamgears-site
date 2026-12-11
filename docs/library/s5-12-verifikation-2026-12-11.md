# S5.12 — Backup og gendannelse

steamgears.eu · 11. december 2026

S5.12 står på **66,7 %** (0,10 af 0,15 d). S5 samlet står på **60,3 %** (1,90 af 3,15 d). Den senest verificerede produktionsøvelse er fra 9. november. En nyere UpdraftPlus-dump fra 10. december fremgår af relaunch-dokumentationen. Dens gendannelse afventer verifikation.

## Målinger

| Kontrol | Resultat |
| --- | --- |
| [Actions 48597463566](https://github.com/humle93/steamgears-site/actions/runs/48597463566) | Historikken var 31 dage gammel og bestod. Produktionsøvelsen blev sprunget over. |
| [Actions 48681977932](https://github.com/humle93/steamgears-site/actions/runs/48681977932) og [48712432661](https://github.com/humle93/steamgears-site/actions/runs/48712432661) | Produktionskonfigurationen var ufuldstændig. Begge kørsler sprang øvelsen over, og fristværnet afviste den 32 dage gamle rapport. |
| [Actions 48712765840](https://github.com/humle93/steamgears-site/actions/runs/48712765840) | Den seedede MySQL-fixture verificerede 3 524 aktive rækker. |
| Lokal verifikation | 46 backup-tests og 15 guard-tests bestod. En isoleret MySQL 8.4.13-fixture brugte værtsnavnsverificeret TLS og gendannede 3 524 rækker på 0,3 s med fuld paritet og 0 rester. Forkert præfiks og eksisterende scratch-objekter blev afvist. |

## Drift og adgang

Produktionsjobbet kræver en frisk måling med RTO under 300 s. Historikkontrollen har sin egen jobstatus. Push udløser ingen produktionsøvelse. Den eksisterende månedlige kørsel og manuel start fra `main` er bevaret.

Simply dokumenterer daglig backup med 30 dages opbevaring og TLS på port 3306. Standardwebhotellet giver ifølge Simply hverken selvbetjening af ekstra brugere eller IP-allowliste. Det konkrete hostingarkiv og effektive DB-grants afventer autoriseret kontoindsigt. Fra Cloud blev TCP-forbindelsen afvist, og staging-adressen omdirigerede til produktion.

GitHub bekræftede, at `main` er ubeskyttet uden aktive rulesets. Den tilsluttede integration fik HTTP 403 på Actions-secrets, public key og variabler. De næste trin er en egnet særskilt DB-konto eller et isoleret restore-mål, TLS og grants fra den relevante runner, sikker opsætning af secrets og en godkendt produktionsøvelse.

- [Køreplan og rettigheder](../release-og-rollback.md#33-data)
- [Simplys MySQL-dokumentation](https://www.simply.com/dk/support/faq/mysql/5-administration-af-mysql-database/)
- [Simplys dokumentation for backupopbevaring](https://www.simply.com/dk/support/faq/general/121-genskabelse-af-filer-data/)
