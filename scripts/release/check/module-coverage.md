# Check the modules in a package rehearsal

The RC4 standard archive has six BoonEx modules. Its command line installer can report success even when the requested modules are missing from the archive. Check the database before relying on upgrade results.

`site.sh install` records the requested list and verifies every name against `sys_modules`. It fails on a missing module and includes disabled modules in the inventory. The site directory beside `site/` contains `requested-modules.txt` and `installed-modules.txt`. Copy the inventory into the trial evidence before running another check.

For a trial of the standard RC4 archive alone, these are the three additional modules apart from the default installation.

```sh
scripts/release/check/site.sh install standard bx_timeline,bx_notifications,bx_ru
scripts/release/check/site.sh verify standard
```

Run `verify` again after the upgrade. On a site created with older scripts, pass a comma-separated list as the second argument after the site name. Without a saved or explicit list the command uses `modules.txt`.

Record narrow archive trials separately. The full rehearsal needs a previous release installation with the modules in `modules.txt`, including any that were distributed separately. List only modules from `published.txt` there: other active modules get no update packs. Test newly deprecated modules separately on existing sites. Verify their final version and retained data after upgrade and their absence from the fresh installer. Test the same selection on the new release. Resolve missing distributions before signing off on the full set.
