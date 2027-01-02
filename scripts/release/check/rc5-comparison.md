# RC5 fresh install and RC4 upgrade comparison

The broad rehearsal used a fresh package and a populated RC4 fixture upgraded with the system patch and module packs. The package included the Podcasts fix at `69921d0776`. Follow-up source checks used `f6ae0933c4`. These are review findings for the next rehearsal. The candidate still needs a package run on the release owner's chosen commit.

| Report section | Entries | Disposition |
| --- | ---: | --- |
| Versions | 1 | Retain deprecated Froala on existing sites. |
| Schema | 3 | Retain two Froala tables. Repair the missing Organizations face preference and test both profile modules in either order. |
| Data | 345 | Includes table summaries, columns and sampled rows. Check the registries below before accepting residual differences. |
| Language | 463 | Keep 435 upgrade-only keys and nine fresh-only generated Russian module captions. All 19 paired values match after whitespace normalization. |
| Files | 388 | 195 line endings, 90 version compatibility declarations and 103 upgrade-only files from the RC4 source fixture, mostly Messenger dependencies and build sources. |
| Total | 1,200 | Report entries include repeated symptoms and samples. |

The line-by-line review classified 1,157 entries for preservation and linked 43 to the fixes below. The 43 include table summaries and samples for the same conditions. They are not a count of defects.

## Checks for the release owner

1. Install OpenCV before and after Persons and Organizations. Verify each profile table stores the preference, existing values survive and the controls follow the installed modules. See [#7322](https://github.com/unacms/UNA/pull/7322).
2. In one installer process enable Timeline, Analytics and Reputation before and after their providers. Compare enabled context feed entries, content activity subscriptions and Reputation handlers. A Groups disable and re-enable must restore exactly one feed entry. See [#7323](https://github.com/unacms/UNA/pull/7323).
3. Include [#7324](https://github.com/unacms/UNA/pull/7324) with the alert cache fix. Compare distinct content event pairs from the content registry with Elasticsearch subscriptions. The populated copy went from 147 to 178 unique subscriptions, stable on replay. Verify external indexing separately if configured.
4. [Check registrations](rc5.md#review-registrations-on-an-upgraded-copy) on a copy. The populated fixture lacked nine active payment providers, six context feeds and four entire Reputation sets. Three of those sets were missing on both paths. A selective repair brought payment rows from 3 to 12, feed menu rows from 5 to 11 and Reputation handlers from 258 to 304. A repeat scan found no additional work. Do not apply these counts as universal defaults.
5. Install Google Tag Manager before Market, then toggle Market with the download integration block disabled. The block should retain its state. See [#7326](https://github.com/unacms/UNA/pull/7326). Sites that already lost the block need an operator decision before restoring tracking.

## Combined verification on 23 December 2026

The five draft changes together passed 115 focused PHP 8.3 tests with 549 assertions on an isolated fresh source install with 22 module records. Both profile fields, five context feed entries and both Market download blocks were present. Elasticsearch had all 65 distinct content pairs plus three listeners. The registration scan reported no gaps before or after migration replay.

A separate copy of the previously upgraded, populated 94-module fixture accepted all three new migrations through the beta channel, taking the ledger from 498 to 501 with none pending. Counts remained at seven accounts, 13 profiles, six posts, three tasks and one group. The selected registration repairs were verified separately. No external analytics, search index, payment transaction or freshly folded release package was tested in this follow-up.

## Differences to preserve

- Ads was disabled on the upgrade. Its ACL, handlers, pages, options and other enable-time rows should follow that choice. Froala storage and editor references belong to the retained module.
- Match notification settings by handler event, delivery and type. All 1,785 pre-upgrade settings retained their activation, value and priority. Three were added. Different handler IDs alone are harmless.
- Resolve menu templates by filename and recommendation criteria by object. Five template references resolve to the same files. The eight recommendation sources match after normalizing whitespace. Five transient recommendation jobs are tied to profiles on the populated site.
- Preserve saved home and dashboard layouts, visibility, app flags, login defaults, custom branding, header settings, review contexts and communication providers. Review the Reviews context selection if Spaces was installed later. Retain section settings migrated from existing pages. Avoid changing Studio settings solely to match a new install.
- Disposable email domains have their own scheduled updater. Preserve local policy. The Russian language module can carry strings for optional modules, including 373 Podcasts and 35 Media keys before those modules are installed. Check labels after installing the optional packs.
