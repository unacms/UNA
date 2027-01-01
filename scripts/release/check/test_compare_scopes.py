import unittest
from copy import deepcopy

from compare_scopes import compare


class UpgradeScopesTest(unittest.TestCase):
    def setUp(self):
        modules = {name: dict(version="1", enabled=True, sync_app=True)
                   for name in ("system", "news", "feed", "members")}
        modules["system"]["version"] = "15.0.0-RC5"
        files = [dict(module=name, id=f"change_{kind}", checksum="same", kind=kind, status="baseline")
                 for name in modules for kind in ("install", "enable", "app")]
        self.fresh = dict(modules=modules, files=files)
        self.updated = deepcopy(self.fresh)
        self.updated["modules"]["news"]["enabled"] = False
        self.updated["modules"]["feed"]["sync_app"] = False
        for row in self.updated["files"]:
            row["status"] = "skipped" if (row["module"], row["kind"]) in {
                ("news", "enable"), ("news", "app"), ("feed", "app")
            } else "applied"

    def check(self):
        return compare(self.fresh, self.updated, "news", "feed")

    def test_same_ids_in_different_modules_are_independent(self):
        self.updated["files"].reverse()
        self.assertEqual({"applied": 9, "skipped": 3}, self.check())

    def test_any_wrong_decision_fails(self):
        for row in self.updated["files"]:
            with self.subTest(module=row["module"], kind=row["kind"]):
                original = row["status"]
                row["status"] = "applied" if original == "skipped" else "skipped"
                with self.assertRaisesRegex(ValueError, "expected"):
                    self.check()
                row["status"] = original

    def test_all_fixture_paths_must_be_exercised(self):
        for snapshot in (self.fresh, self.updated):
            snapshot["files"] = [r for r in snapshot["files"] if (r["module"], r["kind"]) != ("feed", "app")]
        with self.assertRaisesRegex(ValueError, "did not exercise"):
            self.check()

    def test_reject_changed_or_incomplete_snapshot(self):
        for key, value in (("kind", "other"), ("checksum", "changed"), ("id", "missing")):
            with self.subTest(key=key):
                row = self.updated["files"][0]
                original = row[key]
                row[key] = value
                with self.assertRaises(ValueError):
                    self.check()
                row[key] = original
        self.updated["files"].append(self.updated["files"][0])
        with self.assertRaisesRegex(ValueError, "Duplicate"):
            self.check()

    def test_reject_missing_pack_or_reset_operator_flag(self):
        for module, key, value in (("news", "version", "0"), ("feed", "sync_app", True), ("news", "enabled", True)):
            with self.subTest(module=module, key=key):
                settings = self.updated["modules"][module]
                original = settings[key]
                settings[key] = value
                with self.assertRaisesRegex(ValueError, "version or settings"):
                    self.check()
                settings[key] = original
        del self.updated["modules"]["news"]
        with self.assertRaisesRegex(ValueError, "Different installed"):
            self.check()

    def test_reject_matching_wrong_release(self):
        for snapshot in (self.fresh, self.updated):
            snapshot["modules"]["system"]["version"] = "15.0.0-RC4"
        with self.assertRaisesRegex(ValueError, "15.0.0-RC5"):
            self.check()

    def test_require_positive_control_for_each_scope(self):
        for snapshot in (self.fresh, self.updated):
            snapshot["files"] = [r for r in snapshot["files"]
                                 if r["module"] in ("news", "feed") or r["kind"] != "app"]
        with self.assertRaisesRegex(ValueError, "No synchronized control for app"):
            self.check()

    def test_reject_upgraded_site_as_fresh_control(self):
        self.fresh["files"][0]["status"] = "applied"
        with self.assertRaisesRegex(ValueError, "baselined"):
            self.check()
