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
        self.assertEqual(rows[0]["gate"], "token")
    def test_cirla_pause_overrides_owner_gate(self):
        rows = queue({"projects": [project("cirla", "c7", blocked="token")]})
        self.assertEqual((rows[0]["state"], rows[0]["gate"]), ("paused", "Projekt på pause"))
    def test_relaunch_owner_gate(self):
        for mid in ("r4", "r5"):
            with self.subTest(mid=mid):
                rows = queue({"projects": [project("relaunch", mid, blocked="owner")]})
                self.assertEqual((rows[0]["state"], rows[0]["gate"]), ("blocked", "owner"))
    def test_phase_three_live_gates(self):
        for mid in ("p41", "p43", "p44", "p45", "p46"):
            with self.subTest(mid=mid):
                self.assertEqual(queue({"projects": [project("plugin", mid)]})[0]["state"], "blocked")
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
