# UNA 15 RC5 readiness

Starting point on 13 December 2026 is master `881bcba0f8`. Trial #6627 is for comparison only. Keep this checklist open through sign-off. Record the tested commit and artifacts at the end. A draft or a passing unit test alone does not close a gate.

| Review items | Work | State |
|---|---|---|
| 2–4, 7 | PHP preflight, complete module delivery, version and ledger assertions | In progress |
| 8–9 | Tasks timer, points and budget consistency | Pending |
| 10–11 | Digest delivery and concurrency | Pending |
| 12–13 | Call recovery, thread upgrade and device checks | Pending |
| 14–15 | Stream failure and independent agent replies | Pending |
| 16 | Account and sign-in journeys | Pending |
| 17 | Site and app feed configuration | Review #6919 |
| 18 | Visible notification counts | Review #6878 |
| 19 | Legacy editor images and private media | Pending |
| 20 | Responsive pages and accessibility | Review #6918. Leave experimental optics #6916 outside the candidate |
| 1, 5 | Freeze, fold, cut | Waiting for intended changes to merge |
| 6 | Populated upgrade, clean install and recovery | Waiting for final packs |

## Release order

1. Agree the included PRs, pause feature merges, and record a green master SHA. Check PHP 8.3 and 8.5, NEO lint and typecheck, and database migration checks.
2. Regenerate #6891 from that SHA using the [release instructions](../scripts/release/README.md). Its earlier base was 87 migration files behind the starting point. Review every warning, retained patch, and difference. Check baseline equivalence and run MigrationsDbTest. Merge the reviewed fold once.
3. Cut a clean release branch from folded master. Build and record the system and module manifests. Never rewrite a merged baseline. Carry later fixes as new migrations and rebuild affected packages.
4. Rehearse an upgrade from packaged RC4 on a disposable copy with content, custom menus, languages, disabled modules and settings. Compare with fresh RC5. Verify versions, re-enable deferred modules, run migrations again, and exercise recovery from an interrupted update. Preserve a pre-upgrade snapshot.
5. Record results for every journey on the exact build. Resolve unexplained differences before tagging.

## Sign-off evidence

- [ ] Frozen master SHA, fold PR, checks and merged SHA
- [ ] Candidate SHA, package and patch SHA-256 hashes, module coverage report
- [ ] Fresh install, populated upgrade, migration rerun and restore reports
- [ ] Web and mobile acceptance results with device, browser, app build and reviewer
- [ ] Release owner decision
