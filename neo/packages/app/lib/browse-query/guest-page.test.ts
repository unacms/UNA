import { test } from 'node:test'
import assert from 'node:assert/strict'
import { memberTabUpdatedAt, guestTabUpdatedAt, guestFeaturedPage, splitGuestGridRows, guestCardPriority, emptyProfileFeedFirst, guestProfileScene, isEmptyGuestTextBlock, isStaticGallery, matchingGuestPage, matchingMemberPage, type GuestPage } from './guest-page.ts'

const page: GuestPage = {
    guest_first_page: true, module: 'test', unit: 'card', request_url: '/browse',
    params: { start: 0, per_page: '12' }, data: [{ id: 1 }],
}
const endpoint = { ...page, guestPage: page }

test('server data includes genuinely empty lists, never an ordinary unrequested browse placeholder', () => {
    assert.equal(matchingGuestPage(endpoint), page)
    assert.deepEqual(matchingGuestPage({ ...endpoint, guestPage: { ...page, data: [] } })?.data, [])
    assert.equal(matchingGuestPage(page), undefined)
    assert.equal(matchingGuestPage(), undefined)
})

test('a new filter, endpoint, unit, module or subsequent page must fetch its own data', () => {
    for (const change of [{ params: { ...page.params, filters: { topic: 'new' } } },
        { request_url: '/other' }, { unit: 'list' }, { module: 'other' }]) {
        assert.equal(matchingGuestPage({ ...endpoint, ...change }), undefined)
    }
    const next = { ...page, params: { start: 12 } }
    assert.equal(matchingGuestPage({ ...next, guestPage: next }), undefined)
})

test('only the exact embedded slice can seed a direct guest pager visit', () => {
    const slice = { ...page, params: { start: 12, per_page: 12 }, data: [{ id: 13 }] }
    const paged = { ...slice, guestPage: slice }
    const url = 'posts-top?type=&start=12&per_page=12'
    assert.equal(matchingGuestPage(paged, url), slice)
    assert.equal(matchingGuestPage(paged, 'posts-top?start=12#list'), slice)
    assert.equal(matchingGuestPage({ ...paged, params: { ...slice.params, start: 24 } }, url), undefined)
    assert.equal(matchingGuestPage({ ...paged, params: { ...slice.params, category: 2 } }, url), undefined)
    for (const params of [{ start: -1, per_page: 12 }, { start: 1.5, per_page: 12 },
        { start: 12, per_page: 0 }, { start: 12, per_page: '12' }]) {
        const invalid = { ...slice, params }
        assert.equal(matchingGuestPage({ ...invalid, guestPage: invalid }, 'posts-top?start=' + params.start), undefined)
    }
    for (const query of ['', 'start=0', 'start=24', 'start=12&per_page=6', 'start=12&start=24',
        'start=12&per_page=12&per_page=6']) {
        assert.equal(matchingGuestPage(paged, 'posts-top?' + query), undefined)
    }
})

test('only an absent biography can be dropped from the initial guest profile rows', () => {
    const empty = { type: 'entity_text', data: false }
    const block = (content: typeof empty[]) => ({ type: 'block', data: { content } })
    assert.equal(isEmptyGuestTextBlock(block([empty])), true)
    assert.equal(isEmptyGuestTextBlock(block([{ ...empty, data: true }])), false)
    assert.equal(isEmptyGuestTextBlock(block([{ ...empty, type: 'form' }])), false)
    assert.equal(isEmptyGuestTextBlock(block([empty, { ...empty, type: 'info' }])), false)
    assert.equal(isEmptyGuestTextBlock({ ...block([empty]), type: 'feed' }), false)
    assert.equal(isEmptyGuestTextBlock(), false)
})

test('only the initially supplied profile shares the biography loading boundary', () => {
    const bio = { type: 'block', data: { content: [{ type: 'entity_text', data: 'Bio' }] } }
    const route = { link: '/profile', data: [bio] }
    assert.deepEqual(guestProfileScene(route, route.link), { ...route, initialGuestProfile: true })
    assert.equal(guestProfileScene(route, '/info'), route)
    assert.equal(guestProfileScene(route), route)
    assert.equal(guestProfileScene(undefined), undefined)
    const empty = { type: 'block', data: { content: [{ type: 'entity_text', data: false }] } }
    const other = { link: '/info', data: [empty, bio] }
    assert.deepEqual(guestProfileScene(other, route.link), { ...other, data: [bio], initialGuestProfile: false })
    assert.equal(other.data.length, 2)
})

