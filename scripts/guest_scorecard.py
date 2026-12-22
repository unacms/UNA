"""Render signed-out Lighthouse summary tables from two private CSV exports."""

import csv
import math
from statistics import median

CLIENTS = ("una", "neo")
VIEWS = ("desktop", "tablet", "mobile")
SCORES = ("Performance", "Accessibility", "Best practices", "SEO", "Agentic")
TIMES = ("FCP", "LCP", "SI")


def load(path):
    records = {}
    with open(path, encoding="utf-8-sig", newline="") as stream:
        for line, row in enumerate(csv.DictReader(stream), 2):
            key = row["Route"], row["Client"], row["Viewport"]
            if not key[0] or key in records or key[1] not in CLIENTS or key[2] not in VIEWS:
                raise ValueError(f"{path}, line {line} has a duplicate or invalid case")
            records[key] = row
    return records


def number(row, name):
    value = float(row[name])
    if not math.isfinite(value):
        raise ValueError(f"Invalid {name}")
    return value


def validate(latest, comparisons):
    routes = {key[0] for key in latest}
    if not routes or len(latest) != len(routes) * len(CLIENTS) * len(VIEWS):
        raise ValueError("Each route needs both clients at all three widths")
    if latest.keys() != comparisons.keys():
        raise ValueError("The comparison export must cover the same cases")
    rows = list(latest.values())
    for row in rows:
        if any(not 0 <= number(row, name) <= 1 for name in SCORES):
            raise ValueError("Scores must be fractions between zero and one")
        if any(number(row, name) <= 0 for name in TIMES):
            raise ValueError("Expected positive paint and Speed Index times")

    return len(routes), rows


def comparison_gains(comparisons):
    matched = [r for r in comparisons.values() if r["Screen"] == "matched"]
    gains = []
    for row in matched:
        if any(int(row[n]) != 3 for n in ("InitialRuns", "RecentRuns")):
            raise ValueError("A matched comparison needs two sets of three runs")
        gains.append([number(row, name + " gain %") >= 20 for name in TIMES])

    return gains


def render(latest, comparisons):
    route_count, rows = validate(latest, comparisons)
    gains = comparison_gains(comparisons)
    print(f"**{route_count:,} routes · {len(rows):,} measurements · {len(gains):,} matched comparisons**\n")
    print("| Lighthouse category | At 100 | Below 100 |")
    print("| --- | ---: | ---: |")
    for name in SCORES:
        count = sum(number(row, name) == 1 for row in rows)
        label = "Agentic browsing" if name == "Agentic" else name
        print(f"| {label} | {count:,} | {len(rows) - count:,} |")

    print("\n| Client | Viewport | Performance | Below 90 | FCP | LCP | Speed Index | Under 1 s |")
    print("| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |")
    for client in CLIENTS:
        for view in VIEWS:
            group = [r for (_, c, v), r in latest.items() if (c, v) == (client, view)]
            perf = [number(row, "Performance") for row in group]
            times = [median(number(row, name) for row in group) / 1000 for name in TIMES]
            slow = sum(score < 0.90 for score in perf)
            fast = sum(number(row, "SI") < 1000 for row in group)
            print(f"| {client.upper()} | {view.title()} | {median(perf) * 100:g} | {slow} | "
                  f"{times[0]:.2f} s | {times[1]:.2f} s | {times[2]:.2f} s | {fast} |")

    print("\n| Matched cases at least 20% faster | FCP | LCP | Speed Index | All three |")
    print("| --- | ---: | ---: | ---: | ---: |")
    counts = [sum(g[i] for g in gains) for i in range(len(TIMES))]
    print(f"| Out of {len(gains):,} | {counts[0]} | {counts[1]} | {counts[2]} | {sum(map(all, gains))} |")


if __name__ == "__main__":
    render(load("latest.csv"), load("paired-updated.csv"))
