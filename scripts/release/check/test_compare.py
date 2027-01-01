import sqlite3
import unittest
from contextlib import closing
from unittest.mock import patch

import compare


class MenuTemplateComparisonTests(unittest.TestCase):
    def menu(self, template_id, template):
        # Execute the comparator's reference lookup with the SQL function provided by MariaDB.
        with closing(sqlite3.connect(':memory:')) as db:
            db.create_function('CONCAT_WS', -1, lambda sep, *parts: sep.join(parts))
            db.execute('CREATE TABLE sys_menu_templates (id INTEGER PRIMARY KEY, template TEXT)')
            db.execute('CREATE TABLE sys_objects_menu (object TEXT, template_id INTEGER)')
            if template is not None:
                db.execute('INSERT INTO sys_menu_templates VALUES (?, ?)', (template_id, template))
            db.execute('INSERT INTO sys_objects_menu VALUES (?, ?)', ('sidebar', template_id))
            with patch.object(compare, 'rows', side_effect=lambda site, query: db.execute(query)):
                return compare.table_rows('fixture', 'sys_objects_menu', ['object', 'template_id'])

    def test_same_template_with_different_install_ids(self):
        self.assertEqual(self.menu(1000, 'sidebar.html'), self.menu(6777, 'sidebar.html'))

    def test_changed_template_with_same_id(self):
        self.assertNotEqual(self.menu(1000, 'sidebar.html'), self.menu(1000, 'feeds.html'))

    def test_unresolved_template_keeps_its_id(self):
        self.assertNotEqual(self.menu(1000, None), self.menu(1000, 'sidebar.html'))
        self.assertNotEqual(self.menu(1000, None), self.menu(6777, None))