test('the empty guest feed precedes sidebar rows without displacing configured blocks', () => {
    const empty = { type: 'block', data: { content: [{ type: 'entity_text', data: false }] } }
    const profile = { link: '/profile', data: [empty], endpoint: { unit: 'feed' } }
    const initial = guestProfileScene(profile, profile.link)
    assert.equal(emptyProfileFeedFirst(initial), true)
    const withMembers = { ...initial, data: [{ type: 'block' }] }
    assert.equal(emptyProfileFeedFirst(withMembers), true)
    assert.equal(emptyProfileFeedFirst(withMembers, [{ type: 'post' }]), false)
    assert.equal(emptyProfileFeedFirst({ ...initial, data: undefined }), false)
    assert.equal(emptyProfileFeedFirst({ ...initial, endpoint: { unit: 'card' } }), false)
    assert.equal(emptyProfileFeedFirst({ ...initial, initialGuestProfile: false }), false)
    assert.equal(emptyProfileFeedFirst(undefined), false)
})

test('a populated showcase can stay with its menus and loaded previews only', () => {
    const block = (type: string, data?: unknown) => ({ type: 'block', data: { content: [{ type, data }] } })
    const featured = block('browse_simple', { params: { view: 'showcase' }, data: [1] })
    const data = [block('menu'), featured, block('browse_simple', { data: [2] })]
    assert.equal(isStaticGallery({ data }), true)
    assert.equal(isStaticGallery({ data, endpoint: { request_url: '/browse' } }), false)
    assert.equal(isStaticGallery({ data: [featured, block('browse_simple')] }), false)
    assert.equal(isStaticGallery({ data: [featured, block('comments')] }), false)
    assert.equal(isStaticGallery({ data: [block('browse_simple', { params: { view: 'showcase' }, data: [] })] }), false)
})

test('Explore keeps loaded previews with the initial search field only', () => {
    const search = (query: unknown, mode = 'explore') => ({
        type: 'block', data: { content: [{ type: 'static', data: { element: 'search_window', mode, query } }] },
    })
    const list = { type: 'block', data: { content: [{ type: 'browse_simple', data: { data: [1] } }] } }
    assert.equal(isStaticGallery({ data: [search({}), list] }), true)
    assert.equal(isStaticGallery({ data: [search({ keyword: 'books' }), list] }), false)
    assert.equal(isStaticGallery({ data: [search({}, 'modal'), list] }), false)
    assert.equal(isStaticGallery({ data: [search({})] }), false)
    assert.equal(isStaticGallery({ data: [search({}), list], endpoint: { request_url: '/browse' } }), false)
})

test('only populated static galleries use document flow, regardless of block order', () => {
    const gallery = (view: string, data: unknown[]) => ({
        type: 'block', data: { content: [{ type: 'browse_simple', data: { params: { view }, data } }] },
    })
    const data = [gallery('row', [1]), gallery('list', [2]), gallery('gallery', [3])]
    assert.equal(isStaticGallery({ data }), true)
    assert.equal(isStaticGallery({ data: [gallery('galery', [1])] }), true)
    assert.equal(isStaticGallery({ data, endpoint: { request_url: '/browse' } }), false)
    assert.equal(isStaticGallery({ data: [gallery('gallery', []), ...data.slice(0, 2)] }), false)
    assert.equal(isStaticGallery({ data: [{ type: 'block' }] }), false)
    assert.equal(isStaticGallery(), false)
})

test('only a real first row matching the guest page gets the lead image hint', () => {
    const seed = { ...page, data: [{ id: 2 }] }
    assert.equal(guestCardPriority(seed, { id: 2 }, 0), 'all')
    assert.equal(guestCardPriority(seed, { id: 2 }, 1), undefined)
    assert.equal(guestCardPriority(seed, { id: 3 }, 0), undefined)
    assert.equal(guestCardPriority(seed, { id: 2, skeleton: true }, 0), undefined)
    assert.equal(guestCardPriority(undefined, {}, 0), undefined)
})

