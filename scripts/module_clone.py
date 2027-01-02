"""Prepare a source-only preview of a conventional UNA content module for review."""
import argparse
import base64
import json
import re
import subprocess
import sys
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
IDENTIFIER = re.compile(r'[a-z][a-z0-9]{1,19}')


def git(*args):
    return subprocess.check_output(['git', '-C', str(ROOT), *args])


def read_module(source, target):
    revision = git('rev-parse', '--verify', 'HEAD').decode().strip()
    base = 'modules/boonex/'
    # Module cleanup queries may match an entire prefix, including a sibling.
    siblings = set(git('ls-tree', '--name-only', revision + ':modules/boonex').decode().splitlines())
    siblings.update(path.name for path in (ROOT / base).iterdir())
    for name in siblings:
        if target.startswith(name.lower()) or name.lower().startswith(target):
            raise ValueError(f'Destination overlaps {name}')
    prefix = base + source + '/'
    files = {}
    for row in git('ls-tree', '-rz', revision, prefix).split(b'\0'):
        if not row:
            continue
        meta, name = row.decode().split('\t', 1)
        mode, kind, oid = meta.split()
        path = name.removeprefix(prefix)
        if path == 'install/clone-files.txt' or path.startswith(('updates/', 'migrations/')):
            continue
        if path != 'request.php' and not path.startswith(('classes/', 'install/', 'js/', 'template/')):
            raise ValueError(f'Unexpected module file {path}')
        if not re.fullmatch(r'[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\.[a-zA-Z0-9_.-]+', path):
            raise ValueError(f'Unexpected source path {path}')
        if kind != 'blob' or mode != '100644':
            raise ValueError(f'Expected a regular source file at {path}')
        files[path] = git('cat-file', 'blob', oid)
    return files


def transform(files, source, target):
    """Use the same in-memory transformer as Developer in Studio."""
    payload = {name: base64.b64encode(data).decode('ascii') for name, data in files.items()}
    result = subprocess.run(['php', str(ROOT / 'scripts/module_clone.php'), source, target],
                            input=json.dumps(payload).encode(), stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    if result.returncode:
        raise ValueError(result.stderr.decode().strip())
    return {name: base64.b64decode(data, validate=True) for name, data in json.loads(result.stdout).items()}


def build(source, target, archive):
    if not all(IDENTIFIER.fullmatch(name) for name in (source, target)):
        raise ValueError('Use simple module directory names')
    if archive.suffix != '.zip':
        raise ValueError('Choose a new .zip file')
    files = transform(read_module(source, target), source, target)
    with ZipFile(archive, 'x', compression=ZIP_DEFLATED) as out:
        for path, data in files.items():
            out.writestr(f'modules/boonex/{target}/{path}', data)
    print(f'{len(files)} files in {archive}. Review the source before testing on an isolated site.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('source')
    parser.add_argument('target')
    parser.add_argument('archive', type=Path)
    args = parser.parse_args()
    try:
        build(args.source, args.target, args.archive)
    except (ValueError, OSError, subprocess.CalledProcessError) as error:
        sys.exit(str(error))
