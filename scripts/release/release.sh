#!/usr/bin/env bash
# Prepares a UNA release on a release branch. Nothing is pushed, tagged or published here.
#
#   scripts/release/release.sh prepare 15.0.0-RC5 --from 15.0.0-RC4 [--first-packs] [--no-pack-for <module>]...
#       0. refuses to run while migrations older than the fold's cutoff are not folded into baselines
#       1. sets BX_DOL_VERSION (inc/version.inc.php, install/index.php)
#       2. writes module update packs (files, languages, migrations) and the version migrations
#       3. sets module versions (no .DEV) and compatible_with for the release
#       4. commits, builds the package from that commit in a container
#       5. writes the system update pack from the previous release's zip and the new package, commits
#       By default make a first update pack for every changed module
#       that never had one; --no-pack-for leaves a module out of that. Only modules listed in published.txt
#       (repository root) get packs and release versions.
#
#       The package's update channel (sys_upgrade_channel in install/sql/system.sql) is beta for a version
#       with a suffix (-RC5, -B1, -A1), stable otherwise. Master installs on dev. A site keeps the channel its
#       admin chose: only new installs start on these.
#
#   scripts/release/release.sh promote 15.0.0 --from 15.0.0-RC5 [--branch release/15.0.0]
#       makes a tested beta the stable release: creates the branch (release/<version> by default, one per
#       version) from the tag <from>, refuses when its code differs from the tag, then sets only BX_DOL_VERSION,
#       the package's update channel to stable and the migration that sets the system version, commits,
#       builds the package and the system update pack
#       (<from> to <version>: the version, the changed install files and that migration). Modules keep their
#       versions, so there are no module packs. Then check, package, tag and publish as after prepare; the
#       stable record on the update server is made there, by hand.
#
#   scripts/release/release.sh package 15.0.0-RC5 --from 15.0.0-RC4
#       builds UNA-Patch-v.<from>-to-v.<version>.zip from HEAD, next to the package that prepare built.
#
#   scripts/release/release.sh back-to-dev <commit before the release commit> [--published <file>]
#       the next .DEV version for modules with an update pack of this release, the version as it was at that
#       commit for the others (one that was changed on master since then stays), compatible_with as it was
#       there for all, and the package's update channel back to dev, as one commit. A module that published.txt
#       in the repository root does not list counts as the others; --published gives another list. Run it on a
#       branch from master with the release tag merged into it.
#
# The previous release's zip is taken from packages/release/UNA-v.<from>.zip, or downloaded from the
# GitHub release <from> when it is not there.
set -euo pipefail

cmd=${1:-}; shift || true
root=$(git rev-parse --show-toplevel)
cd "$root"
here=scripts/release
out=packages/release
image=una-release-build
# Modules that are in the Market: only they get update packs and release versions.
published=published.txt

die() { echo "release.sh: $*" >&2; exit 1; }
dotted() { echo "${1//-/.}"; }

need_clean_branch() {
    [ -z "$(git status --porcelain)" ] || die "the working tree has changes; commit or remove them first"
    [ "$(git rev-parse --abbrev-ref HEAD)" != "master" ] || die "run this on a release branch, not on master"
}

parse() {
    version=${1:-}; shift || true
    from=
    date=$(date +%Y%m%d)
    first=(--first-packs --require-coverage)
    branch=
    while [ $# -gt 0 ]; do
        case $1 in
            --from) from=$2; shift 2 ;;
            --branch) branch=$2; shift 2 ;;
            --date) date=$2; shift 2 ;;
            --first-packs) :; shift ;;
            --no-pack-for) first+=(--exclude "$2"); shift 2 ;;
            *) die "unknown option $1" ;;
        esac
    done
    [ -n "$version" ] || die "version is required, for example 15.0.0-RC5"
    [ -n "$from" ] || die "--from <previous version> is required"
    git rev-parse -q --verify "refs/tags/$from" > /dev/null || die "no tag $from"
}

