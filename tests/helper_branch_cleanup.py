#!/usr/bin/env python3
"""Exercise branch cleanup entirely offline with synthetic GitHub responses."""

import contextlib
import io
import json
from pathlib import Path
import sys
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / ".github/scripts"))
import cleanup_helper_branches as cleanup
import sync_helper_consumers as sync

REPO = "Burki24/Example"
SHA = "a" * 40
BOT = "burki24-helper-sync[bot]"


class CleanupTests(unittest.TestCase):
    def setUp(self):
        self.branch = "helper-sync/helper-bundle-v3.34.1"
        self.bases = {"dev"}
        self.pr = {
            "number": 17, "merged": True, "merged_at": "2027-01-01", "state": "closed",
            "commits": 1, "changed_files": 1, "title": "CHORE: Update HelperBundle to v3.34.1",
            "base": {"ref": "dev", "repo": {"full_name": REPO}},
            "head": {"ref": self.branch, "sha": SHA, "repo": {
                "full_name": REPO, "node_id": "repo-id", "default_branch": "main",
            }},
            "user": {"login": BOT, "type": "Bot"},
        }
        self.commit = {"sha": SHA, "author": {"login": BOT}, "commit": {"message": self.pr["title"]}}
        self.files = [{"filename": "libs/helper/manifest.json"}]
        self.pulls = [self.pr]
        self.open = {"base": [], "head": []}
        self.enterContext(patch.object(sync, "api", side_effect=self.api))
        self.enterContext(patch.object(cleanup, "api", side_effect=self.api))
        self.mutation = self.enterContext(patch.object(cleanup, "graphql", return_value={
            "updateRefs": {"clientMutationId": f"helper-cleanup-{SHA}"}
        }))

    def api(self, method, path):
        self.assertEqual(method, "GET")
        prefix = f"/repos/{REPO}"
        self.assertTrue(path.startswith(prefix))
        route = path.removeprefix(prefix)
        if route.startswith("/pulls?state=all&head=Burki24%3Ahelper-sync%2F"):
            return self.pulls
        if route == "/pulls/17":
            return self.pr
        if route == "/pulls/17/files?per_page=100&page=1":
            return self.files
        if route == f"/commits/{SHA}":
            return self.commit
        for key in self.open:
            if route.startswith(f"/pulls?state=open&{key}="):
                return self.open[key]
        self.fail(f"Unexpected request {route}")

    def check(self, apply=True):
        return cleanup.cleanup(REPO, self.bases, self.branch, SHA, apply)

    def test_preview_then_atomic_deletion_after_delayed_merge(self):
        with patch.dict(self.pr, state="open", merged=False, merged_at=None):
            self.assertEqual(self.check(), "kept")
        self.assertEqual(self.check(apply=False), "would delete")
        self.mutation.assert_not_called()
        self.assertEqual(self.check(), "deleted")
        self.mutation.assert_called_once_with(cleanup.DELETE_REF, {"input": {
            "repositoryId": "repo-id",
            "clientMutationId": f"helper-cleanup-{SHA}",
            "refUpdates": [{"name": f"refs/heads/{self.branch}", "beforeOid": SHA, "afterOid": "0" * 40}],
        }})

    def test_secondary_line_and_single_helper_require_exact_target(self):
        self.branch = "helper-sync/dev-9-1/visu-toolkit-helper-v1.3.0"
        self.pr["base"]["ref"] = "dev_9.1"
        self.pr["head"]["ref"] = self.branch
        self.pr["title"] = self.commit["commit"]["message"] = "CHORE: Update VisuToolkitHelper to v1.3.0"
        self.assertEqual(self.check(), "kept")
        self.bases.add("dev_9.1")
        self.assertEqual(self.check(), "deleted")

    def test_keep_foreign_changed_or_unmerged_branches(self):
        for obj, change in (
            (self.pr, {"merged": False}), (self.pr, {"merged_at": None}),
            (self.pr, {"commits": 2}), (self.pr, {"changed_files": 2}),
            (self.pr, {"title": "CHORE: Update HelperBundle to v3.34.2"}),
            (self.pr["user"], {"login": "another[bot]"}), (self.pr["user"], {"type": "User"}),
            (self.pr["head"], {"sha": "b" * 40}), (self.pr["head"], {"ref": "dev"}),
            (self.pr["head"]["repo"], {"full_name": "Fork/Example"}),
            (self.pr["head"]["repo"], {"default_branch": self.branch}),
            (self.pr["base"]["repo"], {"full_name": "Fork/Example"}),
            (self.pr["base"], {"ref": "main"}), (self.commit["author"], {"login": "someone"}),
            (self.commit, {"sha": "b" * 40}), (self.commit["commit"], {"message": "manual change"}),
            (self.files[0], {"filename": "library.json"}),
            (self.open, {"head": [{}]}), (self.open, {"base": [{}]}),
        ):
            with self.subTest(change=change), patch.dict(obj, change):
                self.assertEqual(self.check(), "kept")
        for pulls in ([], [self.pr, self.pr], [self.pr, {"state": "open"}]):
            self.pulls = pulls
            self.assertEqual(self.check(), "kept")
        self.mutation.assert_not_called()

    def test_permanent_and_personal_branches_are_never_candidates(self):
        for branch in ("dev", "dev_9.1", "main", "codex/my-task", "helper-sync/custom"):
            self.branch = branch
            self.assertEqual(self.check(), "kept")
        self.mutation.assert_not_called()

    def test_concurrent_change_never_retries_unconditionally(self):
        self.mutation.side_effect = RuntimeError("beforeOid mismatch")
        with self.assertRaisesRegex(RuntimeError, "beforeOid"):
            self.check()
        self.mutation.assert_called_once()

    def test_only_unprotected_helper_branches_across_all_pages(self):
        rows = [{"name": "dev", "protected": False}] * 99
        rows.append({"name": "helper-sync/protected", "protected": True})
        last = [{"name": self.branch, "protected": False, "commit": {"sha": SHA}}]
        with patch.object(cleanup, "api", side_effect=[rows, last]):
            self.assertEqual(cleanup.candidates(REPO), {self.branch: SHA})

    def test_only_explicit_owner_scoped_targets(self):
        self.assertFalse(cleanup.targets([{"repository": REPO, "branch": "dev"}]))
        with self.assertRaises(ValueError):
            cleanup.targets([{"repository": "Fork/Example", "branch": "dev", "cleanup_merged_branches": True}])
        config = json.loads((ROOT / ".github/helper-consumers.json").read_text(encoding="utf-8"))
        selected = cleanup.targets(config["consumers"])
        self.assertEqual(selected["Burki24/OpenCalendar"], {"dev", "dev_9.1"})
        for name in ("WolfWSR", "IPSViewAssistant", "JSLive", "IPS_Informations", "Zigbee2MQTT"):
            self.assertNotIn(f"Burki24/{name}", selected)

    def test_listing_failure_does_not_block_other_repositories(self):
        with (
            patch.object(sys, "argv", ["cleanup"]),
            patch.object(cleanup, "targets", return_value={"Burki24/First": self.bases, REPO: self.bases}),
            patch.object(cleanup, "candidates", side_effect=[RuntimeError("unavailable"), {self.branch: SHA}]),
            contextlib.redirect_stdout(io.StringIO()) as output,
            self.assertRaises(SystemExit),
        ):
            cleanup.main()
        self.assertIn("would delete", output.getvalue())
        self.mutation.assert_not_called()


if __name__ == "__main__":
    unittest.main()
