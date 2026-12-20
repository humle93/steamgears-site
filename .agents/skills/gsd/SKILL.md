---
name: gsd
description: Get Shit Done (GSD), the spec-driven development loop: discuss a phase, plan it, execute with atomic commits, verify against the brief, ship, and keep state in a .planning/ folder that survives between sessions. Use when the user asks for GSD, spec-driven/phase-based development, a project roadmap from an idea, or wants a feature planned and shipped in disciplined phases rather than one long improvisation.
---

# Get Shit Done (GSD)

A lightweight spec-driven development system. Work happens in bounded **phases** inside a **milestone**, and every phase moves through the same loop:

**Discuss → Plan → Execute → Verify → Ship**

State lives in a `.planning/` folder in the project, so the loop survives context resets, new sessions and new machines. Never rely on remembering the conversation: read the files.

## When to use this

Use GSD when the work is big enough that context rot or lost decisions would hurt: a new project, a feature with several moving parts, a migration, a bug that nobody can pin down.

Do **not** wrap tiny work in the loop. A typo, a one-line tweak or a question gets answered directly. Match ceremony to size.

## Trigger phrases

The user may say any of these. Treat them as the matching step below, not as literal commands to type:

- "gsd new project" / "start a project with gsd" → new project
- "gsd onboard" / "gsd on this repo" → onboard an existing codebase
- "gsd discuss" → discuss the current phase
- "gsd plan" → plan the current phase
- "gsd execute" / "gsd run it" → execute the plans
- "gsd verify" → verify the phase
- "gsd ship" → ship it
- "gsd next" / "where were we" → read `STATE.md` and do the next unfinished step
- "gsd quick <task>" → ad-hoc task with GSD guarantees (light loop, no roadmap)
- "gsd debug <bug>" → systematic debugging with a persistent session file

If the user just says "gsd", read the active workstream's `STATE.md` (see below) and offer the next step in one sentence.

## I dette repo (steamgears-site)

- **Aktiv workstream:** `.planning/active-workstream` indeholder navnet (fx `social-pakker`). State ligger i `.planning/workstreams/<navn>/STATE.md`, og `.planning/state.json` er den maskinelle oversigt. Default-workstreamen ligger i `.planning/workstreams/default/`. Opret ikke en ny workstream, der overskriver default-roadmappet.
- **Arbejdskøen:** `python3 tools/gsd_manager.py` viser åbne punkter fra `projektstatus.json` (review → blocked → paused). Brug `--selftest`, `--project <id>` og `--state <review|blocked|paused>`; den er read-only og må ikke ændre status.
- **Repoets regler vinder:** [`AGENTS.md`](../../../AGENTS.md) gælder altid. Hvert pas melder `Modul / Før / Efter / Δ / Grundlag` ud fra `projektstatus.json` via `projektstatus.py --update` (aldrig håndskrevne AUTO-blokke), commit-beskeden tjekkes af `tools/commit_check.py`, og alt arbejde committes og pushes til `main` i samme tur.
- **Draft-first:** intet publiceres live, deployes eller ændres på sitet uden ejerens godkendelse. Blokerede og pausede projekter (fx KABINE) tæller ikke som fremgang.

## The `.planning/` folder

```
.planning/
  PROJECT.md          what this is, who it's for, what it must do
  REQUIREMENTS.md      numbered requirements (REQ-1, REQ-2 …)
  ROADMAP.md           milestones and the ordered phases inside them, each with a one-sentence goal
  STATE.md             the navigation layer: active milestone/phase, which plan is next
  config.json          small settings (e.g. tdd_mode)
  research/            RESEARCH.md per phase — ecosystem findings, chosen libraries
  codebase/            map of an existing repo (onboarding)
  phases/<NN>-<slug>/
    CONTEXT.md         decisions captured in discuss: libraries, error handling, edge cases
    UI-SPEC.md         optional design contract for visual phases
    PLAN-01.md …       one bounded unit of work each: files to touch, exact changes, acceptance criteria
    VERIFICATION.md     what was checked, what passed, what was missing
    SUMMARY.md          what actually got built
```

Rules for these files: short, dated, and written for a reader with no memory of this conversation. Update `STATE.md` at the end of every step — it is the first thing any future session reads.

## The loop, step by step

