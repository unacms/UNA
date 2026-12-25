#!/usr/bin/env bash
# Builds a UNA package from a git ref, in a container, the way the CI job "package" does:
# composer install --no-dev, yarn install, phing package.
#
#   scripts/release/build.sh <git ref> <package name> [output folder]
#   scripts/release/build.sh 15.0.0-RC4 UNA-v.15.0.0-RC4
#
# Writes <output folder>/<package name>.zip (default folder: packages/release). The sources come from
# `git archive`, so uncommitted changes and untracked files never get into a package.
set -euo pipefail

ref=${1:?git ref}
name=${2:?package name, for example UNA-v.15.0.0-RC5}
root=$(git rev-parse --show-toplevel)
out=${3:-$root/packages/release}
image=una-release-build
# Servers are x64. Without this the package gets the ffmpeg of the machine that builds it (arm64 on a Mac).
ffmpeg=${UNA_FFMPEG_PLATFORM:-linux-x64}

commit=$(git -C "$root" rev-parse --verify "$ref^{commit}")
mkdir -p "$out"
out=$(cd "$out" && pwd)
container=una-release-build-$$
trap 'docker rm -f "$container" > /dev/null 2>&1 || true' EXIT

echo "Building $name from $commit"

docker build -q -t "$image" "$root/scripts/release" > /dev/null
# The sources go in as a tar stream and the zip comes out with `docker cp`: no folder of the host is mounted.
# On a shared mount the parallel yarn build steps, and even a plain copy, fail at random ("file was replaced
# while being copied").
git -C "$root" archive "$commit" | docker run -i --name "$container" \
    -w /build \
    -v una-release-cache:/cache \
    -e UNA_FFMPEG_PLATFORM="$ffmpeg" \
    "$image" bash -euc '
        tar -x -C /build
        # highlight.js stamps its bundle with `git rev-parse HEAD`. The sources here are an archive, so give it
        # a repository whose one commit always has the same hash: the bundle then changes only with highlight.js.
        export GIT_AUTHOR_DATE="2000-01-01T00:00:00Z" GIT_COMMITTER_DATE="2000-01-01T00:00:00Z"
        git init -q . && git -c user.name=release -c user.email=release@localhost commit -q --allow-empty -m release
        composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --ignore-platform-req="ext-*"
        # Composer allows a server to supply ffmpeg. A release without its bundled copy
        # would instead tell the updater to delete the previous binary.
        if test -f scripts/composer/ffmpeg.php; then
            test -s plugins/ffmpeg/ffmpeg.exe || { echo "build.sh: missing bundled ffmpeg after composer install" >&2; exit 1; }
            grep -q " $UNA_FFMPEG_PLATFORM\$" plugins/ffmpeg/.platform || { echo "build.sh: bundled ffmpeg is not for $UNA_FFMPEG_PLATFORM" >&2; exit 1; }
        fi
        yarn install --frozen-lockfile --non-interactive
        rm -rf .git
        # The yarn build chains its steps with ";", so a failed step does not stop it. A missing bundle would
        # end up in the next patch as a file to delete.
        for built in plugins_public/highlight/highlight.min.js plugins_public/bundle.js plugins/autoload.php \
                plugins_public/ovenplayer/ovenplayer.js plugins_public/ovenplayer/dash.all.min.js plugins_public/ovenplayer/hls.min.js; do
            test -s "$built" || { echo "build.sh: $built was not built" >&2; exit 1; }
        done
        test -f plugins/ffmpeg/ffmpeg.exe && chmod 0755 plugins/ffmpeg/ffmpeg.exe
        phing -Dpackage_name="'"$name"'" -Dpackage_file="'"$name"'.zip" package
    '
docker cp -q "$container:/build/packages/$name.zip" "$out/$name.zip"

echo "$commit" > "$out/$name.commit"
echo "$out/$name.zip"
