# Prototype a text module from committed source

## From Studio

Open **Developer → Clone module** as an administrator with permission to manage apps and access both Developer and the source module. Select Posts, enter an unused plural name such as `journals` and choose **Download ZIP**. No installation takes place. The source comes from the installed module directory and can include local edits to the listed files. Review the archive before sharing it. The operation does not query member content or copy uploads, settings values or database records.

A module opts in by shipping `install/clone-files.txt` with one relative source path per line. Posts is the first supported template. Keep the list current with module changes. Do not list configuration secrets or site data. Only enabled, non-preview and non-retired modules using the text conventions below are eligible. The ZIP excludes the manifest itself. Studio requires PHP ZIP support. It refuses links, unexpected paths, duplicate entries, more than 256 files or over 4 MiB of input.

## From Git

Run the offline generator from a trusted UNA checkout with Python 3.9 or newer, Git and PHP 8.3 or newer with mbstring on your PATH. The Python command reads tracked files and calls the same PHP transformer as Studio. It also works on conventional modules without a Studio manifest for development testing. Choose a destination name that is unused in the checkout and on the target site.

```sh
python3 scripts/module_clone.py posts journals /tmp/journals.zip
python3 -B -m unittest scripts.test_module_clone
```

The ZIP contains a source tree under `modules/boonex/journals/`. Review it before extracting it into a disposable development checkout. The offline generator reads Git HEAD, leaves the working tree alone and refuses to replace an existing archive. It never loads the UNA configuration, connects to a database or installs a module. It leaves out migrations and update packs because those describe the original module's history.

## What to review

- Before sharing a module that exposes API routes, regenerate the API contract and client types. Verify that existing operations and schemas stay unchanged. Test the preview both alongside the original and without it.
- The source must follow the text module conventions used by Posts, including a simple plural ending in **s**, a matching directory and language category, and a direct subclass of `BxBaseModTextModule`. The singular drops the last **s**. Use another approach for irregular names.
- The generated configuration marks the module as a preview. Review ownership, versions, dependencies, licensing, the launcher icon, translations and the new module's purpose. Check every English substitution, especially where the singular can also be a verb. Translations held in other language modules need separate work.
- Compare the generated install, enable, disable and uninstall SQL against the original. Verify that table prefixes, routes, object names and API operations are unique across every vendor on the destination site. Local directory names cannot establish this for a different installation. Check references to shared services, including Timeline, the creation menu and Notifications.
- Review PHP, JavaScript and templates for dynamically constructed names. The tool rewrites common identifiers and serialized SQL strings. It cannot infer the intent of arbitrary code or prove that a clone is safe to install.

The generator renames dynamic Edit and Delete handlers, API kinds, nouns and upload purposes. It refuses a module if its API v2 operation attributes use an unknown format or a generated path, operation ID or recognized constant still conflicts with the source. Tasks has independent routes and needs a dedicated mapping. Polls also needs a dedicated mapping because it shares its schema and item hook with Timeline. The generator refuses that clone before writing a ZIP. Compare the result with other installed modules too.

## Rehearsal

On a fresh disposable site, install the original first. Record its tables, page routes, settings and counts. Install the preview, compare both modules, exercise their forms with separate test records and check the available permissions. Uninstall only the preview and verify that the original's content, pages and settings remain available. Keep real member data out of the rehearsal.

The first offline rehearsal covered generation, installation, form construction, guest homepages and removal for Notes and Journals alongside Posts. Saving content, upgrade packs, Studio integration for the generator and data transfer remain outside that test.

The follow-up installed Bulletins beside Posts. Both registered separate create operations, API kinds, storage objects and upload purposes. Both menus resolved their dynamic Edit and Delete handlers. UNA created and removed a Bulletin through the module services. After uninstalling Bulletins, the Posts tables, record count, settings and page routes matched the original snapshot.


The Studio rehearsal downloaded Journals from the running Developer page. All 47 files matched the original offline preview. The preview installed alongside Posts with 15 pages and 55 blocks. Both homepages returned HTTP 200. Removing Journals left Posts settings, routes, tables and the record count unchanged. A restricted operator could neither see the menu item nor open its page.
