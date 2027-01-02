# Build a page from rows

Open **Studio → Pages** and choose **New Page** or open **Settings** on an existing page. In **Layout**, enable **Custom rows**.

1. Choose the number of columns. Changing the count makes them equal.
2. To change their proportions, enter positive whole numbers separated by a colon. For example, `1:2` gives the second column twice the available space of the first.
3. Select **Full window width** to let that row extend beyond the normal page width. Individual blocks may still have their own padding or width rules.
4. Add or remove rows as needed. The numbers in each preview correspond to block positions, starting at the top left in a left-to-right language.
5. Save the page, then drag blocks into the numbered positions.

A page can have up to 16 rows, with 1–6 columns per row and weights from 1 to 99. Phones stack columns in order.

## What happens to existing blocks

Blocks keep their numbered positions. For example, changing two equal columns to a single column followed by a row of three moves the second position to the start of the second row. If a position disappears, its blocks move to **Inactive Blocks**. Adding columns later leaves those blocks inactive until you move them back.

Selecting a preset clears the custom rows when you save. The same rule for inactive blocks applies.

## Example for developers

The page stores `1;1:1:1;!1;1:2` in `sys_objects_page.layout_rows` for this example.

| Row | Positions | Width | Proportions |
| --- | --- | --- | --- |
| 1 | 1 | Page | One column |
| 2 | 2, 3, 4 | Page | Three equal columns |
| 3 | 5 | Window | One column |
| 4 | 6, 7 | Page | 1 to 2 |

UNA validates the layout before saving it. A missing or invalid stored value falls back to the page's preset. The app response keeps the preset name in `layout` and supplies `layout_rows` only for an allowed page with custom rows outside the splash layout. Each row has a boolean `full` flag and a `columns` array of integer weights. Read blocks by `elements.cell_1` through `elements.cell_7` in this example. An empty cell still has a position.

NEO uses the rows for general page layouts. Explicit app layouts and the dedicated sign-in and task views retain their own rendering. Check the Site and Apps switches on each block when comparing clients.
