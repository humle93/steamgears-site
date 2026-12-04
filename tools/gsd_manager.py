#!/usr/bin/env python3
"""Read-only GSD work queue. Does not publish, deploy, mutate status or run shell commands."""
import argparse
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
# Explicit gates, not inferred permissions. Unknown work stays in review.
LIVE = {"p98", "p11", "p31", "p32", "p33", "p34", "p35", "p36", "p37"}
PAUSED = {"bilinterioer"}

def queue(data):
    result = []
    for project in data["projects"]:
        for module in project["modules"]:
            if module["done"] >= module["total"]:
                continue
            pid, mid = project["id"], module["id"]
            if pid in PAUSED:
                state, gate = "paused", "Projekt på pause"
            elif pid == "plugin" and mid in LIVE:
                state, gate = "blocked", "Autoriseret live-verifikation; genmål version først"
            elif pid in {"forum", "miljoe", "cirla", "brygguiden"} and project.get("blocked_by"):
                state, gate = "blocked", project["blocked_by"]
            else:
                state, gate = "review", "Undersøg konkrete acceptkriterier før implementering"
            result.append({"project": pid, "module": mid, "name": module["name"],
                           "state": state, "gate": gate, "done": module["done"],
                           "total": module["total"]})
    return sorted(result, key=lambda row: ({"review": 0, "blocked": 1, "paused": 2}[row["state"]], row["project"], row["module"]))

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--status", type=Path, default=ROOT / "projektstatus.json")
    parser.add_argument("--json", action="store_true")
    args = parser.parse_args()
    rows = queue(json.loads(args.status.read_text(encoding="utf-8")))
    if args.json:
        print(json.dumps(rows, ensure_ascii=False, indent=2))
    else:
        for row in rows:
            print(f"{row['state']:8} {row['project']}/{row['module']} {row['done']:g}/{row['total']:g} — {row['name']}")
            print(f"         {row['gate']}")
        candidate = next((row for row in rows if row["state"] == "review"), None)
        print("Næste: " + (candidate["name"] if candidate else "Uafhængig kodeaudit/test; live-gates kræver målinger."))
    return 0

if __name__ == "__main__":
    raise SystemExit(main())
