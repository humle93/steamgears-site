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
        rows = queue({"projects": [project("cirla", "c7", blocked="token")]})
        self.assertEqual(rows[0]["gate"], "token")
    def test_unknown_module_requires_review(self):
        self.assertEqual(queue({"projects": [project("plugin", "future") ]})[0]["state"], "review")

if __name__ == "__main__":
    unittest.main(verbosity=2)
