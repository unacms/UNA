const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('a comment form submits once while pending and recovers after an error', async ({ page }) => {
  const root = path.resolve(__dirname, '../../../..');
  await page.setContent(`
    <div class="cmt-reply"><form method="post" action="/comment"><div>
      <textarea name="cmt_text">Draft</textarea><button>Post</button>
    </div></form></div>
    <div class="cmt-reply"><form method="post" action="/comment"><div>
      <textarea name="cmt_text">Reply</textarea><button>Reply</button>
    </div></form></div>
  `);
  for (const file of ['plugins_public/jquery/jquery.min.js', 'plugins_public/jquery.form.min.js', 'inc/js/classes/BxDolCmts.js'])
    await page.addScriptTag({ path: path.join(root, file) });

  await page.evaluate(() => {
    // Hold the transport so the test controls precisely when the response arrives.
    window.requests = [];
    $.ajaxTransport('+json', () => ({
      send(headers, done) {
        window.requests.push((status, data) => done(status, 'test', { json: data }));
      },
      abort() {},
    }));
    const cmts = window.oCmts = new BxDolCmts({ sRootUrl: '/' });
    window.bx_loading_btn = () => {};
    cmts._getCmt = cmts.cmtUpdateCounter = () => {};
    window.refresh = [];
    $.ajaxTransport('+*', () => ({
      send(headers, done) {
        window.refresh.push((status, html) => done(status, 'test', { text: html }));
      },
      abort() {},
    }));
    $.fn.bxProcessHtml = function () { return this; };
    $('form').each(function () { cmts.cmtInitFormPost($(this)); });
  });
  const submit = index => page.locator('form').nth(index).evaluate(form => form.requestSubmit());
  const count = () => page.evaluate(() => window.requests.length);
  const first = page.locator('form').first();
  await page.getByRole('button', { name: 'Post' }).click();
  await submit(0);
  expect(await count()).toBe(1);
  await expect(first).toHaveAttribute('aria-busy', 'true');
  await submit(1);
  expect(await count()).toBe(2);

  await page.evaluate(() => window.requests[0](503, {}));
  await expect(page.locator('textarea').first()).toHaveValue('Draft');
  await submit(0);
  expect(await count()).toBe(3);
  await page.evaluate(() => window.requests[2](200, { id: 1, parent_id: 0 }));
  // The server accepted the comment, but the replacement form has not arrived.
  await submit(0);
  expect(await count()).toBe(3);
  await page.evaluate(() => window.requests[1](200, { id: 2, parent_id: 1 }));
  await expect(page.locator('form')).toHaveCount(1);
  await page.evaluate(() => window.refresh[0](503, ''));
  await expect(first).not.toHaveAttribute('aria-busy', 'true');
  await page.locator('textarea').fill('Another comment');
  await submit(0);
  await page.evaluate(() => window.requests[3](200, { id: 3, parent_id: 0 }));
  await page.evaluate(() => window.refresh[1](200, '<div><form method="post" action="/comment"><div><textarea name="cmt_text"></textarea><button>Post</button></div></form></div>'));
  await expect(page.locator('textarea')).toHaveValue('');
  await page.locator('textarea').fill('New draft');
  await submit(0);
  await submit(0);
  expect(await count()).toBe(5);
});
