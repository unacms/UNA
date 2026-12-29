import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const script = readFileSync(new URL('../../../../modules/boonex/shopify/js/shop.js', import.meta.url), 'utf8')
const product = (id, handle) => ({
    id: 'gid://shopify/Product/' + id, handle,
    variants: { nodes: [{ id: 'gid://shopify/ProductVariant/' + id }] },
})

async function buy(code, result) {
    const state = { alerts: [], loading: [], lines: [], location: {} }
    const context = {
        location: state.location,
        $: link => link,
        _t: key => key,
        bx_alert: key => state.alerts.push(key),
        bx_loading_btn: (_, value) => state.loading.push(value),
        fetch: async (_, request) => {
            const {query, variables} = JSON.parse(request.body)
            if (query.includes('cartCreate')) {
                state.lines.push(...variables.input.lines)
                const cart = {checkoutUrl: 'https://shop.example/checkout'}
                return {ok: true, json: async () => ({data: {cartCreate: {cart, userErrors: []}}})}
            }
            state.lookup = variables
            return {ok: true, json: async () => ({data: result})}
        },
    }
    vm.runInNewContext(script, context)
    new context.BxShopifyShop({sDomain: 'shop.example'}).buyProduct(code, {})
    await new Promise(resolve => setImmediate(resolve))
    assert.deepEqual(state.loading, [true, false])
    return state
}

test('a numeric handle and ID referring to different products never create a cart', async () => {
    const state = await buy('123', {byId: product('123', 'blue'), byHandle: product('456', '123')})
    assert.deepEqual(state.lookup, {id: 'gid://shopify/Product/123', handle: '123'})
    assert.deepEqual(state.lines, [])
    assert.equal(state.location.href, undefined)
    assert.deepEqual(state.alerts, ['_bx_shopify_err_load_product'])
})

for (const [title, code, result, expected] of [
    ['handle', 'blue', {product: product('123', 'blue')}, '123'],
    ['numeric handle only', '123', {byId: null, byHandle: product('456', '123')}, '456'],
    ['ID only', '123', {byId: product('123', 'blue'), byHandle: null}, '123'],
    ['same product both ways', '123', {byId: product('123', '123'), byHandle: product('123', '123')}, '123'],
]) {
    test(title + ' selects the matching variant once', async () => {
        const state = await buy(code, result)
        assert.deepEqual(state.lines, [{merchandiseId: 'gid://shopify/ProductVariant/' + expected, quantity: 1}])
        assert.equal(state.location.href, 'https://shop.example/checkout')
        assert.deepEqual(state.alerts, [])
    })
}
