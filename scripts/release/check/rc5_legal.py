"""Read-only checks for the English and Russian Terms and Privacy upgrade.

Run against sites created with site.sh. Take the snapshot before upgrading.
Only fingerprints are kept, never the operator's text.
"""
import argparse
import hashlib
import json
from pathlib import Path
import sys
import xml.etree.ElementTree as ET

from compare import rows

ROOT = Path(__file__).resolve().parents[3]
LANGUAGES = {'en': 'english', 'ru': 'russian'}
KEYS = ('_sys_page_lang_block_terms', '_sys_page_lang_block_privacy')


def fingerprint(text):
    return hashlib.sha256(text.encode('utf-8')).hexdigest()


def snapshot(site):
    result = {}
    for lang, key, raw in rows(site, """
        SELECT l.Name, k.`Key`, HEX(s.String)
        FROM sys_localization_strings s
        JOIN sys_localization_languages l ON l.ID = s.IDLanguage
        JOIN sys_localization_keys k ON k.ID = s.IDKey
        WHERE l.Name IN ('en', 'ru')
          AND k.`Key` IN ('_sys_page_lang_block_terms', '_sys_page_lang_block_privacy')
    """):
        name = f'{lang}/{key}'
        if name in result:
            raise ValueError(f'{site}: duplicate {name}')
        result[name] = hashlib.sha256(bytes.fromhex(raw)).hexdigest()
    validate(result)
    return result


def validate(data):
    if set(data) != {f'{lang}/{key}' for lang in LANGUAGES for key in KEYS}:
        raise ValueError('Expected both legal pages in English and Russian')


def expected(before):
    validate(before)
    result, review = dict(before), set()
    for lang, module in LANGUAGES.items():
        xml = ET.parse(ROOT / f'modules/boonex/{module}/data/langs/system/{lang}.xml')
        for key in KEYS:
            name = f'{lang}/{key}'
            page = key.removeprefix('_sys_page_lang_block_')
            old = (ROOT / f'tests/integration/page/fixtures/legal_2026110510_{page}_{lang}.html').read_text(encoding='utf-8')
            if before[name] not in {fingerprint(old), fingerprint(old.replace('\n', '\r\n'))}:
                continue
            node, = xml.findall(f'.//string[@name="{key}"]')
            result[name] = fingerprint(node.text.strip())
            review.add(key)
    return result, review


def check(site, before):
    wanted, review = expected(before)
    actual = snapshot(site)
    errors = [f'{name}: unexpected text' for name in sorted(wanted) if wanted[name] != actual[name]]
    # An empty string alone would be dropped by compare.rows.
    (option,) = rows(site, "SELECT name, value FROM sys_options WHERE name='sys_page_lang_blocks_review'")
    flagged = [item for item in option[1].split(',') if item in KEYS]
    if sorted(flagged) != sorted(review):
        errors.append(f'expected review of {sorted(review)}, found {sorted(flagged)}')
    return errors


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('site')
    action = parser.add_mutually_exclusive_group(required=True)
    action.add_argument('--snapshot', type=Path)
    action.add_argument('--check', type=Path)
    args = parser.parse_args()
    if args.snapshot:
        data = snapshot(args.site)
        with args.snapshot.open('x', encoding='utf-8') as stream:
            json.dump(data, stream, sort_keys=True, indent=2)
        return 0
    errors = check(args.site, json.loads(args.check.read_text(encoding='utf-8')))
    for error in errors:
        print(f'{args.site}: {error}', file=sys.stderr)
    if not errors:
        print(f'{args.site}: all four texts and the Studio review list match')
    return int(bool(errors))


if __name__ == '__main__':
    sys.exit(main())
