// Run with `node --test packages/app/lib/payment/checkout-params.test.ts` from the NEO root (Node 24 strips the types).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkoutReturnUrl, finalizeQuery, isCheckoutPaid, isCheckoutReturn, itemsToParam } from './checkout-params.ts';

test('the return address is the app origin and the payment page', () => {
    assert.equal(checkoutReturnUrl('neo://app'), 'neo://app/payment/complete');
    assert.equal(checkoutReturnUrl('neo://app/'), 'neo://app/payment/complete');
});

test('only the return address with status=success is a payment', () => {
    const back = 'neo://app/payment/complete';
    assert.equal(isCheckoutPaid(back + '?status=success', back), true);
    assert.equal(isCheckoutPaid(back + '?status=cancel', back), false);
    assert.equal(isCheckoutPaid(back + '?status=successful', back), false);
    assert.equal(isCheckoutPaid(back, back), false);
    assert.equal(isCheckoutPaid('neo://other/payment/complete?status=success', back), false);
});

test('the return link is told from the app\'s other links', () => {
    assert.equal(isCheckoutReturn('neo://app/payment/complete?status=cancel'), true);
    assert.equal(isCheckoutReturn('neo://app/payment/complete'), true);
    assert.equal(isCheckoutReturn('neo://app/payment/completed'), false);
    assert.equal(isCheckoutReturn('neo://acl-view'), false);
});

test('a checkout is finished with its order and session', () => {
    const items = itemsToParam(['1_5_11_1']);
    const query = new URLSearchParams(finalizeQuery({ payment_type: 'recurring', seller_id: 1, items }, 'cs_test_1'));
    assert.deepEqual(query.getAll('params[]'), ['recurring', '1', 'stripe_v3', '1_5_11_1', btoa('/payment-sbs-list-my')]);
    assert.equal(query.get('session_id'), 'cs_test_1');
});
