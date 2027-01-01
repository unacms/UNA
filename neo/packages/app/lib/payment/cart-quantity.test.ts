import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cartQuantityRequest } from './cart-quantity.ts';

const request = 'store/add_to_cart_api/&params[]=5_18_60_1';

test('the selected count follows the original descriptor and respects the supplied limit', () => {
    for (const value of ['1', '3', '12'])
        assert.equal(cartQuantityRequest(request, value, 12), request + '&params[]=' + value);
});

test('malformed or excessive counts cannot start a cart request', () => {
    for (const value of ['', '0', ' 1', '3 ', '+2', '2.5', '1e2', '-1', '13', '1&params[]=3', '1\n'])
        assert.equal(cartQuantityRequest(request, value, 12), null);
    assert.equal(cartQuantityRequest('', '1', 12), null);
    assert.equal(cartQuantityRequest(request, '1', NaN), null);
});
