#!/usr/bin/env python3
"""Read-only GSD work queue. Does not publish, deploy, mutate status or run shell commands."""
import argparse
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
# Explicit gates, not inferred permissions. Unknown work stays in review.
LIVE = {"p98", "p11", "p31", "p32", "p33", "p34", "p35", "p36", "p37", "p41", "p43", "p44", "p45", "p46"}
PAUSED = {"bilinterioer", "cirla"}

def queue(data):
    result = []
    for project in data["projects"]:
        for module in project["modules"]:
            unverified_complete = module["done"] >= module["total"] and module.get("verified") is False
            if module["done"] >= module["total"] and not unverified_complete:
                continue
            pid, mid = project["id"], module["id"]
            if pid in PAUSED:
                state, gate = "paused", "Projekt på pause"
            elif unverified_complete or (pid == "plugin" and mid in LIVE):
                state, gate = "blocked", "Autoriseret live-verifikation; genmål version først"
            elif pid in {"forum", "miljoe", "brygguiden", "relaunch"} and project.get("blocked_by"):
                state, gate = "blocked", project["blocked_by"]
            else:
                state, gate = "review", "Undersøg konkrete acceptkriterier før implementering"
            result.append({"project": pid, "module": mid, "name": module["name"],
                           "state": state, "gate": gate, "done": module["done"],
                           "total": module["total"]})
    return sorted(result, key=lambda row: ({"review": 0, "blocked": 1, "paused": 2}[row["state"]], row["project"], row["module"]))


def select(data, project=None, state=None):
    if project is not None and not any(p["id"] == project for p in data["projects"]):
        raise ValueError(f"Ukendt projekt: {project}")
    return [row for row in queue(data)
            if (project is None or row["project"] == project)
            and (state is None or row["state"] == state)]


def selftest():
    def project(pid, modules, blocked_by=None):
        return {"id": pid, "blocked_by": blocked_by, "modules": [
            {"id": mid, "name": mid, "done": done, "total": total}
            for mid, done, total in modules]}
    data = {"projects": [project("plugin", [("p37", 0.08, 0.1), ("p38", 0, 1), ("p0", 1, 1)]),
                         project("bilinterioer", [("b8", 2, 2.5)]),
                         project("forum", [("f6", 0, 1)], "Reddit-adgang"),
                         project("site", [("s0", 1, 1)])]}
    before = json.dumps(data, sort_keys=True)
    rows = select(data)
    checks = [
        [r["state"] for r in rows] == ["review", "blocked", "blocked", "paused"],
        [r["module"] for r in select(data, "plugin")] == ["p38", "p37"],
        [r["module"] for r in select(data, "plugin", "blocked")] == ["p37"],
        select(data, "site") == [],
        select(data, "plugin", "paused") == [],
        any(r["gate"] == "Reddit-adgang" for r in rows),
        json.dumps(data, sort_keys=True) == before,
    ]
    try:
        select(data, "unknown")
    except ValueError:
        checks.append(True)
    else:
        checks.append(False)
    gates = {"projects": [project("cirla", [("c7", 0, 1)]),
                          project("relaunch", [("r4", 0, 1), ("r5", 0, 1)], "Owner gate"),
                          project("plugin", [("p41", 0, 1), ("p43", 0, 1), ("p44", 0, 1),
                                             ("p45", 0, 1), ("p46", 0, 1), ("p48", 0, 1)])]}
    gate_before = json.dumps(gates, sort_keys=True)
    checks.extend([
        [r["module"] for r in select(gates, "cirla", "paused")] == ["c7"],
        [r["module"] for r in select(gates, "relaunch", "blocked")] == ["r4", "r5"],
        [r["module"] for r in select(gates, "plugin", "blocked")] == ["p41", "p43", "p44", "p45", "p46"],
        [r["module"] for r in select(gates, state="review")] == ["p48"],
        json.dumps(gates, sort_keys=True) == gate_before,
    ])
    for i, passed in enumerate(checks, 1):
        if not passed:
            raise AssertionError(f"GSD selftest {i} fejlede")
    print(f"GSD selftest: {len(checks)}/{len(checks)} PASS")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--status", type=Path, default=ROOT / "projektstatus.json")
    parser.add_argument("--json", action="store_true")
    parser.add_argument("--project", help="Filtrér på projekt-id")
    parser.add_argument("--state", choices=("review", "blocked", "paused"), help="Filtrér på gate")
    parser.add_argument("--selftest", action="store_true", help="Kør offline-regressionstjek")
    args = parser.parse_args()
    if args.selftest:
        selftest()
        return 0
    try:
        rows = select(json.loads(args.status.read_text(encoding="utf-8")), args.project, args.state)
    except ValueError as exc:
        parser.error(str(exc))
    if args.json:
        print(json.dumps(rows, ensure_ascii=False, indent=2))
    else:
        for row in rows:
            print(f"{row['state']:8} {row['project']}/{row['module']} {row['done']:g}/{row['total']:g} — {row['name']}")
            print(f"         {row['gate']}")
        candidate = next((row for row in rows if row["state"] == "review"), None)
        print("Næste: " + (candidate["name"] if candidate else "Ingen review-opgaver i det valgte udsnit; live-gates kræver målinger."))
    return 0

if __name__ == "__main__":
    raise SystemExit(main())
