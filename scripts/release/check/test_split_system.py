from collections import Counter
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

import split_system as splitter

ROOT = Path(__file__).resolve().parents[3]
SOURCE = ROOT / 'install/sql/system.sql'


class SplitSystemTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.source = SOURCE.read_bytes().decode()

    def test_every_table_and_its_rows_stay_together_in_order(self):
        parts = splitter.split(self.source)
        self.assertEqual([f'{i:03}' for i in range(10, 301, 10)], [name[:3] for name in sorted(parts)])
        original = splitter.statements(self.source)
        self.assertEqual(Counter(self.source.splitlines(True)), Counter(
            line for part in parts.values() for line in part.splitlines(True)))
        locations = {}
        for file, text in parts.items():
            for item in splitter.statements(text):
                match = splitter.TARGET.match(item.sql)
                if match:
                    table = match[2]
                    self.assertEqual(file, locations.setdefault(table, file))
        self.assertEqual(set(locations), {splitter.TARGET.match(item.sql)[2]
                                       for item in original if item.sql.startswith('CREATE TABLE')})
        by_file = {name: [] for name in parts}
        for item in original:
            target = splitter.TARGET.match(item.sql)
            if target:
                by_file[locations[target[2]]].append(item.sql)
        for file, text in parts.items():
            expected = by_file[file]
            actual = [item.sql for item in splitter.statements(text) if splitter.TARGET.match(item.sql)]
            self.assertEqual(expected, actual, file)

    def test_preserves_comments_crlf_and_literal_variables(self):
        suffix = "-- Extra setting\r\nINSERT INTO sys_options (name)\r\nSELECT '@unused LAST_INSERT_ID()';\r\n"
        parts = splitter.split(self.source + suffix)
        self.assertTrue(parts['020-options.sql'].endswith(suffix))

    def test_refuses_unknown_and_incomplete_statements(self):
        for statement, reason in [
            ('CREATE TABLE sys_unknown (id int);', 'Assign sys_unknown'),
            ('CREATE TABLE sys_keys (id int);', 'Duplicate schema'),
            ('DELETE FROM sys_keys;', 'Unsupported statement'),
            ('UPDATE sys_keys SET data=1; DELETE FROM sys_keys;', 'Multiple statements'),
            ('SET @unused = 1;', 'Trailing assignment'),
            ('INSERT INTO sys_keys VALUES (1)', 'unterminated'),
        ]:
            with self.subTest(statement=statement), self.assertRaisesRegex(ValueError, reason):
                splitter.split(self.source + '\n' + statement)

    def test_rejects_reordered_ids_and_variables(self):
        for value in ['LAST_INSERT_ID()', '@testMarker']:
            extra = """
SET @testMarker = 1;
INSERT INTO sys_std_widgets (id) VALUES (1);
INSERT INTO sys_keys (data) VALUES (%s);
""" % value
            with self.subTest(value=value), self.assertRaisesRegex(ValueError, 'dependencies|Unbound variable'):
                splitter.split(self.source + extra)

    def test_does_not_overwrite_a_previous_run(self):
        with TemporaryDirectory() as tmp:
            path = Path(tmp) / 'system'
            splitter.write_parts(SOURCE, path)
            original = {p.name: p.read_bytes() for p in path.iterdir()}
            self.assertEqual(30, len(original))
            with self.assertRaises(FileExistsError):
                splitter.write_parts(SOURCE, path)
            self.assertEqual(original, {p.name: p.read_bytes() for p in path.iterdir()})