test('a letter avatar yields priority to the adjacent profile photo or cover only', () => {
    const initials = { id: 1 }
    const photo = { id: 2, image: { src: '/avatar.jpg' } }
    const cover = { id: 3, cover: { src: '/cover.jpg' } }
    const profiles = { ...page, unit: 'general-profile-card', data: [initials, photo, cover] }
    assert.equal(guestCardPriority(profiles, initials, 0), 'all')
    assert.equal(guestCardPriority(profiles, photo, 1), 'tablet')
    assert.equal(guestCardPriority(profiles, cover, 2), undefined)
    assert.equal(guestCardPriority(profiles, photo, 0), undefined)
    assert.equal(guestCardPriority(profiles, cover, 1), undefined)
    assert.equal(guestCardPriority(profiles, { ...photo, skeleton: true }, 1), undefined)
    assert.equal(guestCardPriority({ ...profiles, data: [initials, cover] }, cover, 1), 'tablet')
    assert.equal(guestCardPriority({ ...profiles, data: [cover, photo] }, photo, 1), undefined)
    assert.equal(guestCardPriority({ ...profiles, data: [photo, cover] }, photo, 0), 'all')
    assert.equal(guestCardPriority({ ...profiles, data: [initials, initials, photo] }, photo, 2), undefined)
    assert.equal(guestCardPriority({ ...page, data: [initials, photo] }, photo, 1), undefined)
    assert.equal(guestCardPriority({ ...profiles, data: [{ ...initials, skeleton: true }, photo] }, photo, 1), undefined)
    assert.equal(guestCardPriority({ ...profiles, data: [initials, { ...photo, unit: 'other' }] }, photo, 1), undefined)
    assert.equal(guestCardPriority({ ...profiles, data: [initials, initials] }, initials, 1), undefined)
})

test('guest grids keep cards together and stack sidebar and after-list blocks in Studio order', () => {
    const cards = [{ type: 'post', id: 1 }, { type: 'post', id: 2 }]
    const blocks = [{ type: 'block', id: 3 }, { type: 'block', id: 4 }]
    assert.deepEqual(splitGuestGridRows([...cards, ...blocks]), { listRows: cards, rowsAfter: blocks })
    assert.deepEqual(splitGuestGridRows(blocks), { listRows: [], rowsAfter: blocks })
    assert.equal(splitGuestGridRows(cards).listRows, cards)
    assert.deepEqual(splitGuestGridRows([]), { listRows: [], rowsAfter: [] })
})

test('Featured reuses only its own original guest rows, including an empty first page', () => {
    const featured = { ...page, params: { start: 0, per_page: 12, type: 'featured' } }
    const source = 'test:browse_featured'
    assert.equal(guestFeaturedPage(featured, source), featured)
    assert.deepEqual(guestFeaturedPage({ ...featured, data: [] }, source)?.data, [])
    assert.equal(guestFeaturedPage(featured, 'other:browse_featured'), undefined)
    assert.equal(guestFeaturedPage(featured, 'test:browse_latest'), undefined)
    assert.equal(guestFeaturedPage(featured, source, { start: 12 }), undefined)
    assert.equal(guestFeaturedPage({ ...featured, filter_form: {} }, source), undefined)
    assert.equal(guestFeaturedPage({ ...featured, params: { ...featured.params, start: 12 } }, source), undefined)
    assert.equal(guestFeaturedPage({ ...featured, request_url: '' }, source), undefined)
    assert.equal(guestFeaturedPage(page, source), undefined)
    assert.equal(guestFeaturedPage(undefined, source), undefined)
})