previous_tree() {
    local zip="$out/UNA-v.$from.zip"
    mkdir -p "$out"
    [ -f "$zip" ] || gh release download "$from" -D "$out" -p "UNA-v.$from.zip"
    rm -rf "$out/tree-$from" && mkdir -p "$out/tree-$from"
    unzip -q "$zip" -d "$out/tree-$from"
    echo "$out/tree-$from/$(ls "$out/tree-$from" | head -n 1)"
}

# The update channel a new site starts on.
set_channel() {
    perl -pi -e "s/('sys_upgrade_channel', '_adm_stg_cpt_option_sys_upgrade_channel', ')[a-z]*'/\${1}$1'/" install/sql/system.sql
    grep -q "'sys_upgrade_channel', '_adm_stg_cpt_option_sys_upgrade_channel', '$1'" install/sql/system.sql \
        || die "sys_upgrade_channel was not found in install/sql/system.sql"
}

set_version() {
    perl -pi -e "s/(define\('BX_DOL_VERSION', ')[^']*'/\${1}$version'/" inc/version.inc.php
    perl -pi -e "s/(define \('BX_DOL_VER', ')[^']*'/\${1}$version'/" install/index.php
    grep -q "'BX_DOL_VERSION', '$version'" inc/version.inc.php || die "inc/version.inc.php was not changed"
    grep -q "'BX_DOL_VER', '$version'" install/index.php || die "install/index.php was not changed"
}

current_version() {
    local v
    v=$(sed -n "s/^define('BX_DOL_VERSION', '\([^']*\)').*/\1/p" inc/version.inc.php)
    [ -n "$v" ] || die "BX_DOL_VERSION was not found in inc/version.inc.php"
    echo "$v"
}

# The package from HEAD, and the system update pack from the previous release's zip to it, committed.
package_and_system_pack() {
    echo "== Package"
    $here/build.sh HEAD "UNA-v.$version" "$out"
    rm -rf "$out/tree-$version" && mkdir -p "$out/tree-$version"
    unzip -q "$out/UNA-v.$version.zip" -d "$out/tree-$version"

    echo "== System update pack"
    python3 $here/packs.py system --old-tree "$(previous_tree)" --new-tree "$out/tree-$version/UNA-v.$version" \
        --from "$from" --to "$version"
    echo "== Build outputs of modules"
    python3 $here/packs.py built --new-tree "$out/tree-$version/UNA-v.$version" --system-version "$version" --stage
    git add -A upgrade/files modules
    git commit -q -m "Release $version: system update pack, build outputs in module packs"
}

case $cmd in
prepare)
    parse "$@"
    need_clean_branch
    [ -f "$published" ] || die "no list of published modules: $published"
    # The fold into baselines is made on master before the branch is cut; packs carry whole migrations folders.
    python3 $here/packs.py folded

    current=$(current_version)
    if [ "$current" = "$version" ]; then
        echo "== The version is $version already: continuing with the package and the system update pack"
    else
        set_version
        case $version in *-*) set_channel beta ;; *) set_channel stable ;; esac

        mkdir -p "$out"
        echo "== Module update packs"
        python3 $here/packs.py modules --since "$from" --to-ref HEAD --system-version "$version" \
            --date "$date" --min-system-version "$from" --published "$published" ${first[@]+"${first[@]}"} | tee "$out/modules.txt"
        echo "== Module versions"
        python3 $here/packs.py versions --mode release --system-version "$version" --published "$published" --write | tail -n 1

        python3 $here/packs.py system-finish --from "$from" --to "$version" --date "$date"

        git add -A inc/version.inc.php install/index.php install/sql/system.sql modules migrations
        git commit -q -m "Release $version: version, module versions, module update packs"
    fi

    package_and_system_pack

    echo
    echo "Packs carry no SQL: they run the migrations they bring. Next:"
    echo "  - check the release: scripts/release/check/ (fresh site, upgraded site, comparison)"
    echo "  - then: $here/release.sh package $version --from $from"
    ;;

