# Hand edits after a fold

`fold.sh --write` generates the baselines from scratch, so a hand edit of a baseline is lost on the next run. Every such edit is kept here as a patch, one folder per fold, and applied by a script.

```text
fold-patches/
  <release>/
    README.md      short description: what the fold gets wrong, and what is not an error
    NN-name.patch  one change, applied automatically
```

## Use

Every fold first applies the patches to `tmp/fold/patched` and checks that copy against the databases. The raw output remains in `tmp/fold/out`. If a patch fails, refresh it against that raw output and repeat the dry run. Run `scripts/release/fold-patches.sh <release> --scratch --check` to verify the patched copy separately.

`fold.sh <release> ... --write` runs `scripts/release/fold-patches.sh <release>` right after it writes the baselines and before `migration.php --check`. Run it alone with:

```bash
scripts/release/fold-patches.sh 15.0.0-RC5            # apply what is not applied yet
scripts/release/fold-patches.sh 15.0.0-RC5 --check    # apply nothing, exit 1 if a patch is missing or does not fit
```

A patch that is already applied is skipped, so running it twice is safe. A patch that does not fit stops with `FAIL`: the fold output changed, so update the patch (see below).

## Patch format

A plain unified diff, preceded by two comment lines:

```text
# target: modules/boonex/messenger/migrations/*_enable_baseline_*.sql
# messenger: one line, what it does
--- a/...
+++ b/...
@@ ... @@
```

`# target:` is a glob that must match exactly one file: the date and number in a baseline's name change between folds, so the diff's own `---`/`+++` names are ignored. Context lines make it apply when the surrounding lines move.

## Adding or updating a patch

1. Run the fold and fix the baseline by hand.
2. Save the difference against the fresh fold output as `NN-name.patch` in the release folder, for example `diff -u <fresh file> <edited file>` with the two comment lines above it (a fresh copy is in `tmp/fold/out`).
3. Check: undo the edit, run `fold-patches.sh <release> --check` (must report `TODO`), apply it, run `--check` again (must pass), then `php periodic/migration.php --check`.
4. Add a line to the release's `README.md`.

Never edit a patch of a release that is already folded and merged except to keep it applying. If the rule should hold for every fold, move it into `fold.php` (`Fold::*`) and delete the patch, with a note in that release's README.
