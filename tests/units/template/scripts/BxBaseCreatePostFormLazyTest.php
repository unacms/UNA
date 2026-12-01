<?php

/**
 * The "Create post" block renders only the composer placeholder: the module's form, its editor
 * and uploaders are loaded by BxDolCreatePost.js when the member is about to use it.
 */
class BxBaseCreatePostFormLazyTest extends BxDolTestCase
{
    protected function render(): string
    {
        return BxDolTemplate::getInstance()->parseHtmlByName('create_post_form.html', [
            'active_box' => '<div class="bx-db-container"></div>',
            'default' => 'bx_posts',
            'default_uri' => 'posts',
            'placeholder' => 'Write here...',
            'user_thumb' => '',
            'js_object' => 'oBxDolCreatePost',
            'js_content' => '',
        ]);
    }

    public function testPlaceholderIsAKeyboardButtonThatLoadsTheForm()
    {
        $s = $this->render();

        $this->assertStringContainsString('<template class="sys-cpf-active-box"><div class="bx-db-container"></div></template>', $s);
        $this->assertMatchesRegularExpression('/<div class="sys-cpf-form sys-cpf-default[^"]*">/', $s);
        $this->assertMatchesRegularExpression('/<button type="button" class="sys-cpf-trigger[^"]*"[^>]*onclick="oBxDolCreatePost\.getForm\(\'bx_posts\', \'posts\', this\)"/', $s);
        $this->assertStringNotContainsString('role="button"', $s, 'Native <button> replaces the ARIA role="button" div.');
    }

    public function testFormIsNotRenderedUpFront()
    {
        $s = $this->render();

        $this->assertMatchesRegularExpression('/<div class="sys-cpf-form sys-cpf-bx_posts" style="display:none">\s*<\/div>/', $s);
        $this->assertStringNotContainsString('<form', $s);
        $this->assertStringNotContainsString('__form__', $s);
    }
}
