"""Compare an RC4 upgrade with a clean RC5 installation of the same modules."""

import argparse
import json
from collections import Counter
from pathlib import Path


def inventory(snapshot):
    files = {}
    for row in snapshot["files"]:
        key = row["module"], row["id"]
        if key in files or key[0] not in snapshot["modules"]:
            raise ValueError(f"Duplicate or unknown module entry {key}")
        if row["kind"] not in ("install", "enable", "app") or not row["checksum"]:
            raise ValueError(f"Missing scope or checksum for {key}")
        files[key] = row
    return files


def compare(fresh, upgraded, disabled, unsynced):
    """Both sites start with the same module set. Only two fixture flags should differ."""
    if disabled == unsynced or "system" in (disabled, unsynced):
        raise ValueError("Select two distinct non-system modules")
    modules = fresh["modules"]
    if not {"system", disabled, unsynced} <= modules.keys():
        raise ValueError("Missing system or fixture module")
    if modules["system"]["version"] != "15.0.0-RC5":
        raise ValueError("The fresh control must be running 15.0.0-RC5")
    if modules.keys() != upgraded["modules"].keys():
        raise ValueError(f"Different installed modules {modules.keys() ^ upgraded['modules'].keys()}")
    for name, settings in modules.items():
        expected = dict(settings)
        if not settings["version"] or not settings["enabled"] or not settings["sync_app"]:
            raise ValueError(f"Fresh fixture must have {name} enabled and synchronized")
        if name == disabled:
            expected["enabled"] = False
        if name == unsynced:
            expected["sync_app"] = False
        if upgraded["modules"][name] != expected:
            raise ValueError(f"{name} version or settings differ from {expected}")

    clean = inventory(fresh)
    updated = inventory(upgraded)
    if clean.keys() != updated.keys():
        raise ValueError(f"Different migration IDs {clean.keys() ^ updated.keys()}")

    exercised = set()
    counts = Counter()
    for key, row in clean.items():
        name, _ = key
        kind = row["kind"]
        other = updated[key]
        if row["status"] != "baseline":
            raise ValueError(f"Fresh migration {key} was not baselined")
        if row["checksum"] != other["checksum"] or kind != other["kind"]:
            raise ValueError(f"Different scope or content for {key}")
        skip = (name == disabled and kind != "install") or (name == unsynced and kind == "app")
        expected = "skipped" if skip else "applied"
        if other["status"] != expected:
            raise ValueError(f"{key} ({kind}) expected {expected}, got {other['status']}")
        exercised.add((name, kind))
        counts[expected] += 1

    required = {("system", "install"), (disabled, "install"), (disabled, "enable"), (disabled, "app"),
                (unsynced, "enable"), (unsynced, "app")}
    for kind in ("enable", "app"):
        if not any(module not in (disabled, unsynced) and scope == kind for module, scope in exercised):
            raise ValueError(f"No synchronized control for {kind}")
    if not required <= exercised:
        raise ValueError(f"Fixture did not exercise {sorted(required - exercised)}")
    return counts


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("fresh", type=Path)
    parser.add_argument("upgraded", type=Path)
    parser.add_argument("--disabled", required=True)
    parser.add_argument("--unsynced", required=True)
    args = parser.parse_args()
    try:
        result = compare(json.loads(args.fresh.read_text()), json.loads(args.upgraded.read_text()),
                         args.disabled, args.unsynced)
    except (KeyError, OSError, TypeError, ValueError) as error:
        parser.error(str(error))
    print(f"{sum(result.values())} matching migrations, {result['applied']} applied, {result['skipped']} skipped")
