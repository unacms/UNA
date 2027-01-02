import os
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
            (repo / 'published.txt').write_text('bx_chat\n')
            rows = ['system\t5\t', 'bx_chat\t2\tboonex/chat/']
            self.assertEqual([], differences(repo, '5', rows))
            self.assertEqual(1, len(differences(repo, '6', rows)))
            self.assertEqual(1, len(differences(repo, '5', [rows[0], 'bx_chat\t1\tboonex/chat/'])))
            private = repo / 'modules/boonex/private/install/config.php'
            private.parent.mkdir(parents=True)
            private.write_text("'name' => 'bx_private', 'version' => '2'")
            self.assertEqual([], differences(repo, '5', rows + ['bx_private\t1\tboonex/private/']))
            self.assertEqual(1, len(differences(repo, '5', rows + ['bx_gone\t1\tboonex/gone/'])))

    def test_published_names(self):
        with TemporaryDirectory() as root:
            published = Path(root) / 'published.txt'

            def names(text):
                published.write_text(text)
                return packs.published_names(published)

            self.assertEqual({'bx_chat', 'bx_posts'}, names('# Published modules\n\nbx_chat\n  # bx_old 1.0.2 package added\n bx_posts \n'))
            for line in ('bx_posts # note', 'bx-posts', 'boonex/posts', 'bx_posts # package added in RC5'):
                with self.subTest(line), self.assertRaises(SystemExit) as error:
                    names('# Published modules\nbx_chat\n%s\n' % line)
                self.assertEqual('packs.py: %s line 3 is not a module name: %s' % (published, line), str(error.exception))
            with self.assertRaisesRegex(SystemExit, 'no published'):
                names('# Published modules\n\n')

            self.assertEqual({'bx_chat', 'bx_posts'},
                             names('[06:06:05] bx_chat: sending 61 KB to the Market...\n'
                                   '[06:06:05] bx_chat              1.0.2     package added, update added from 1.0.1\n'
                                   'bx_posts 2.0.0 package added\n'
                                   '[06:06:06] bx_nothing: building nothing-v.1.zip\n'
                                   '[06:06:06] published: 2, skipped: 0\n'))

        names = packs.published_names(Path(__file__).resolve().parents[3] / 'published.txt')
        self.assertIn('bx_accounts', names)

    def test_rehearsal_installs_only_published_modules(self):
        check = Path(__file__).resolve().parent
        modules = (check / 'modules.txt').read_text().strip().split(',')
        published = packs.published_names(check.parents[2] / 'published.txt')
        self.assertEqual([], [name for name in modules if name not in published])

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

            (Path(root) / 'published.txt').write_text('bx_chat\n')
            cwd = os.getcwd()
            os.chdir(root)
            try:
                packs.module_packs(SimpleNamespace(published='published.txt', to_ref='HEAD', from_ref=None, since='HEAD~1', module=None, rebuild=False,
                                                   first_packs=False, exclude=[], out=root, date='20261225',
                                                   system_version='2', min_system_version='1', require_coverage=False))
            finally:
                os.chdir(cwd)

            new_pack = Path(root) / 'modules/boonex/chat/updates/2_3'
            self.assertIn("'delete_files' => array(\n        'migrations/2026110100_install_old.sql',\n    )",
                          (new_pack / 'install/config.php').read_text())
            self.assertEqual(['2026121400_install_baseline_1_0_0.sql', '2026122590_install_v2_chat_version.php'],
                             sorted(os.listdir(new_pack / 'source/migrations')))

    def test_final_update_without_market_listing(self):
        config = ("'name' => 'bx_chat',\n'title' => 'Chat',\n'version' => '%s',\n'vendor' => 'UNA',\n'home_dir' => 'boonex/chat/',\n"
                  "'home_uri' => 'chat',\n'db_prefix' => 'bx_chat_',\n'class_prefix' => 'BxChat',\n'language_category' => 'Chat',\n"
                  "'compatible_with' => array('15.0.x'),\n")
        previous = ("'version_from' => '15.0.0', 'version_to' => '15.0.1', 'home_dir' => 'x', 'home_uri' => 'x', "
                    "'compatible_with' => array('15.0.0-RC5'), 'install' => array(), 'delete_files' => array(),")
        with TemporaryDirectory() as root:
            home = Path(root) / 'modules/boonex/chat'
            pack = home / 'updates/15.0.0_15.0.1/install'
            pack.mkdir(parents=True)
            (pack / 'config.php').write_text(previous)
            (home / 'install').mkdir()
            (home / 'install/config.php').write_text(config % '15.0.1')
            market = home.parent / 'market/install'
            market.mkdir(parents=True)
            (market / 'config.php').write_text("'name' => 'bx_market',")
            (Path(root) / 'published.txt').write_text('bx_market\n')
            subprocess.run(['git', 'init', '-q'], cwd=root, check=True)

            def commit():
                subprocess.run(['git', 'add', '-A'], cwd=root, check=True)
                subprocess.run(['git', '-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'c'], cwd=root, check=True)

            system = Path(root) / 'inc/version.inc.php'
            system.parent.mkdir()
            system.write_text("define('BX_DOL_VERSION', '15.0.0-RC5');")
            commit()
            retired = config + "'deprecated' => ['replaced_by' => 'system'],\n"
            (home / 'install/config.php').write_text(retired % '15.0.2.DEV')
            (home / 'new.php').write_text('new')
            commit()
            args = SimpleNamespace(published='published.txt', to_ref='HEAD', from_ref=None, since='HEAD~1',
                                   module=None, rebuild=False, first_packs=False, exclude=[], require_coverage=True,
                                   out=root, date='20261229', system_version='15.0.0-RC6', min_system_version='15.0.0-RC5')
            cwd = os.getcwd()
            try:
                os.chdir(root)
                self.assertEqual({'chat'}, packs.final_updates(args.since, 'HEAD', ['chat', 'market']))
                self.assertFalse(packs.final_updates('HEAD', 'HEAD', ['chat']))
                with patch.object(packs, 'previous_pack', return_value=None):
                    with self.assertRaisesRegex(SystemExit, 'final update must start'):
                        packs.module_packs(args)
                packs.module_packs(args)
                delivered = home / 'updates/15.0.1_15.0.2/source'
                self.assertEqual('new', (delivered / 'new.php').read_text())
                migration, = (delivered / 'migrations').glob('*_version.php')
                self.assertEqual(migration.read_bytes(), (home / 'migrations' / migration.name).read_bytes())
                packs.versions(SimpleNamespace(mode='release', system_version=args.system_version,
                                               published=args.published, write=True))
                self.assertEqual((delivered / 'install/config.php').read_bytes(), (home / 'install/config.php').read_bytes())
                rows = ['system\t15.0.0-RC6\t', 'bx_chat\t15.0.1\tboonex/chat/']
                self.assertEqual(['bx_chat: expected 15.0.2, got 15.0.1'], differences(Path(root), args.system_version, rows))
                self.assertEqual('bx_market\n', Path(args.published).read_text())
                system.write_text("define('BX_DOL_VERSION', '15.0.0-RC6');")
                commit()
                packs.versions(SimpleNamespace(mode='dev', system_version=args.system_version,
                                               published=args.published, orig_ref='HEAD~1', write=True))
                restored = (home / 'install/config.php').read_text()
                self.assertEqual('15.0.2', packs.config_value(restored, 'version'))
                self.assertEqual('15.0.x', packs.compatible_with(restored))
                self.assertEqual('bx_market\n', Path(args.published).read_text())
                (home / 'new.php').write_text('later')
                commit()
                args.system_version = '15.0.0'
                packs.module_packs(args)
                self.assertEqual([], packs.release_packs(args.system_version))
            finally:
                os.chdir(cwd)

    def test_recognize_deprecation_markers(self):
        for value in ('true', '1', "array('replaced_by' => 'system')", "['replaced_by' => 'bx_app']"):
            self.assertTrue(packs.deprecated("  'deprecated' => " + value + ','))
        for line in ("// 'deprecated' => true", "'deprecated' => false", "'preview' => true"):
            self.assertFalse(packs.deprecated(line))

    def test_release_sets_compatible_with_and_back_to_dev_restores_it(self):
        config = "<?php // \u00e9\r\n'name' => 'bx_%s',\r\n'version' => '%s',\r\n'compatible_with' => array(\r\n    '%s'\r\n),\r\n"
        pack_config = "'compatible_with' => array(\n    '%s'\n),"
        with TemporaryDirectory() as root:
            def path(module, rel='install/config.php'):
                return Path(root) / 'modules/boonex' / module / rel

            def write(module, text, rel='install/config.php'):
                path(module, rel).parent.mkdir(parents=True, exist_ok=True)
                path(module, rel).write_bytes(text.encode())

            def commit():
                subprocess.run(['git', 'add', '-A'], cwd=root, check=True)
                subprocess.run(['git', '-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'c'], cwd=root, check=True)
                return subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root, text=True).strip()

            def check(module, version, compatible):
                self.assertEqual((config % (module, version, compatible)).encode(), path(module).read_bytes())

            subprocess.run(['git', 'init', '-q'], cwd=root, check=True)
            write('chat', config % ('chat', '1.0.2.DEV', '15.0.x'))
            write('quiet', config % ('quiet', '1.0.2.DEV', '15.0.x'))
            write('quiet', pack_config % '15.0.0-RC4', 'updates/1.0.0_1.0.1/install/config.php')
            write('never', config % ('never', '1.0.0.DEV', '15.0.x'))
            write('kept', config % ('kept', '1.0.0', '15.0.x'))
            write('kept', pack_config % '15.0.0-RC4', 'updates/0.9.0_1.0.0/install/config.php')
            write('private', config % ('private', '1.0.1.DEV', '15.0.x'))
            system = Path(root) / 'inc/version.inc.php'
            system.parent.mkdir()
            system.write_text("define('BX_DOL_VERSION', '15.0.0-RC4');")
            before = commit()
            system.write_text("define('BX_DOL_VERSION', '15.0.0-RC5');")
            write('chat', pack_config % '15.0.0-RC5', 'updates/1.0.1_1.0.2/install/config.php')
            write('private', pack_config % '15.0.0-RC5', 'updates/1.0.0_1.0.1/install/config.php')

            cwd = os.getcwd()
            os.chdir(root)
            try:
                everything = Path(root) / 'all.txt'
                everything.write_text('bx_chat\nbx_quiet\nbx_never\nbx_kept\nbx_private\n')
                chat = Path(root) / 'chat.txt'
                chat.write_text('bx_chat\n')
                with self.assertRaisesRegex(SystemExit, 'system-version'):
                    packs.versions(SimpleNamespace(mode='release', system_version=None, write=True))
                packs.versions(SimpleNamespace(mode='release', system_version='15.0.0-RC5', published=str(chat), write=True))
                check('chat', '1.0.2', '15.0.0-RC5')
                check('private', '1.0.1.DEV', '15.0.x')
                check('never', '1.0.0.DEV', '15.0.x')
                packs.versions(SimpleNamespace(mode='release', system_version='15.0.0-RC5', published=str(everything), write=True))
                check('chat', '1.0.2', '15.0.0-RC5')
                check('quiet', '1.0.1', '15.0.x')
                check('never', '1.0.0', '15.0.x')
                release = commit()

                log = Path(root) / 'published.txt'
                log.write_text('[06:06:05] bx_nothing: building nothing-v.1.zip\n[06:06:05] published: 1, skipped: 0\n')
                dev = dict(mode='dev', system_version='15.0.0-RC5', orig_ref=before, write=True)
                with self.assertRaisesRegex(SystemExit, 'line 1 is not a module name'):
                    packs.versions(SimpleNamespace(published=str(log), **dev))
                log.write_text('bx_unknown\n')
                with self.assertRaisesRegex(SystemExit, 'bx_unknown'):
                    packs.versions(SimpleNamespace(published=str(log), **dev))
                log.write_text('[06:06:05] bx_chat: sending 61 KB to the Market...\n'
                               '[06:06:05] bx_chat              1.0.2     package added, update added from 1.0.1\n')
                packs.versions(SimpleNamespace(published=str(log), **dev))
                log.unlink()
                check('chat', '1.0.3.DEV', '15.0.x')
                check('quiet', '1.0.2.DEV', '15.0.x')
                check('never', '1.0.0.DEV', '15.0.x')
                check('kept', '1.0.0', '15.0.x')
                check('private', '1.0.1.DEV', '15.0.x')
                write('private', config % ('private', '1.0.1', '15.0.0-RC5'))

                with self.assertRaisesRegex(SystemExit, 'published'):
                    packs.versions(SimpleNamespace(published=None, **dev))
                log.write_text('# Published modules\nbx_chat\nbx_private\n')
                packs.versions(SimpleNamespace(published=str(log), **dev))
                log.unlink()
                check('chat', '1.0.3.DEV', '15.0.x')
                check('private', '1.0.2.DEV', '15.0.x')
                commit()

                # Back to DEV alone makes no packs in the next release.
                packs.module_packs(SimpleNamespace(to_ref='HEAD', from_ref=None, since=release, module=['chat'], rebuild=False, published=str(chat),
                                                   first_packs=True, exclude=[], out=root, date='20261225',
                                                   system_version='15.0.0-RC6', min_system_version='15.0.0-RC5', require_coverage=True))
                self.assertEqual(['1.0.1_1.0.2'], os.listdir(path('chat', 'updates')))

                # A changed module that is not published gets no pack and does not stop the release.
                write('private', 'changed', 'classes/BxTest.php')
                write('chat', 'changed', 'classes/BxTest.php')
                commit()
                packs.module_packs(SimpleNamespace(to_ref='HEAD', from_ref=None, since=release, module=None, rebuild=False,
                                                   first_packs=True, exclude=['private'], out=root, date='20261225', published=str(chat),
                                                   system_version='15.0.0-RC6', min_system_version='15.0.0-RC5', require_coverage=True))
                self.assertEqual(['1.0.1_1.0.2', '1.0.2_1.0.3'], sorted(os.listdir(path('chat', 'updates'))))
                self.assertEqual(['1.0.0_1.0.1'], os.listdir(path('private', 'updates')))
            finally:
                os.chdir(cwd)

    def test_back_to_dev_keeps_versions_raised_on_master(self):
        config = "'name' => 'bx_%s',\n'version' => '%s',\n'compatible_with' => array(\n    '15.0.x'\n),\n"
        with TemporaryDirectory() as root:
            def git(*args):
                return subprocess.check_output(['git', '-c', 'user.name=t', '-c', 'user.email=t@t', *args], cwd=root, text=True).strip()

            def write(path, text):
                (Path(root) / path).parent.mkdir(parents=True, exist_ok=True)
                (Path(root) / path).write_text(text)

            def commit(system, versions):
                write('inc/version.inc.php', "define('BX_DOL_VERSION', '%s');" % system)
                for module, version in versions.items():
                    write('modules/boonex/%s/install/config.php' % module, config % (module, version))
                git('add', '-A')
                git('commit', '-qm', 'c')
                return git('rev-parse', 'HEAD')

            git('init', '-q', '-b', 'master')
            write('published.txt', 'bx_chat\nbx_quiet\nbx_never\n')
            before = commit('4', {'chat': '1.0.2.DEV', 'quiet': '1.0.1', 'never': '1.0.0.DEV', 'private': '1.0.0', 'same': '1.0.0'})
            git('switch', '-qc', 'release')
            write('modules/boonex/chat/updates/1.0.1_1.0.2/install/config.php', "'compatible_with' => array(\n    '5'\n),")
            release = commit('5', {'chat': '1.0.2', 'never': '1.0.0'})
            git('switch', '-q', 'master')
            master = commit('4', {'quiet': '1.0.3', 'private': '1.0.2', 'new': '1.0.0'})

            cwd = os.getcwd()
            os.chdir(root)
            try:
                dev = dict(mode='dev', system_version='5', published='published.txt', write=True)
                with self.assertRaisesRegex(SystemExit, 'not merged'):
                    packs.versions(SimpleNamespace(orig_ref=before, **dev))
                git('merge', '-q', '--no-edit', 'release')
                for wrong in (release, master):
                    with self.assertRaisesRegex(SystemExit, 'not the commit before'):
                        packs.versions(SimpleNamespace(orig_ref=wrong, **dev))
                packs.versions(SimpleNamespace(orig_ref=before, **dev))
            finally:
                os.chdir(cwd)

            for module, version in {'private': '1.0.2', 'quiet': '1.0.3', 'never': '1.0.0.DEV', 'chat': '1.0.3.DEV',
                                    'same': '1.0.0', 'new': '1.0.0'}.items():
                with self.subTest(module):
                    self.assertEqual(config % (module, version),
                                     (Path(root) / 'modules/boonex' / module / 'install/config.php').read_text())


if __name__ == '__main__':
    unittest.main()
