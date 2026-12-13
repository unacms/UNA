import subprocess
import sys
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory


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
