import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from types import SimpleNamespace
from unittest.mock import patch

from versions import differences
import packs


class ReleaseTests(unittest.TestCase):
    def test_upgrade_must_deliver_installed_versions(self):
        with TemporaryDirectory() as root:
            repo = Path(root)
            config = repo / 'modules/boonex/chat/install/config.php'
            config.parent.mkdir(parents=True)
            config.write_text("'name' => 'bx_chat', 'version' => '2'")
            rows = ['system\t5\t', 'bx_chat\t2\tboonex/chat/']
            self.assertEqual([], differences(repo, '5', rows))
            self.assertEqual(1, len(differences(repo, '6', rows)))
            self.assertEqual(1, len(differences(repo, '5', [rows[0], 'bx_chat\t1\tboonex/chat/'])))

    def test_migration_only_change_needs_a_pack(self):
        args = SimpleNamespace(since='old', to_ref='new', exclude=[])
        with patch.object(packs, 'git', return_value='modules/boonex/chat/migrations/test.php'), \
             patch.object(packs, 'git_has', return_value=True):
            self.assertEqual(['modules/boonex/chat/migrations/test.php'],
                             packs.module_changes('old', 'new', 'modules/boonex/chat'))
            packs.git.assert_called_once_with('diff', '--name-only', 'old', 'new', '--',
                                              'modules/boonex/chat', ':!modules/boonex/chat/updates')
            with self.assertRaisesRegex(SystemExit, 'chat'):
                packs.check_coverage(args, [], ['chat'])
            packs.check_coverage(args, [('chat',)], ['chat'])
            args.exclude = ['chat']
            packs.check_coverage(args, [], ['chat'])

    def test_generated_preflight_before_database_access(self):
        with TemporaryDirectory() as root:
            version = Path(root) / 'inc/version.inc.php'
            version.parent.mkdir()
            version.touch()
            packs.system_pack(SimpleNamespace(old_tree=root, new_tree=root, v_from='4', v_to='5', out=root))
            pack = Path(root) / 'upgrade/files/4-5'
            check = (pack / 'check.php').read_text()
            self.assertLess(check.index('PHP_VERSION_ID < 80300'), check.index('getOne'))
            self.assertIn("!== '5'", (pack / 'script.php').read_text())


if __name__ == '__main__':
    unittest.main()
