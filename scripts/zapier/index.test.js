const { test, beforeEach, afterEach } = require('node:test')
const assert = require('node:assert/strict')
const app = require('./index')

const trigger = app.triggers.new_post.operation
const search = app.searches.find_post.operation
const site = 'https://example.org/community/'
const post = { ...trigger.sample, state: 'published', audience: 'public' }

const previous = process.env.UNA_SITE_URL
beforeEach(() => { process.env.UNA_SITE_URL = site })
afterEach(() => {
  if (previous === undefined) delete process.env.UNA_SITE_URL
  else process.env.UNA_SITE_URL = previous
})

function fixture(...responses) {
  return {
    urls: [],
    async request(options) {
      assert.equal(options.redirect, 'error')
      assert.deepEqual(options.headers, { Accept: 'application/json' })
      assert.equal(options.method ?? 'GET', 'GET')
      this.urls.push(new URL(options.url))
      const result = responses.shift()
      assert.ok(result, 'unexpected request')
      return {
        status: result.status ?? 200,
        data: result,
        throwForStatus() {
          if (this.status >= 400) throw new Error('HTTP ' + this.status)
        },
      }
    },
  }
}

test('polling follows filtered pages, preserves order and only emits public post fields', async () => {
  const z = fixture(
    { items: [], next_cursor: 'a/+&b' },
    { items: [
      { ...post, id: '44', audience: 'members' },
      { ...post, id: '43', state: 'scheduled' },
      { ...post, author: { id: 10 }, body_html: 'hidden', viewer: {} },
    ], next_cursor: 'next' },
    { items: [post, { ...post, id: '41' }], next_cursor: 'last' })
  assert.deepEqual(await trigger.perform(z), [trigger.sample, { ...trigger.sample, id: '41' }])
  assert.equal(z.urls.length, 3)
  assert.equal(z.urls[0].pathname, '/community/api/v2/posts')
  assert.equal(z.urls[0].searchParams.get('sort'), 'recent')
  assert.equal(z.urls[1].searchParams.get('cursor'), 'a/+&b')
})

test('polling stops on repeated cursors and after 50 distinct posts', async () => {
  const z = fixture({ items: [], next_cursor: 'x' }, { items: [], next_cursor: 'x' })
  assert.deepEqual(await trigger.perform(z), [])
  const items = Array.from({ length: 50 }, (_, i) => ({ ...post, id: String(99 - i) }))
  assert.equal((await trigger.perform(fixture({ items, next_cursor: 'more' }))).length, 50)
})

test('lookup never accepts a URL or a path as a post ID', async () => {
  const z = fixture(post)
  for (const id of ['0', '-1', '1/2', '3?query', 'https://example.org', '']) {
    await assert.rejects(search.perform(z, { inputData: { id } }), /positive/)
  }
  assert.deepEqual(await search.perform(z, { inputData: { id: '42' } }), [trigger.sample])
  assert.equal(z.urls[0].href, site + 'api/v2/posts/42')
})

test('private, unpublished and missing records are not search matches', async () => {
  for (const response of [
    { status: 403, type: 'urn:una:problem:forbidden' },
    { status: 404, type: 'urn:una:problem:not_found' },
    { ...post, audience: 'private' },
    { ...post, state: 'hidden' },
  ]) {
    assert.deepEqual(await search.perform(fixture(response), { inputData: { id: '42' } }), [])
  }
})

test('invalid responses, API failures and mismatched IDs surface as errors', async () => {
  for (const response of [{ status: 503 }, { status: 429 }, { error: 'invalid' }, { items: [{ ...post, url: 'https://elsewhere.example/post' }] }]) {
    await assert.rejects(trigger.perform(fixture(response)))
  }
  await assert.rejects(search.perform(fixture(post), { inputData: { id: '7' } }), /does not match/)
})

test('the configured site requires HTTPS and contains no credentials or query', async () => {
  const z = fixture()
  for (const url of ['http://example.org', 'https://example.org/?query', 'https://user@example.org']) {
    process.env.UNA_SITE_URL = url
    await assert.rejects(trigger.perform(z), /UNA_SITE_URL/)
  }
  assert.deepEqual(z.urls, [])
})

test('unexpected successful payloads are not confused with private posts', async () => {
  for (const response of [{}, [], { error: 'invalid' }, { state: 'published' }, { audience: 'public' }]) {
    await assert.rejects(search.perform(fixture(response), { inputData: { id: '42' } }), /UNA/)
    await assert.rejects(trigger.perform(fixture({ items: [response] })), /UNA/)
  }
  await assert.rejects(trigger.perform(fixture({ items: [null] })), /UNA/)
})

test('server and proxy errors are not UNA missing-post responses', async () => {
  for (const response of [{ status: 403 }, { status: 404 }, { status: 404, type: 'urn:una:problem:forbidden' }]) {
    await assert.rejects(search.perform(fixture(response), { inputData: { id: '42' } }), /HTTP/)
  }
})

test('a missing or malformed site root reports which setting to fix before any request', async () => {
  const z = fixture()
  delete process.env.UNA_SITE_URL
  await assert.rejects(trigger.perform(z), /UNA_SITE_URL/)
  for (const root of ['', 'example.org', 'https://']) {
    process.env.UNA_SITE_URL = root
    await assert.rejects(trigger.perform(z), /UNA_SITE_URL/)
  }
  assert.deepEqual(z.urls, [])
})
