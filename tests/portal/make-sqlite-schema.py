"""Regenerates portal/sql/schema.sqlite.sql (used by the tests) from schema.mysql.sql.
Run after any change to the MySQL schema:  python3 tests/portal/make-sqlite-schema.py"""
import pathlib, re
root = pathlib.Path(__file__).resolve().parents[2] / 'portal' / 'sql'
s = (root / 'schema.mysql.sql').read_text()
s = s.replace('SET NAMES utf8mb4;\n', '')
s = s.replace('INT UNSIGNED AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT')
s = re.sub(r'\) ENGINE=InnoDB[^;]*;', ');', s)
s = re.sub(r',\n\s*(UNIQUE )?KEY (\w+) \(([^)]*)\)', lambda m: (',\n  UNIQUE (' + m.group(3) + ')') if m.group(1) else '', s)
s = re.sub(r'CONSTRAINT \w+ FOREIGN KEY', 'FOREIGN KEY', s)
s = s.replace('INT UNSIGNED', 'INTEGER').replace('TINYINT(1)', 'INTEGER').replace('MEDIUMTEXT', 'TEXT')
s = re.sub(r'^-- Nextway student portal.*\n-- Import once.*\n', '-- Nextway student portal — SQLite schema, generated from schema.mysql.sql by tests/portal/make-sqlite-schema.py. Used by the automated tests only.\n', s)
(root / 'schema.sqlite.sql').write_text(s)
