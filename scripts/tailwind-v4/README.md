# Building UNA stylesheets

Run the build from the repository root with Node 24 and Yarn Classic. The
regular dependency install already builds the public files. To rebuild only
the stylesheets and run the compiler tests after an install, use

```sh
yarn build:tailwind-min
yarn build:tailwind-max
node --test scripts/tailwind-v4/generate.test.cjs
```

The standard build uses Tailwind 4. Studio and the installer load
`plugins_public/tailwind/css/tailwind.min.css`. The site uses the smaller
`plugins_public/tailwind/tailwind.site.min.css` when the standard build is
selected. The second file omits rules that require Studio. The filenames
and the Studio setting stay the same on upgrade.

Both builds read `template/css/tailwind.css`. The v4 compiler adapts the
shared directives in memory, reads the content globs and literal safelist
from `tailwind.config.js` and preserves the cascade with unlayered site
and Studio styles. Use the shared theme and Designer variables for new
utilities. Use slash opacity with the color and `flex-initial` for an item
that should start at its specified width. In v4, `flex-0` sets a zero basis.

## Keeping custom templates working

For a template that depends on older utilities or browsers outside the
[v4 browser requirements](https://tailwindcss.com/docs/upgrade-guide#browser-requirements),
choose `tailwind.max.css` under **Studio > Settings > Interface > Active
Tailwind build**. Save and clear the CSS and template caches. This selects
the v3 compatibility stylesheet site-wide. It is much larger. To switch
back, select `tailwind.min.css` and clear the same caches. Check any
operator-supplied stylesheet separately.

The maximum build copies the checked-in `scripts/tailwind.max.css`. To
regenerate it after changing shared CSS, templates or `tailwind.config.full.js`,
run `yarn generate:tailwind-max` followed by `yarn build:tailwind-max`.
The standard build runs the pinned v4 compiler through `@tailwindcss/node`
and `@tailwindcss/oxide`. Only the maximum build runs the root v3 CLI.
Keeping the v3 dependency at the root also gives the shared typography
plugin its original color palette when regenerating the compatibility file.
Keep common theme settings in sync between the two configs. Commit the
updated maximum stylesheet and leave `plugins_public` out of Git.
