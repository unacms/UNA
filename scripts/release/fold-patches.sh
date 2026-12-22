#!/usr/bin/env bash
# Applies the hand edits recorded for a release to the baselines the fold has just written.
#
#   scripts/release/fold-patches.sh 15.0.0-RC5 [--scratch] [--check]
#
# Patches live in scripts/release/fold-patches/<release>/*.patch (see the README there). Each
# starts with a "# target: <glob>" line; the glob must match exactly one file, because the date
# and number in a baseline's name change from one fold to the next. A patch that is already
# applied is skipped, so the script can be run again. fold.sh runs it after --write.
# --check applies nothing and fails if a patch would not apply (or is not applied yet).
set -euo pipefail
cd "$(dirname "$0")/../.."

usage() {
    echo "usage: fold-patches.sh <release> [--scratch] [--check]" >&2
    exit 2
}

release=${1:-}
[[ $release =~ ^[0-9][0-9A-Za-z._-]*$ ]] || usage
shift
scratch=
check=
while [ "$#" -gt 0 ]; do
    case "$1" in
        --scratch) scratch=1 ;;
        --check) check=1 ;;
        *) usage ;;
    esac
    shift
done

dir="$PWD/scripts/release/fold-patches/$release"
if [ -n "$scratch" ]; then
    cd tmp/fold/patched
fi

if [ ! -d "$dir" ]; then
    echo "fold-patches: no patches for $release"
    exit 0
fi

failed=0
shopt -s nullglob
for p in "$dir"/*.patch; do
    name=$(basename "$p")
    glob=$(sed -n 's/^# target: //p' "$p" | head -n 1)
    if [ -z "$glob" ]; then echo "FAIL  $name: no '# target:' line"; failed=1; continue; fi

    # shellcheck disable=SC2206
    files=($glob)
    if [ "${#files[@]}" -ne 1 ]; then
        echo "FAIL  $name: '$glob' matches ${#files[@]} files, expected 1"; failed=1; continue
    fi
    target=${files[0]}

    if patch -R -p1 --dry-run -s -f "$target" < "$p" >/dev/null 2>&1; then
        echo "ok    $name: already applied to $target"
    elif patch -p1 --dry-run -s -f "$target" < "$p" >/dev/null 2>&1; then
        if [ -n "$check" ]; then
            echo "TODO  $name: not applied to $target"; failed=1
        else
            patch -p1 -s -f --no-backup-if-mismatch "$target" < "$p"
            echo "done  $name: applied to $target"
        fi
    else
        echo "FAIL  $name: does not apply to $target (the fold output changed; update the patch, see $dir/README.md)"; failed=1
    fi
done

exit $failed
