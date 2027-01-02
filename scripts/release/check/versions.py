"""Compare every installed Market module and final update with the prepared release checkout."""
from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from packs import config_value, published_names, release_packs


def differences(repo, system, rows):
    # Include final updates for installed modules that are no longer offered on the Market.
    delivered = {folder for folder, _ in release_packs(system, repo / 'modules/boonex')}
    published = published_names(repo / 'published.txt')
    expected, unpublished = {'system': system}, set()
    for config in (repo / 'modules/boonex').glob('*/install/config.php'):
        text = config.read_text()
        name = config_value(text, 'name')
        if name in published or config.parents[1].name in delivered:
            expected[name] = config_value(text, 'version')
        else:
            unpublished.add(name)
    installed = {}
    for row in rows:
        name, version, path = row.rstrip('\n').split('\t')
        if name in unpublished:
            continue
        if name in expected or path.strip('/').startswith('boonex/'):
            installed[name] = version
    installed.setdefault('system', None)
    return [f'{name}: expected {expected.get(name)}, got {actual}'
            for name, actual in installed.items() if not actual or expected.get(name) != actual]


if __name__ == '__main__':
    with open(sys.argv[3]) as f:
        errors = differences(Path(sys.argv[1]), sys.argv[2], f)
    if errors:
        sys.exit('\n'.join(errors))
