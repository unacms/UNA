#!/usr/bin/env bash
# Folds the migrations of a release into baselines (migrations/README.md, "Folding"). Run it on master,
# in its own pull request, before the release branch is cut.
#
#   scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4 [--date YYYYMMDD] [--write [--accept-warnings]]
#
#   1. takes the previous release's install SQL and migrations from its tag
#   2. writes the baselines to tmp/fold/out (scripts/release/fold.php)
#   3. applies the recorded patches to a copy and checks that copy on scratch databases: the previous release's install SQL with the baselines run twice,
#      and this tree's install SQL with them run once, each compared with this tree's install SQL. What
#      remains is listed: the .php migrations' deliberate differences for updated sites, or a bug to fix
#   4. runs the migrations the baselines replace on a copy of the previous release's database too, and compares
#      its settings and menu templates (Fold::SITE_TABLES) with the baselines' copy: an updated site must end up
#      with what the migrations gave it (tmp/fold/check-migrations.txt)
#   5. with --write: writes them into the tree, deletes the files they cover, runs migration.php --check
#
# PHP runs as $FOLD_PHP ("php" by default; "docker compose exec -T -w /opt/una php php" in the dev stack),
# from the repository root, on a site with inc/header.inc.php. The database server ($FOLD_DSN, $FOLD_USER,
# $FOLD_PASS; mysql:host=mysql, root, root) must let it create and drop the fold_* databases.
set -euo pipefail

root=$(git rev-parse --show-toplevel)
cd "$root"
php=${FOLD_PHP:-php}
die() { echo "fold.sh: $*" >&2; exit 1; }

release=${1:-}; shift || true
from=
date=$(date +%Y%m%d)
write=
accept=
while [ $# -gt 0 ]; do
    case $1 in
        --from) from=$2; shift 2 ;;
        --date) date=$2; shift 2 ;;
        --write) write=1; shift ;;
        --accept-warnings) accept=--accept-warnings; shift ;;
        *) die "unknown option $1" ;;
    esac
done
[ -n "$release" ] && [ -n "$from" ] || die "usage: fold.sh <release> --from <previous release tag> [--date YYYYMMDD] [--write [--accept-warnings]]"
git rev-parse -q --verify "refs/tags/$from" > /dev/null || die "no tag $from"
[ -z "$write" ] || [ -z "$(git status --porcelain -- migrations modules)" ] || die "migrations or modules have changes; commit them first"

old=tmp/fold/old-$from
rm -rf "$old" tmp/fold/out tmp/fold/patched tmp/fold/migrations tmp/fold/previous tmp/fold/introduced && mkdir -p "$old"
git archive "refs/tags/$from" install/sql migrations modules/system/install/sql ':(glob)modules/*/*/install/**' ':(glob)modules/*/*/migrations/**' | tar -x -C "$old"

echo "== Baselines (tmp/fold/out)"
$php scripts/release/fold.php --release "$release" --from "$from" --old "$old" --date "$date" --out tmp/fold/out --originals tmp/fold/migrations

# Keep the raw output for refreshing patches, and test the files that --write will ship.
cp -R tmp/fold/out tmp/fold/patched
scripts/release/fold-patches.sh "$release" --scratch
scripts/release/fold-patches.sh "$release" --scratch --check

# --check exits 1 for reported differences. A failed comparison must never look like an empty report.
compare_fold() {
    local report=$1 status=0
    shift
    $php scripts/release/fold.php --check fold_check "$@" > "$report" || status=$?
    cut -c1-300 "$report"
    if [ "$status" -ne 0 ] && ! { [ "$status" -eq 1 ] && [ -s "$report" ]; }; then
        die "comparison failed for $report (exit $status)"
    fi
}

# A module first shipped in this release has no tables in fold_old. Exercise its
# original migrations twice on fold_new instead. Keep the complete input tree for review.
apply_migrations() {
    UNA_DB_NAME=$1 UNA_DB_USER=${FOLD_USER:-root} UNA_DB_PWD=${FOLD_PASS:-root} UNA_SKIP_REDIRECT=1 \
        UNA_SKIP_INSTALL_FOLDER_CHECK=1 UNA_SKIP_MINIMAL_REQUIREMENTS=1 $php scripts/release/fold-apply.php "$2"
}

failed=
previous=tmp/fold/migrations
for dir in tmp/fold/migrations/modules/*/*/migrations; do
    [ -d "$dir" ] || continue
    module=${dir#tmp/fold/migrations/}
    module=${module%/migrations}
    [ ! -d "$old/$module/install" ] || continue
    if [ "$previous" = tmp/fold/migrations ]; then
        previous=tmp/fold/previous
        cp -R tmp/fold/migrations "$previous"
    fi
    mkdir -p "tmp/fold/introduced/$module"
    mv "$previous/$module/migrations" "tmp/fold/introduced/$module/"
    echo "First release of $module: checking its migrations on the new schema"
done
if [ -d tmp/fold/introduced ]; then
    echo "== Check: migrations of newly introduced modules"
    $php scripts/release/fold.php --copy fold_new fold_check
    apply_migrations fold_check tmp/fold/introduced || failed=1
fi

echo "== Check: the previous release's install SQL and the migrations the baselines replace"
$php scripts/release/fold.php --copy fold_old fold_migrated
apply_migrations fold_migrated "$previous" || failed=1
for base in old new; do
    echo "== Check: the $base release's install SQL and the baselines"
    $php scripts/release/fold.php --copy "fold_$base" fold_check
    apply_migrations fold_check tmp/fold/patched || failed=1
    compare_fold "tmp/fold/check-$base.txt"
    if [ "$base" = old ]; then
        echo "== Check: the baselines against the migrations (Fold::SITE_TABLES)"
        compare_fold tmp/fold/check-migrations.txt --against fold_migrated
    fi
done
[ -z "$failed" ] || die "a migration or baseline failed to run; nothing written"

if [ -n "$write" ]; then
    $php scripts/release/fold.php --release "$release" --from "$from" --old "$old" --date "$date" --write $accept
    echo "== Hand edits recorded in scripts/release/fold-patches/$release"
    scripts/release/fold-patches.sh "$release" || die "a recorded hand edit does not apply; see scripts/release/fold-patches/README.md"
    $php periodic/migration.php --check
    echo "Review the differences above (tmp/fold/check-*.txt, and check-migrations.txt above all), then commit migrations/ and modules/."
else
    echo "Nothing written. Review the differences above (tmp/fold/check-*.txt, and check-migrations.txt above all), then run again with --write."
fi
