const { version: platformVersion } = require('zapier-platform-core')
const { version } = require('./package.json')

const pageSize = 50
const maxPages = 3
const postId = /^[1-9][0-9]{0,9}$/

// This private integration belongs to one site. Zap fields never supply the host.
function endpoint() {
  const message = 'Set UNA_SITE_URL to the HTTPS address of the UNA installation.'
  let site
  try {
    site = new URL(process.env.UNA_SITE_URL)
  } catch {
    throw new Error(message)
  }
  if (site.protocol !== 'https:' || site.username || site.password || site.search || site.hash) {
    throw new Error(message)
  }
  if (!site.pathname.endsWith('/')) site.pathname += '/'
  return new URL('api/v2/posts', site)
}

async function request(z, url, lookup = false) {
  const response = await z.request({
    url: url.href,
    headers: { Accept: 'application/json' },
    redirect: 'error',
    skipThrowForStatus: true,
  })
  if (lookup && (
    (response.status === 403 && response.data?.type === 'urn:una:problem:forbidden') ||
    (response.status === 404 && response.data?.type === 'urn:una:problem:not_found')
  )) return null
  response.throwForStatus()
  if (response.status !== 200 || !response.data || typeof response.data !== 'object' || Array.isArray(response.data)) {
    throw new Error('Expected a UNA API v2 response. Check the site address and API settings.')
  }
  return response.data
}

function publicPost(post, site) {
  if (!post || typeof post !== 'object' || Array.isArray(post) ||
      typeof post.state !== 'string' || typeof post.audience !== 'string') {
    throw new Error('Invalid UNA post data.')
  }
  if (post.state !== 'published' || post.audience !== 'public') return null
  const id = String(post.id)
  if (!postId.test(id) || typeof post.title !== 'string' || !post.published_at) {
    throw new Error('Invalid UNA post data.')
  }
  const link = new URL(post.url)
  if (link.origin !== site.origin || link.username || link.password) {
    throw new Error('The post link does not belong to the configured UNA site.')
  }
  // Do not forward profile details, media, HTML, or viewer data into the Zap.
  return {
    id,
    title: post.title,
    summary: post.summary || '',
    url: link.href,
    published_at: post.published_at,
  }
}

async function recent(z) {
  const url = endpoint()
  url.searchParams.set('sort', 'recent')
  url.searchParams.set('limit', pageSize)
  const results = new Map()
  const cursors = new Set()
  for (let page = 0; page < maxPages; page++) {
    const data = await request(z, url)
    if (!Array.isArray(data.items)) throw new Error('Expected a UNA posts list.')
    for (const item of data.items) {
      const post = publicPost(item, url)
      if (post) results.set(post.id, post)
      if (results.size === pageSize) return Array.from(results.values())
    }
    // A short or empty page can still have a cursor after visibility filtering.
    const cursor = data.next_cursor
    if (!cursor || cursors.has(cursor)) break
    if (typeof cursor !== 'string') throw new Error('Invalid UNA page cursor.')
    cursors.add(cursor)
    url.searchParams.set('cursor', cursor)
  }
  return Array.from(results.values())
}

async function find(z, bundle) {
  const id = String(bundle.inputData.id)
  if (!postId.test(id)) throw new Error('Enter a positive UNA post ID.')
  const url = endpoint()
  url.pathname += '/' + id
  const data = await request(z, url, true)
  if (data === null) return []
  const post = publicPost(data, url)
  if (post && post.id !== id) throw new Error('The returned post ID does not match.')
  return post ? [post] : []
}

const sample = {
  id: '42',
  title: 'Community garden opening',
  summary: 'Join us on Saturday for the first planting day.',
  url: 'https://example.org/view-post/community-garden-opening',
  published_at: '2026-05-08T10:00:00Z',
}
const outputFields = [
  { key: 'id', label: 'Post ID' },
  { key: 'title', label: 'Title' },
  { key: 'summary', label: 'Summary' },
  { key: 'url', label: 'Post URL' },
  { key: 'published_at', label: 'Published at', type: 'datetime' },
]

module.exports = {
  version,
  platformVersion,
  triggers: {
    new_post: {
      key: 'new_post',
      noun: 'Post',
      display: {
        label: 'New Public Post',
        description: 'Triggers when a new public post appears on the UNA site.',
      },
      operation: { perform: recent, sample, outputFields },
    },
  },
  searches: {
    find_post: {
      key: 'find_post',
      noun: 'Post',
      display: {
        label: 'Find Public Post',
        description: 'Finds a public post on the UNA site by its post ID.',
      },
      operation: {
        inputFields: [{ key: 'id', label: 'Post ID', required: true, type: 'string' }],
        perform: find,
        sample,
        outputFields,
      },
    },
  },
}
