import os
import re
import subprocess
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

    def test_pack_never_overwrites_terms_and_privacy(self):
        def lang(**strings):
            return ('<resources name="en" flag="gb" title="English">\n%s\n</resources>' % '\n'.join(
                '<string name="_sys_page_%s"><![CDATA[%s]]></string>' % item for item in strings.items())).encode()

        old = lang(lang_block_terms='Old', lang_block_privacy='Old', lang_block_about='Old')
        update = packs.lang_update(old, lang(lang_block_terms='New', lang_block_privacy='New', lang_block_about='New'))
        self.assertEqual(['_sys_page_lang_block_about'], re.findall(r'<string_\w+ name="([^"]+)"', update))

        # Nothing else changed: no language file at all.
        self.assertIsNone(packs.lang_update(old, lang(lang_block_terms='New', lang_block_privacy='New', lang_block_about='Old')))

        # Adding a string leaves the one a site has (INSERT IGNORE), so a first pack still brings them.
        self.assertIn('<string_add name="_sys_page_lang_block_terms">', packs.lang_update(None, old))

    def test_pack_deletes_migrations_folded_into_a_baseline(self):
        config = ("'name' => 'bx_chat',\n'title' => 'Chat',\n'version' => '%s',\n'vendor' => 'UNA',\n'home_dir' => 'boonex/chat/',\n"
                  "'home_uri' => 'chat',\n'db_prefix' => 'bx_chat_',\n'class_prefix' => 'BxChat',\n'language_category' => 'Chat',\n"
                  "'compatible_with' => array('1'),\n")
        pack_config = ("'version_from' => '1', 'version_to' => '2', 'home_dir' => 'x', 'home_uri' => 'x', "
                       "'compatible_with' => array('1'), 'install' => array(), 'delete_files' => array(),")
        with TemporaryDirectory() as root:
            def commit(files, removed=()):
                for path, text in files.items():
                    (Path(root) / path).parent.mkdir(parents=True, exist_ok=True)
                    (Path(root) / path).write_text(text)
                for path in removed:
                    (Path(root) / path).unlink()
                subprocess.run(['git', 'add', '-A'], cwd=root, check=True)
                subprocess.run(['git', '-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'c'], cwd=root, check=True)

            home, pack = 'modules/boonex/chat/', 'modules/boonex/chat/updates/1_2/'
            subprocess.run(['git', 'init', '-q'], cwd=root, check=True)
            commit({home + 'install/config.php': config % '2', home + 'migrations/2026110100_install_old.sql': 'a',
                    pack + 'install/config.php': pack_config, pack + 'source/migrations/2026110100_install_old.sql': 'a'})
            commit({home + 'install/config.php': config % '3.DEV', home + 'migrations/2026121400_install_baseline_1_0_0.sql': 'b'},
                   removed=[home + 'migrations/2026110100_install_old.sql'])

            cwd = os.getcwd()
            os.chdir(root)
            try:
                packs.module_packs(SimpleNamespace(to_ref='HEAD', from_ref=None, since='HEAD~1', module=None, rebuild=False,
                                                   first_packs=False, exclude=[], out=root, date='20261225',
                                                   system_version='2', min_system_version='1', require_coverage=False))
            finally:
                os.chdir(cwd)

            new_pack = Path(root) / 'modules/boonex/chat/updates/2_3'
            self.assertIn("'delete_files' => array(\n        'migrations/2026110100_install_old.sql',\n    )",
                          (new_pack / 'install/config.php').read_text())
            self.assertEqual(['2026121400_install_baseline_1_0_0.sql', '2026122590_install_v2_chat_version.php'],
                             sorted(os.listdir(new_pack / 'source/migrations')))


if __name__ == '__main__':
    unittest.main()
