# Tests - kort indgang

_Opdateret 2026-12-11 på `a601eb0049c1ed14cc5a8f5a8b301c5732903745`, plugin `7.119.0`._

Det samlede, autoritative testkort er [TESTING.md](TESTING.md). Denne fil bevares for eksisterende links og gentager ikke historiske resultater som nye målinger.

Målt i dette pas:

- `python3 projektstatus.py --selftest`: 28 checks bestået.
- `python3 tools/commit_check.py --selftest`: 30 fixtures og 6 register-fixtures bestået.
- `python3 tools/gsd_manager.py --selftest`: 8/8 bestået.
- `python3 projektstatus.py --check`: statusregnestykker og AUTO-blokke stemmer.

PHP CLI var ikke på PATH, så PHP-smoke, PHP-lint og WordPress E2E er ikke kørt lokalt. GitHub CI-beviser har eget commit, tidspunkt og scope; se TESTING frem for at genbruge gamle smoke-tal som et nyt resultat.
