import subprocess
import sys
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory


class FoldCheckTest(unittest.TestCase):
    def test_fold_reads_the_first_complete_metadata_value_like_the_runner(self):
        with TemporaryDirectory() as work:
            root = Path(work)
            common = root / 'migrations'
            common.mkdir()
            (root / 'modules').mkdir()
            command = [sys.executable, str(Path(__file__).resolve().parents[1] / 'packs.py'), 'folded']

            baseline = common / '2026121400_install_baseline_15_0_0_rc5.xml'
            baseline.write_text(
                '<!-- UNA-Migration-Scope: install-->\n'
                '<!-- UNA-Migration-Baseline-Covers: 2026120700_install_one,2026120800_install_two-->\n')
            self.assertEqual(0, subprocess.run(command, cwd=root, capture_output=True).returncode)

            for name, scope in [
                ('2026120700_install_one', 'install'),
                ('2026120800_install_two', 'install'),
                ('2026122300_install_bad', 'install-extra'),
                ('2026122301_install_bad', 'install extra'),
                ('2026122302_install_bad', 'invalid\nUNA-Migration-Scope: install'),
            ]:
                with self.subTest(name=name):
                    path = common / (name + '.php')
                    path.write_text('/* UNA-Migration-Scope: ' + scope + '*/\n')
                    result = subprocess.run(command, cwd=root, capture_output=True, text=True)
                    self.assertEqual(1, result.returncode)
                    self.assertIn(path.name, result.stderr)
                    path.unlink()

    def test_prepare_rejects_leftovers_without_reading_the_runtime_cutoff(self):
        with TemporaryDirectory() as work:
            root = Path(work)
            common = root / 'migrations'
            module = root / 'modules/boonex/example/migrations'
            module.mkdir(parents=True)
            common.mkdir()
            command = [sys.executable, str(Path(__file__).resolve().parents[1] / 'packs.py'), 'folded']

            def check():
                return subprocess.run(command, cwd=root, capture_output=True, text=True)

            scope = '-- UNA-Migration-Scope: install\n'
            (common / '2026121400_install_baseline_15_0_0_rc5.sql').write_text(
                scope + '-- UNA-Migration-Baseline-Covers: 2026120700_install_old\n')
            (module / '2026120700_install_old.sql').write_text(scope)
            (module / '2026122300_install_new.sql').write_text(scope)
            self.assertEqual(0, check().returncode)

            (common / '2026120700_install_old.sql').write_text(scope)
            (module / '2026120199_install_stray.sql').write_text(scope)
            (module / '2026122301_missing.sql').write_text('SELECT 1;')
            result = check()
            self.assertEqual(1, result.returncode)
            self.assertIn('3 migrations in 2 folders', result.stderr)
            self.assertIn('2026120700_install_old.sql', result.stderr)
            self.assertIn('2026120199_install_stray.sql', result.stderr)


class BuiltPackTest(unittest.TestCase):
    def test_stage_only_the_generated_files_even_when_the_module_ignores_them(self):
        with TemporaryDirectory() as work:
            root = Path(work)
            subprocess.run(['git', 'init', '-q'], cwd=root, check=True)
            module = Path('modules/boonex/example')
            pack = module / 'updates/1_2'
            config = root / pack / 'install/config.php'
            config.parent.mkdir(parents=True)
            config.write_text("<?php return ['compatible_with' => array('2')];")
            source = root / pack / 'source'
            (source / 'js').mkdir(parents=True)
            (source / '.gitignore').write_text('js/\n')
            (source / 'js/local.js').write_text('unrelated')
            bundle = root / 'package' / module / 'js/player [a].js'
            bundle.parent.mkdir(parents=True)
            bundle.write_text('built')
            command = [sys.executable, str(Path(__file__).resolve().parents[1] / 'packs.py'),
                       'built', '--new-tree', 'package', '--system-version', '2']

            def staged():
                return subprocess.check_output(['git', 'ls-files'], cwd=root, text=True).splitlines()

            subprocess.run(command, cwd=root, check=True)
            self.assertEqual([], staged())
            subprocess.run(command + ['--stage'], cwd=root, check=True)
            self.assertEqual([(pack / 'source/js/player [a].js').as_posix()], staged())