test('a guest profile tab keeps its original age only for the loaded page revision', () => {
    const route = { guestTab: { ts: 4, updatedAt: 123 }, pageData: {}, inited: true }
    assert.equal(guestTabUpdatedAt(route, 'profile', '', 4), 123)
    assert.equal(guestTabUpdatedAt(route, 'profile', '', 5), undefined)
    assert.equal(guestTabUpdatedAt(route, 'profile', 'search', 4), undefined)
    assert.equal(guestTabUpdatedAt(route, 'navigator', '', 4), undefined)
    for (const changed of [{ inited: false }, { guestTab: undefined }, { pageData: undefined },
        { pageData: { user: { id: 1 } } }, { pageData: { page_status: 403 } }]) {
        assert.equal(guestTabUpdatedAt({ ...route, ...changed }, 'profile', '', 4), undefined)
    }
})

test('a guest content grid hints just the first photo in the tablet row', () => {
    const text = { id: 1 }
    const other = { id: 2 }
    const photo = { id: 3, image: { src: '/photo.jpg' } }
    const cover = { id: 4, cover: { src: '/cover.jpg' } }
    const grid = { ...page, unit: 'general-content-card', data: [text, other, photo, cover] }

    assert.equal(guestCardPriority(grid, text, 0), 'all')
    assert.equal(guestCardPriority(grid, other, 1), undefined)
    assert.equal(guestCardPriority(grid, photo, 2), 'wide-tablet')
    assert.equal(guestCardPriority(grid, cover, 3), undefined)
    assert.equal(guestCardPriority({ ...grid, data: [text, cover, photo] }, cover, 1), 'tablet')
    assert.equal(guestCardPriority({ ...grid, data: [text, cover, photo] }, photo, 2), undefined)
    assert.equal(guestCardPriority({ ...grid, data: [photo, cover] }, cover, 1), undefined)
    assert.equal(guestCardPriority({ ...grid, data: [text, { ...other, skeleton: true }, photo] }, photo, 2), undefined)
    assert.equal(guestCardPriority({ ...grid, data: [text, { ...other, unit: 'other' }, photo] }, photo, 2), undefined)
    assert.equal(guestCardPriority(grid, cover, 2), undefined)
    assert.equal(guestCardPriority(grid, { ...photo, skeleton: true }, 2), undefined)
})

test('a member first page belongs to its authenticated profile and original endpoint', () => {
    const memberPage = { member_first_page_for: 7, unit: 'card', module: 'people', request_url: '/people', params: page.params, data: [] }
    const route = { ...memberPage, memberPage }
    assert.equal(matchingMemberPage(route, '7', 7), memberPage)
    assert.equal(matchingGuestPage(route), undefined)
    assert.equal(matchingMemberPage(endpoint, 7, 7), undefined)
    assert.equal(matchingMemberPage({ ...route, memberPage: { ...memberPage, member_first_page_for: 0 } }, 0, 0), undefined)
    for (const id of [undefined, false, 0, 8, 'other']) {
        assert.equal(matchingMemberPage(route, id, 7), undefined)
        assert.equal(matchingMemberPage(route, 7, id), undefined)
    }
    for (const change of [{ module: 'other' }, { unit: 'feed' }, { request_url: '/other' }, { params: { ...page.params } }])
        assert.equal(matchingMemberPage({ ...route, ...change }, 7, 7), undefined)
    const later = { ...memberPage, params: { start: 12 } }
    assert.equal(matchingMemberPage({ ...later, memberPage: later }, 7, 7), undefined)
    const feed = { ...memberPage, module: undefined, unit: 'feed' }
    assert.equal(matchingMemberPage({ ...feed, memberPage: feed }, 7, 7), feed)
})

test('lazy member tabs expire on refresh, access change or profile switch', () => {
    const tab = { memberTab: { ts: 2, updatedAt: 90, viewer: 7 }, pageData: { user: { id: 7 } }, inited: true }
    assert.equal(memberTabUpdatedAt(tab, '7', 2), 90)
    assert.equal(memberTabUpdatedAt(tab, 8, 2), undefined)
    assert.equal(memberTabUpdatedAt(tab, 7, 3), undefined)
    assert.equal(memberTabUpdatedAt({ ...tab, inited: false }, 7, 2), undefined)
    assert.equal(memberTabUpdatedAt({ ...tab, pageData: { user: { id: 8 } } }, 7, 2), undefined)
    assert.equal(memberTabUpdatedAt({ ...tab, pageData: { ...tab.pageData, page_status: 403 } }, 7, 2), undefined)
})
