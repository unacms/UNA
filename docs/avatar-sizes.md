# Avatar sizes in UNA templates

In Studio, open Artificer or Lucid and edit **Custom Styles**. For Lucid, choose the mix the site uses. A saved mix can override the template's general settings.

Use any of these properties. An omitted property keeps the template's size.

| Property | Standard class | Default at a 16 px root |
| --- | --- | --- |
| `--bx-size-icon` | `.bx-def-icon-size` | 32 px |
| `--bx-size-thumb` | `.bx-def-thumb-size` | 44 px |
| `--bx-size-avatar` | `.bx-def-ava-size` | 96 px |
| `--bx-size-avatar-big` | `.bx-def-ava-big-size` | 192 px |

For example, use a larger thumbnail in regular mode and the stock size in compact mode.

```css
:root {
    --bx-size-thumb: 3rem;
}

html[data-density="compact"] {
    --bx-size-thumb: 2.75rem;
}
```

Use a length such as `rem` so browser text scaling keeps the picture in proportion. Set the property on a container to limit it to that section. Remove the override to restore the template default.

The standard classes size the displayed box, including places that reuse these classes for other thumbnails. Lucid also uses the value for the matching height limits and left indent. Artificer's smaller profile menu uses the icon tier. Components with specific dimensions, such as the compact cover, can override these defaults. Check narrow menus and cards with long names when increasing sizes.

These settings apply to the selected UNA web template. They leave NEO, image cropping, generated image files and upload limits unchanged.
