# Tailwind 4 compatibility build

Use this on a development install to compare the same UNA templates and Studio
settings with the two compilers. Start with the normal root dependencies and
public assets installed. Run these commands from the repository root with
Node 22 or newer and Yarn Classic.

```sh
yarn --cwd scripts/tailwind-v4 install --frozen-lockfile --ignore-scripts
yarn --cwd scripts/tailwind-v4 test
yarn --cwd scripts/tailwind-v4 generate
```

In Studio > Settings > Interface, note the previous **Active Tailwind build**,
select `tailwind.v4.min.css`, save and clear the CSS and template caches.
This affects all visitors to this install. Check both the site and Studio.
Restore the previous selection and clear the caches before removing the file
or rebuilding public assets. A normal root build cleans `plugins_public`.
Run the preview generator again after a rebuild.

The generator reads the root theme, plugins, content globs, safelist and
`template/css/tailwind.css`. It adapts shared classes used with `@apply` in
memory. UNA also loads unlayered CSS, so the output keeps the normal order of
base, components and utilities without making unlayered overrides win
regardless of specificity. Studio discovers the extra file in
`plugins_public/tailwind/css/`. No generated CSS belongs in Git.

## Before changing the default

- Check the [browser requirements and removed utilities](https://tailwindcss.com/docs/upgrade-guide).
  In particular, older templates use separate background, border and ring
  opacity classes. Compare Artificer overlays and focused upload fields before
  converting the pairs to slash opacity syntax.
- Compare custom templates, Designer overrides, compact mode, high contrast,
  dark mode and signed-in Studio screens. Check keyboard focus and touch sizes.
- Recheck the maximum build and the smaller site-only bundle separately.
  This command produces a single full preview for both Studio and regular pages.
