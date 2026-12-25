/// <reference types="node" />
// Run with `node --test packages/app/lib/form/front-matter-rule.test.ts` from the NEO root.
import assert from 'node:assert/strict';
import test from 'node:test';
import { createFormControl } from 'react-hook-form';
import { frontMatterErrorText, withFrontMatterRule } from './front-matter-rule.ts';

const BROKEN = '---\ntitle: Page\nmenu: [one\n---\nText';
const FIXED = '---\ntitle: Page\nmenu: [one]\n---\nText';

/** A form with one Markdown field, as `Form` makes it. */
function markdownForm(name: string, rules = {}) {
    const form = createFormControl<Record<string, string>>({ mode: 'onChange', defaultValues: { [name]: BROKEN } });
    const state = { errors: {} as Record<string, any>, submitCount: 0 };
    form.subscribe({
        formState: { errors: true, submitCount: true },
        callback: ({ errors, submitCount }) => {
            Object.assign(state, { errors: errors ?? {}, submitCount: submitCount ?? state.submitCount });
        },
    });
    form.register(name, withFrontMatterRule(rules, (line) => `Line ${line}`));
    let saved = 0;
    return { form, state, save: form.handleSubmit(() => { saved += 1; }), saved: () => saved };
}

for (const name of ['body', 'body-de']) {
    test(`broken front matter in ${name} stops Save and says which line, until it is fixed`, async () => {
        const { form, state, save, saved } = markdownForm(name);

        await save();
        assert.equal(saved(), 0);
        assert.match(frontMatterErrorText(state, name) ?? '', /^Line [34]$/);

        form.setValue(name, FIXED, { shouldValidate: true });
        await save();
        assert.equal(saved(), 1);
        assert.equal(frontMatterErrorText(state, name), undefined);
    });
}

test("a field's own rule still runs", async () => {
    for (const validate of [() => 'Own', { own: () => 'Own' }]) {
        const { form, state, save, saved } = markdownForm('body', { validate });
        form.setValue('body', FIXED);
        await save();
        assert.equal(saved(), 0);
        assert.equal(state.errors.body?.message, 'Own');
    }
});

test('no message before the first Save, nor for an error UNA sent', () => {
    const error = { type: 'frontMatter', message: 'Line 3' };
    assert.equal(frontMatterErrorText({ errors: { body: error }, submitCount: 0 }, 'body'), undefined);
    assert.equal(frontMatterErrorText({ errors: { body: error }, submitCount: 1 }, 'body'), 'Line 3');
    assert.equal(
        frontMatterErrorText({ errors: { body: { type: 'server', message: 'Empty' } }, submitCount: 1 }, 'body'),
        undefined,
    );
});
