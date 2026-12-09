# Gratis AI-rotation i Steamgears Autopilot Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pluginnets tekst-AI (generering, Content Studio, chat, editor) kører på OpenRouters gratis modeller med rotation, så `MWAPI: HTTP 401` ikke længere stopper genereringen.

**Architecture:** Ny klasse `SGAP_OpenRouter` i `plugins/steamgears-autopilot/includes/openrouter.php` (nøgle, gratis modelkatalog, karantæne i en transient). `SGAP_AI::chat_completions()` sender til `SGAP_OpenRouter::chat()`, når `ai_provider` er `openrouter_free`; ellers den uændrede MWAPI-vej. Alle 13 kaldesteder går allerede gennem `chat_completions()`/`chat_call()`/`json_call()`, så de skifter med.

**Tech Stack:** PHP 8, WordPress HTTP API (`wp_remote_get/post`), transients, `plugins/tests/smoke.php`-harnessen.

**Spec:** `command-center/docs/superpowers/specs/2026-12-09-gratis-ai-rotation-design.md`

## Global Constraints

- Plugin-version: næste minor efter `main` (7.114.0, hvis main stadig er 7.113.x) i headeren + `SGAP_VERSION` + changelog efter repoets egne regler i `AGENTS.md`.
- Nøgle: setting `openrouter_api_key`, renset med `SGAP_AI::bearer()`; kan også sættes som konstant via `SGAP_Settings::constant_name()`.
- Endpoint og headers som i specen; `redirection => 0` som MWAPI-kaldet.
- Karantæne 10 min. for 402/408/429/5xx; 401/403 stopper rotationen og tæller som afvist nøgle i den eksisterende key-stop (7.112.0).
- Højst 4 modeller pr. kald; `openrouter/free` altid sidst.
- Dansk/engelsk UI som resten af pluginnet; ingen ændring af MWAPI-billedvejen.

## Review Focus

- **Afvist nøgle:** 401 → én fejl, ingen rotation, eksisterende key-stop-rapport siger "indsæt en ny nøgle" → `deploy`/`key-stop`-check.
- **Alle modeller i karantæne:** én linje i selvtjekket, ingen kald → check `7.114 openrouter: all cooling = no call`.
- **`response_format` afvist af en gratis model:** næste model prøves, ikke hele kørslen stoppet.
- **Katalog kan ikke hentes:** sidste liste eller kun `openrouter/free`.
- **Ingen OpenRouter-nøgle:** MWAPI-vejen er præcis som i dag (eksisterende MWAPI-checks uændret grønne).

---

### Task 1: `SGAP_OpenRouter` — nøgle og katalog

**Files:** Create `plugins/steamgears-autopilot/includes/openrouter.php`; Modify `steamgears-autopilot.php` (require), `includes/keys.php` (`PROVIDERS['openrouter']`, `CACHE_MAP`); Test `plugins/tests/openrouter.php` (required fra `smoke.php`).

**Interfaces:**
- Produces: `SGAP_OpenRouter::api_key(): string`, `::configured(): bool`, `::free_models(bool $fresh = false): string[]` (transient `sgap_openrouter_free_models`, 12 t).

- [ ] Tests (kun gratis pris 0/0 + `:free`; cache; fallback til `['openrouter/free']`) → kør `php plugins/tests/smoke.php` → FAIL → implementér → PASS → commit.

### Task 2: Rotation

**Files:** Modify `includes/openrouter.php`; Test `plugins/tests/openrouter.php`

**Interfaces:**
- Consumes: Task 1.
- Produces: `SGAP_OpenRouter::chat(array $body, int $timeout = 120, string $who = 'OpenRouter'): array|WP_Error` (samme dekodede form som `SGAP_AI::chat_completions()`); karantæne i transient `sgap_openrouter_cooldown` (model => udløb).

- [ ] Tests (næste model pr. kald; 429 → karantæne + næste; 401 → stop; alle i karantæne → `WP_Error` uden kald; maks. 4) → FAIL → implementér → PASS → commit.

### Task 3: Kobling, indstilling og version

**Files:** Modify `includes/generator.php` (`SGAP_AI::provider()`, `model()`, `api_key()`, `provider_name()`, `chat_completions()`), `includes/setup.php` (valg *Settings → AI*: "OpenRouter gratis (rotation)" / "MWAPI"), version + changelog.

- [ ] Tests (med OpenRouter-nøgle og valgt gratis går `json_call()` til OpenRouter; uden nøgle er MWAPI-vejen uændret; key-stop tæller 401 fra OpenRouter) → FAIL → implementér → kør hele `php plugins/tests/smoke.php` → 0 FAIL → commit → PR. Udgivelse (`release.yml`) bekræftes af et menneske.

## Uden for planen

- Live-test kræver en OpenRouter-nøgle i pluginnet på hvert site.
- Billeder (MWAPI/OpenAI) er uændrede.
