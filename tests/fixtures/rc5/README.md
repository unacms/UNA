# RC5 migration inputs

These are historical inputs to the existing tests of individual RC4-to-RC5
changes. They retain the original filenames and contents from `2781ea4f22`.
The release fold combines statements, changes their format and discards
intermediate steps such as successive changes to the default splash page.
Keep those isolated tests reproducible without placing obsolete migrations
in any live migration directory.

The fixtures never ship in UNA packages. Rc5BaselineTest checks that the
shipped baselines cover the original migration IDs. MigrationsDbTest applies
the actual shipped files twice. Compare a populated RC4 upgrade with a clean
installation before approving a release. An isolated test of a historical
input alone does not establish the outcome of that upgrade.
