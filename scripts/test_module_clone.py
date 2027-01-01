import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
from zipfile import ZipFile

from scripts import module_clone as clone


class ModuleCloneTest(unittest.TestCase):
    def test_rejects_invalid_or_overlapping_names(self):
        with tempfile.TemporaryDirectory() as folder:
            archive = Path(folder) / 'clone.zip'
            for name in ['../escape', 'posts', 'postscript', 'groups', 'notes/extra', '-bad']:
                with self.assertRaises(ValueError):
                    clone.build('posts', name, archive)
                self.assertFalse(archive.exists())

    def test_git_source_excludes_history_and_rejects_links(self):
        prefix = b'modules/boonex/posts/'
        history = b'100644 blob abc\t' + prefix + b'updates/archive.php\0'
        history += b'100644 blob def\t' + prefix + b'migrations/update.sql\0'
        with patch.object(clone, 'git', side_effect=[b'abc', b'posts', history]):
            self.assertEqual({}, clone.read_module('posts', 'journals'))
        link = b'120000 blob abc\t' + prefix + b'classes/Link.php\0'
        with patch.object(clone, 'git', side_effect=[b'abc', b'posts', link]):
            with self.assertRaisesRegex(ValueError, 'regular source file'):
                clone.read_module('posts', 'journals')

    def test_posts_clone_keeps_shared_contracts_and_never_overwrites(self):
        with tempfile.TemporaryDirectory() as folder:
            archive = Path(folder) / 'clone.zip'
            clone.build('posts', 'journals', archive)
            original = archive.read_bytes()
            with self.assertRaises(FileExistsError):
                clone.build('posts', 'journals', archive)
            self.assertEqual(original, archive.read_bytes())
            with ZipFile(archive) as package:
                root = 'modules/boonex/journals/'
                for name in package.namelist():
                    self.assertTrue(name.startswith(root))
                    self.assertNotRegex(name, r'/(updates|migrations)/')
                    self.assertNotRegex(package.read(name), rb'bx_posts|BxPosts|boonex/posts|view-post')
                config = package.read(root + 'install/config.php')
                self.assertIn(b"'preview' => true", config)
                self.assertIn(b'serviceGetTimelinePost', package.read(root + 'classes/BxJournalsModule.php'))
                self.assertIn(b'bx_journals_journals', package.read(root + 'install/sql/install.sql'))
                enable = package.read(root + 'install/sql/enable.sql')
                self.assertIn(b'sys_create_post', enable)
                self.assertIn(b's:11:"bx_journals";', enable)
                api = package.read(root + 'classes/BxJournalsApiV2.php')
                self.assertIn(b"method: 'POST'", api)
                self.assertIn(b"path: '/journals'", api)
                self.assertIn(b"id: 'createJournal'", api)
                self.assertIn(b"API_KIND = 'journal'", api)
                self.assertIn(b"API_NOUN = 'journal'", api)
                self.assertIn(b"UPLOAD_PURPOSE = 'journal_cover'", api)
                self.assertNotIn(b'post_cover', api)
                self.assertIn(b'$this->_withPost(', api)
                menu = package.read(root + 'classes/BxJournalsMenuViewActions.php')
                for verb in ['Edit', 'Delete']:
                    self.assertIn(('function _getMenuItem' + verb + 'Journal(').encode(), menu)
                    self.assertIn((verb.lower() + '-journal').encode(), enable)

    def test_refuses_shared_schema_before_writing_archive(self):
        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / 'ballots.zip'
            with self.assertRaisesRegex(ValueError, 'Shared API schema'):
                clone.build('polls', 'ballots', archive)
            self.assertFalse(archive.exists())

    def test_rejects_shared_route(self):
        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / 'journals.zip'
            with self.assertRaisesRegex(ValueError, 'Unchanged API path'):
                clone.build('tasks', 'journals', archive)
            self.assertFalse(archive.exists())


if __name__ == '__main__':
    unittest.main()
