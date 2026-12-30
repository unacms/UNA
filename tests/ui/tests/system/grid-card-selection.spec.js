const { test, expect } = require('@playwright/test');
const path = require('node:path');

test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

test('card actions leave the first row checkbox tappable', async ({ page }) => {
  // AG's card renderer puts the action strip before the fields. Both the
  // shared grid class and the card-specific class apply to the same strip.
  await page.setContent(`
    <div class="bx-grid-ag bx-grid-ag-phone">
      <div class="bx-grid-ag-card bx-grid-ag-card-has-actions">
        <div class="bx-grid-ag-card-actions bx-grid-ag-actions">
          <button class="bx-btn">Edit</button>
        </div>
        <dl class="bx-grid-ag-card-fields">
          <div class="bx-grid-ag-card-field">
            <dt class="bx-grid-ag-card-caption">
              <input type="checkbox" class="bx-grid-ag-card-check" aria-label="Select">
              <span>Item</span>
            </dt>
            <dd class="bx-grid-ag-card-value">Example</dd>
          </div>
        </dl>
      </div>
    </div>
  `);
  await page.addStyleTag({ path: path.resolve(__dirname, '../../../../template/css/grid_ag.css') });
  const checkbox = page.getByRole('checkbox');
  await checkbox.tap();
  await expect(checkbox).toBeChecked();
  await page.getByRole('button').tap();
  await expect(checkbox).toBeChecked();
  await checkbox.tap();
  await expect(checkbox).not.toBeChecked();
});
