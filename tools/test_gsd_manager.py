import unittest
from gsd_manager import queue

def project(pid, mid, done=0, total=1, blocked=None):
    return {"id": pid, "blocked_by": blocked, "modules": [{"id": mid, "name": mid, "done": done, "total": total}]}

class ManagerTests(unittest.TestCase):
    def test_completed_omitted(self):
        self.assertEqual(queue({"projects": [project("plugin", "p31", 1)]}), [])
    def test_live_and_pause_not_candidates(self):
        rows = queue({"projects": [project("bilinterioer", "b8"), project("plugin", "p37"), project("new", "x")]})
        self.assertEqual([r["state"] for r in rows], ["review", "blocked", "paused"])
    def test_project_gate(self):
        rows = queue({"projects": [project("forum", "f6", blocked="token")]})
        self.assertEqual((rows[0]["state"], rows[0]["gate"]), ("blocked", "token"))

    def test_paused_cirla_overrides_token_gate(self):
        rows = queue({"projects": [project("cirla", "c7", blocked="token")]})
        self.assertEqual((rows[0]["state"], rows[0]["gate"]), ("paused", "Projekt på pause"))

    def test_relaunch_respects_owner_gate(self):
        rows = queue({"projects": [project("relaunch", "r4", blocked="Owner gate"),
                                  project("relaunch", "r5", blocked="Owner gate")]})
        self.assertEqual([(r["module"], r["state"], r["gate"]) for r in rows],
                         [("r4", "blocked", "Owner gate"), ("r5", "blocked", "Owner gate")])

    def test_phase_three_live_gates_do_not_dispatch(self):
        rows = queue({"projects": [project("plugin", m) for m in
                                  ("p41", "p43", "p44", "p45", "p46", "p48")]})
        self.assertEqual([r["module"] for r in rows if r["state"] == "blocked"],
                         ["p41", "p43", "p44", "p45", "p46"])
        self.assertEqual([r["module"] for r in rows if r["state"] == "review"], ["p48"])
    def test_unknown_module_requires_review(self):
        self.assertEqual(queue({"projects": [project("plugin", "future") ]})[0]["state"], "review")

    def test_completed_but_explicitly_unverified_remains_blocked(self):
        p = project("plugin", "p25", 1)
        p["modules"][0]["verified"] = False
        rows = queue({"projects": [p]})
        self.assertEqual([(r["module"], r["state"]) for r in rows], [("p25", "blocked")])
    def test_verified_completed_is_omitted(self):
        p = project("plugin", "p25", 1)
        p["modules"][0]["verified"] = True
        self.assertEqual(queue({"projects": [p]}), [])
    def test_unverified_completed_paused_remains_paused(self):
        p = project("bilinterioer", "b8", 1)
        p["modules"][0]["verified"] = False
        self.assertEqual([r["state"] for r in queue({"projects": [p]})], ["paused"])

if __name__ == "__main__":
    unittest.main(verbosity=2)
