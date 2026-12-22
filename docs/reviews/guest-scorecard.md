# UNA and NEO guest scorecard

**22 December 2026 · RC5 review closed for release preparation.** Performance and full parity remain open. The [install package build](https://github.com/unacms/UNA/actions/runs/51039593016/job/157584326516) passed after [#7307](https://github.com/unacms/UNA/pull/7307). Before publishing RC5, verify a fresh install and the RC4 upgrade from the same final folded revision. See [RC5 readiness](../rc5-readiness.md).

## Coverage

We checked 1,616 pairs of signed-out URLs on [UNA](https://api.unacms.app/) and [NEO](https://unacms.app/). Lighthouse covered 348 selected routes across the two clients and three widths. The measurements span 17–22 December and several deployments through [277df7853c](https://github.com/unacms/UNA/commit/277df7853c3d6c7011821737626dee1cbcff458c). Recheck priority pages on the release candidate itself.

| URL outcome | Pairs |
| --- | ---: |
| HTTP 200 with matching titles, normalized canonical URLs and sampled indexing rules | 1,541 |
| HTTP 200 with matching titles and different canonical URLs | 67 |
| HTTP 404 on both | 7 |
| Different HTTP status on Tasks | 1 |

Titles and HTTP status alone cannot establish visual or interaction parity. The 67 canonical differences involve 42 search links, 19 Explore links and six Timeline entries.

## Lighthouse

Each case is one route, client and viewport. The first two tables use the latest accepted visit per case. Performance scores and timings by viewport are medians across routes. The last table compares separate three-run medians for first contentful paint (FCP), largest contentful paint (LCP) and Speed Index.

**348 routes · 2,088 measurements · 325 matched comparisons**

| Lighthouse category | At 100 | Below 100 |
| --- | ---: | ---: |
| Performance | 3 | 2,085 |
| Accessibility | 2,088 | 0 |
| Best practices | 2,088 | 0 |
| SEO | 2,070 | 18 |
| Agentic browsing | 2,088 | 0 |

| Client | Viewport | Performance | Below 90 | FCP | LCP | Speed Index | Under 1 s |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| UNA | Desktop | 98 | 0 | 0.69 s | 0.73 s | 1.38 s | 0 |
| UNA | Tablet | 92 | 96 | 2.43 s | 2.65 s | 3.43 s | 0 |
| UNA | Mobile | 92 | 89 | 2.42 s | 2.60 s | 3.44 s | 0 |
| NEO | Desktop | 98 | 1 | 0.69 s | 0.85 s | 1.34 s | 0 |
| NEO | Tablet | 94 | 58 | 1.36 s | 1.75 s | 3.59 s | 0 |
| NEO | Mobile | 93 | 46 | 1.38 s | 1.54 s | 3.44 s | 0 |

| Matched cases at least 20% faster | FCP | LCP | Speed Index | All three |
| --- | ---: | ---: | ---: | ---: |
| Out of 325 | 1 | 10 | 5 | 0 |

The 18 SEO exceptions are intentional. Sign-in, account creation and password recovery keep `noindex` across both clients and all widths. Performance fell below 90 in 290 cases, 289 of them on mobile or tablet. The overall median Speed Index was 3.24 s. No measured case reached the sub-second target.

## Release follow-up

- **Search and access.** NEO can misread spaces in multiword searches ([#7308](https://github.com/unacms/UNA/pull/7308)). Tasks shows the sign-in prompt on both clients but returns 200 on NEO and 403 on UNA ([#7249](https://github.com/unacms/UNA/pull/7249)). Retest both before sign-off.
- **Parity.** [Exact tag results](https://github.com/unacms/UNA/pull/7288) matched destinations and order in 126 section comparisons and six site-wide comparisons. [Ranking links](https://github.com/unacms/UNA/pull/7301) passed 12 round trips. Explore still differs in people counts and discussion order.
- **Speed.** Prioritize post images and the mobile and tablet loading path. In the final 27 visits to three UNA posts, median LCP ranged from 3.68 to 7.29 s on narrow screens. Experiments with deferred card covers and initial NEO tag HTML are outside the published results.
- **Deployment.** Two rollout windows produced 28 UNA 502 responses. All eight follow-up discovery and page checks returned 200. Keep failed requests visible separately from steady-state scores.

## Updating this scorecard

1. Record the dates, deployed revisions, route inventory and exceptions. Check every discovered guest URL on both clients. Use Lighthouse on distinct layouts and exceptions at 1440 × 960, 768 × 1024 and 390 × 844. This snapshot used Lighthouse 13.6.0 with simulated throttling and mobile emulation at both narrow sizes.
2. For improvement claims, compare two non-overlapping groups of three successful visits with the same route, client, viewport, Lighthouse settings and version. Check the displayed content and the assets within each group. Flag changed results, failures and missing repeats separately. Positive gain is 100 × (1 − latest median / earlier median).
3. From the private export directory containing `latest.csv` and `paired-updated.csv`, run `python3 /path/to/UNA/docs/reviews/guest-scorecard.py`. Replace the three Lighthouse tables with the output, refresh the interpretation and URL counts, and retain the previous snapshot in Git history. Keep raw reports, titles, URLs and screenshots outside the repository.

Both CSV exports need exactly one row per `Route`, `Client` (`una` or `neo`) and `Viewport` (`desktop`, `tablet` or `mobile`). The latest export uses fractional scores in `Performance`, `Accessibility`, `Best practices`, `SEO` and `Agentic`, plus milliseconds in `FCP`, `LCP` and `SI`. The comparison export needs `Screen`. Only rows marked `matched` contribute gains and require `InitialRuns`, `RecentRuns`, `FCP gain %`, `LCP gain %` and `SI gain %`.