promote)
    parse "$@"
    case $version in *-*) die "$version has a suffix: promote makes a stable release, for example 15.0.0" ;; esac
    branch=${branch:-release/$version}
    [ -z "$(git status --porcelain)" ] || die "the working tree has changes; commit or remove them first"
    if [ "$(git rev-parse --abbrev-ref HEAD)" != "$branch" ]; then
        git rev-parse -q --verify "refs/heads/$branch" > /dev/null && die "branch $branch exists: switch to it to continue there"
        git switch -q -c "$branch" "refs/tags/$from"
        echo "== Branch $branch from $from"
    fi

    if [ "$(current_version)" = "$version" ]; then
        echo "== The version is $version already: continuing with the package and the system update pack"
    else
        # Only the version and the channel change: the code is the one that was tested as $from.
        git diff --quiet "refs/tags/$from" HEAD -- . ':!upgrade' ':(exclude,glob)modules/boonex/*/updates/**' ':!scripts' ':!published.txt' \
            || die "$branch differs from $from (code, or an earlier promote to another version); promote makes the tested code stable without changes"
        set_version
        set_channel stable
        python3 $here/packs.py system-finish --from "$from" --to "$version" --date "$date"
        git add -A inc/version.inc.php install/index.php install/sql/system.sql migrations
        git commit -q -m "Release $version: $from as stable"
    fi

    package_and_system_pack

    echo
    echo "Next:"
    echo "  - check the release: scripts/release/check/ (fresh site, a $from site upgraded)"
    echo "  - then: $here/release.sh package $version --from $from"
    echo "  - tag $version on $branch, publish the GitHub release, and add the stable record on the update server"
    ;;

package)
    parse "$@"
    [ -z "$(git status --porcelain)" ] || die "the working tree has changes; commit them first"
    # Packs are not part of the package, so the zip that prepare built stays valid while only packs changed.
    # Building it again could differ (Messenger installs its npm dependencies without a lockfile), and the
    # system update pack was made from that zip.
    built=$(cat "$out/UNA-v.$version.commit" 2> /dev/null || true)
    if [ -n "$built" ] && [ -f "$out/UNA-v.$version.zip" ] \
        && git diff --quiet "$built" HEAD -- . ':!upgrade' ':(exclude,glob)modules/boonex/*/updates/**' ':!scripts' ':!published.txt' ':!tests'; then
        echo "== UNA-v.$version.zip from $built is current"
    else
        die "the code changed since the package was built ($built): run prepare again on a fresh release branch, the system update pack depends on it"
    fi

    # No mounted folders, as in build.sh: the tree goes in as a tar stream, the zip comes out with `docker cp`.
    container=una-release-patch-$$
    trap 'docker rm -f "$container" > /dev/null 2>&1 || true' EXIT
    patch="UNA-Patch-v.$(dotted "$from")-to-v.$(dotted "$version").zip"
    git archive HEAD build.xml scripts/release/patch-path.php upgrade | docker run -i --name "$container" -w /build "$image" bash -euc '
        tar -x -C /build
        phing -Dversion_from="'"$(dotted "$from")"'" -Dversion_to="'"$(dotted "$version")"'" package_upgrade
        test -f "packages/'"$patch"'"'
    docker cp -q "$container:/build/packages/$patch" "$out/$patch"
    ls -la "$out"/*.zip
    ;;

back-to-dev)
    need_clean_branch
    [ -n "${1:-}" ] || die "give the commit before the release commit, where the versions and compatible_with that the release replaced come from"
    orig=$1; shift
    case ${1:-} in
        '') ;;
        --published) published=${2:-} ;;
        *) die "unknown option $1" ;;
    esac
    [ -f "$published" ] || die "no list of published modules: $published"
    python3 $here/packs.py versions --mode dev --orig-ref "$orig" --system-version "$(current_version)" \
        --published "$published" --write
    set_channel dev
    git add -A modules install/sql/system.sql
    git commit -q -m "Modules and the update channel back to DEV"
    ;;

*)
    sed -n '2,39p' "$0" | sed 's/^# \{0,1\}//'
    exit 1
    ;;
esac
