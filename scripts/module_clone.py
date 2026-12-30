"""Prepare a source-only preview of a conventional UNA content module for review."""
import argparse
import re
import subprocess
import sys
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
IDENTIFIER = re.compile(r'[a-z][a-z0-9]{1,19}')
# Installer SQL uses both plain and backslash-quoted serialized identifiers.
SERIALIZED = re.compile(r's:(\d+):(\\?")([^"\\]*)\2;')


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
        if path.startswith(('updates/', 'migrations/')):
            continue
        if path != 'request.php' and not path.startswith(('classes/', 'install/', 'js/', 'template/')):
            raise ValueError(f'Unexpected module file {path}')
        if not re.fullmatch(r'[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\.[a-zA-Z0-9_.-]+', path):
            raise ValueError(f'Unexpected source path {path}')
        if kind != 'blob' or mode != '100644':
            raise ValueError(f'Expected a regular source file at {path}')
        files[path] = git('cat-file', 'blob', oid)
    return files


def sql_length(value):
    # MySQL consumes each doubled single quote as one before PHP sees it.
    return len(value.replace("''", "'").encode('utf-8'))


def rewrite_sql(text, rename):
    """Recalculate serialized byte lengths. Refuse unrecognized or nested encodings."""
    parts = []
    start = 0
    for match in SERIALIZED.finditer(text):
        before = text[start:match.start()]
        size, quote, value = match.groups()
        if re.search(r's:\d+:', before) or int(size) != sql_length(value):
            raise ValueError('Unsupported serialized string in SQL')
        value = rename(value)
        parts.extend([rename(before), f's:{sql_length(value)}:{quote}{value}{quote};'])
        start = match.end()
    if re.search(r's:\d+:', text[start:]):
        raise ValueError('Unparsed serialized string in SQL')
    return ''.join(parts) + rename(text[start:])


def rename_api(original, text, single, new_single):
    # Shared API schemas and cross-module hooks have stable names outside the clone.
    if re.search(r'\bBxDolApiV2Map::' + single + r'Schemas\s*\(', original, re.I):
        raise ValueError('Shared API schema needs a dedicated mapping')
    if re.search(r'\bfunction\s+apiV2Item\w*' + single.title() + r's?\s*\(', original):
        raise ValueError('Shared API hook needs a dedicated mapping')
    # Keep inherited helpers such as _withPost, _editPost and _checkPostInContext.
    text = re.sub(r'\b_[a-zA-Z0-9_]+\b|' + single.title() + r'(?=[A-Z]|s?\b)',
                  lambda m: m[0] if m[0].startswith('_') else new_single.title(), text)
    fields = re.compile(r"\bconst\s+(API_KIND|API_NOUN|UPLOAD_PURPOSE)\s*=\s*'([^']+)'")
    values = fields.findall(original)
    if len(values) != len(re.findall(r'\bconst\s+(?:API_KIND|API_NOUN|UPLOAD_PURPOSE)\b', original)):
        raise ValueError('Unknown API constant format')
    for field, value in values:
        if value == single:
            text = text.replace(f"const {field} = '{single}'", f"const {field} = '{new_single}'")
        elif field == 'UPLOAD_PURPOSE' and value.startswith(single + '_'):
            # Also update the documented purpose on the upload endpoint.
            text = re.sub(r'\b' + re.escape(value) + r'\b', new_single + value[len(single):], text)
        if (field, value) in fields.findall(text):
            raise ValueError(f'Unchanged API identifier {field} = {value}')

    operation = re.compile(r"BxDolApiV2Operation\(\s*method:\s*'[A-Z]+',\s*path:\s*'([^']+)',\s*id:\s*'([^']+)'")
    before, after = operation.findall(original), operation.findall(text)
    if not before or len(before) != original.count('BxDolApiV2Operation(') or len(after) != len(before):
        raise ValueError('Unknown API operation format')
    for index, label in enumerate(('path', 'operation ID')):
        common = {item[index] for item in before} & {item[index] for item in after}
        if common:
            raise ValueError(f'Unchanged API {label} {min(common)}')
    return text


def transform(files, source, target):
    for name in (source, target):
        if not IDENTIFIER.fullmatch(name) or not name.endswith('s') or len(name) < 3:
            raise ValueError('Expected a simple plural name ending in s')
    if source.startswith(target) or target.startswith(source):
        raise ValueError('Overlapping prefixes can affect uninstall queries')

    config = files.get('install/config.php', b'').decode()
    expected = {'name': 'bx_' + source, 'home_dir': 'boonex/' + source + '/', 'home_uri': source,
                'db_prefix': 'bx_' + source + '_', 'class_prefix': 'Bx' + source.title(),
                'language_category': source.title()}
    for key, value in expected.items():
        if not re.search(rf"'{key}'\s*=>\s*'{re.escape(value)}'", config):
            raise ValueError(f'Unsupported module configuration for {key}')
    module = files.get('classes/' + expected['class_prefix'] + 'Module.php', b'')
    if not re.search(rb'extends\s+BxBaseModTextModule\b', module):
        raise ValueError('Only conventional text modules are supported')
    if re.search(r"'(?:preview|deprecated)'\s*=>", config):
        raise ValueError('Review the source module lifecycle before cloning')

    single, new_single = source[:-1], target[:-1]
    # Match identifiers in one pass. Keep shared methods (such as serviceGetTimelinePost),
    # HTTP verbs, layout keys and the global create-post menu unchanged.
    names = {
        f'bx_{source}_{source}': f'bx_{target}_{target}',
        f'bx_{source}': f'bx_{target}', f'BX_{source.upper()}': f'BX_{target.upper()}',
        f'bx-{source}': f'bx-{target}', 'Bx' + source.title(): 'Bx' + target.title(),
        single + '-text': new_single + '-text',
    }
    for verb in ('create', 'view', 'edit', 'delete'):
        names[verb + '-' + single] = verb + '-' + new_single
        handler = '_getMenuItem' + verb.title()
        names[handler + single.title()] = handler + new_single.title()
    tokens = re.compile('|'.join(map(re.escape, names)) + rf'|\b(?:{source}|{source.title()})\b')

    def rename(text):
        return tokens.sub(lambda m: names.get(m[0], target if m[0] == source else target.title()), text)

    output = {}
    for path, data in files.items():
        dest = rename(path)
        if dest.casefold() in output:
            raise ValueError(f'Duplicate archive path {dest}')
        suffix = Path(path).suffix
        if suffix in ('.svg', '.png', '.jpg', '.gif', '.webp'):
            result = data
        elif suffix in ('.php', '.html', '.js', '.sql', '.xml', '.css'):
            text = data.decode()
            result = rewrite_sql(text, rename) if suffix == '.sql' else rename(text)
            if path == 'install/config.php':
                result = result.replace('$aConfig = array(', "$aConfig = array(\n    'preview' => true,", 1)
                if "'preview' => true" not in result:
                    raise ValueError('Unknown configuration format')
            if path.endswith('ApiV2.php'):
                result = rename_api(text, result, single, new_single)
            if path == 'install/langs/en.xml':
                result = re.sub(rf'\b{single}\b', new_single, result)
                result = re.sub(rf'\b{single.title()}\b', new_single.title(), result)
            result = result.encode()
        else:
            raise ValueError(f'Unrecognized file {path}')
        output[dest.casefold()] = (dest, result)
    return dict(output.values())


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