### 1. Discuss
Goal: pin down *how* to build it before planning *what* to build.
Ask a handful of sharp questions — library choices, error-handling strategy, data model, edge-case behaviour, what is explicitly out of scope. Keep it a conversation, a few minutes, not a spec-writing exercise. Write the answers as decisions into `phases/<NN>-<slug>/CONTEXT.md`.
Good decision entries are short and testable: "Use Postgres + Drizzle, not Prisma", "Failed webhooks retry 3× with backoff, then land in a dead-letter table".

### 2. Plan
Research first, then decompose.
- Investigate the ecosystem and record findings in `research/RESEARCH.md` (or the phase folder's `RESEARCH.md`): which package, which version, what pitfalls.
- Break the phase into plans small enough that one fresh session can execute each: files to touch, specific changes, acceptance criteria, and a dependency order (which plans can run in parallel, which must wait).
- Then check the plans against `CONTEXT.md` and the phase goal. Ambiguity caught here is cheap; ambiguity caught during execution is expensive. If a plan would force the executor to guess, fix the plan.

A good phase can be stated in one sentence and has a definition of done someone else could check. "Add HMAC-SHA256 signature validation middleware" is a good phase scope. "Build the authentication system" usually is not — it holds several independent concerns that deserve their own phases. "Fix the typo in the README" is below the threshold; do it directly.

### 3. Execute
Run the plans in dependency order. For each plan:
- Read only what the plan and `CONTEXT.md` require — that is the point of writing them down.
- Make the changes the plan lists. If reality contradicts the plan (an API differs, a file isn't where it was described), fix the plan first, then continue.
- Commit atomically: one commit per completed task in the plan, with a message saying what changed and why, referring to the phase and requirement where possible. Never bundle unrelated work.
- Append a short entry to the phase `SUMMARY.md`: what changed, what was decided on the fly, what is left.
- Update `STATE.md`: which plans are done, what is next.

Never silently expand scope. If a plan turns out to need something outside the phase, note it and raise it instead of building it.

### 4. Verify
Verification is not "the tests still pass". After execution, compare built work against the brief:
- Requirement coverage: is every `REQ-n` this phase claimed actually addressed?
- Decision coverage: were the choices in `CONTEXT.md` actually implemented, or quietly replaced?
- Goal alignment: does the phase do what its one-sentence goal said, no more and no less?
- Evidence: run the relevant check (build, typecheck, focused test) and record the exact command and its result.

Write `VERIFICATION.md`: what was checked, what passed, what failed, what could not be checked (and why). Failures become fix plans, not excuses. Never report a check as passing when it was skipped or unavailable — say so plainly.

### 5. Ship
When verification is clean:
- Confirm `ROADMAP.md` shows the phase complete and `STATE.md` agrees.
- Make the change set tidy and readable; if the user asked for a PR, open it with a body drawn from the phase artifacts (goal, decisions, plans, verification).
- Archive the phase folder if the project wants it, mark the phase complete, and pick the next phase.
- Then start the loop again for the next phase — or stop and report if the milestone is done.

Ask before anything irreversible: pushing, publishing, deploying, deleting. Shipping code is not permission to deploy it.

## Modes for smaller work

- **quick** — an ad-hoc task with the loop's guarantees at a smaller scale: state the task, note the approach, do it, check it, report. Skip the roadmap and phase folders unless the work grows. Keep a short entry in `.planning/quick/` if a `.planning/` folder already exists.
- **debug** — systematic debugging with a persistent session file in `.planning/debug/<slug>.md`: symptoms, evidence gathered, hypotheses, what was eliminated, current focus, resolution. Write a failing test before the fix when the project supports it. Never guess-and-patch; each round must eliminate a hypothesis.
- **onboard** — for an existing codebase: map the structure into `.planning/codebase/` (entry points, key modules, tests, build and run commands), then build PROJECT / REQUIREMENTS / ROADMAP from what exists, not from what the README claims.

## Habits that make GSD work

- Read before writing: at the start of any step, read the active workstream's `STATE.md` and the current phase's `CONTEXT.md`.
- Keep the main session's context lean: for long work, delegate research or isolated implementation to subagents when the environment has them, and have them write results to files.
- One phase at a time. Resist the urge to plan a whole milestone in one sitting.
- Write down every decision that would be expensive to rediscover.
- Prefer small phases. When in doubt, split.
- If the user is non-technical, run the loop quietly and describe it in plain words: what we're building, the plan, what got made, what was checked, what's next.
