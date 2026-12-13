"""Compare every installed first-party module with the prepared release checkout."""
from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from packs import config_value


def differences(repo, system, rows):
    expected = {'system': system}
    for config in (repo / 'modules/boonex').glob('*/install/config.php'):
        text = config.read_text()
        expected[config_value(text, 'name')] = config_value(text, 'version')
    installed = {}
    for row in rows:
        name, version, path = row.rstrip('\n').split('\t')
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
