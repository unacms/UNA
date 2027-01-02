# Studio Experiments

Open **Studio → Experiments** with an administrator account whose Studio role allows the app’s category (Configuration by default). The app starts with no flags. Installing it leaves the update channel and existing feature behaviour unchanged.

## Feature flags and A/B tests

1. Use a feature key supplied by the app developer. Keys start with a lowercase ASCII letter and contain up to 64 lowercase ASCII letters, digits or underscores.
2. Choose **Off**, **On for everyone** or **A/B test**. For a test, choose a target share of 1–99% of accounts for group B. Save the flag.
3. Check **Your group** in the list. Select the key to change its availability or share. To retire a flag, select the removal checkbox and save. A missing flag behaves like **Off**.

| Setting | Guest | Signed-in account |
| --- | --- | --- |
| Off or missing | A | A |
| On for everyone | B | B |
| A/B test | A | A or B according to the key and account ID |

An account keeps the same bucket across profiles, devices and sign-ins. Increasing the B share retains everyone already in B. Small samples can differ from the target percentage. Recreating a key uses the same buckets. Use a new key for an independent experiment. UNA stores no assignment records or new cookies. The app controls allocation only. It does not collect outcomes.

## Using a flag in PHP

Use the same key as Studio at the point where the app chooses between its existing behaviour (A) and the new behaviour (B).

~~~php
if (BxDolExperiments::isEnabled('new_layout')) {
    // Render the alternative layout.
}
~~~

`BxDolExperiments::getVariant('new_layout')` returns `A` or `B`. A key has no effect until an app reads it. Do permission and visibility checks independently. When caching output, include the variant in the cache key or render the differing part outside shared caches. Flag definitions are cached for the current request.

When the Admin Log is enabled, it records flag changes and update channel changes.

## Software updates

**Software updates** edits the same `sys_upgrade_channel` option as Settings. The Dashboard and updater read this value too. Choose Stable, Beta or Development according to how the site receives releases. Development is for sites whose files are updated separately. Saving the channel does not install a release. Saving a flag leaves the channel alone.
