<?php

/**
 * Editor.js (bx_editor) fills its input box width without centered max-width gutters,
 * reserves only a compact start gutter for block tools on desktop, and avoids excessive bottom padding.
 */
class EditorSpacingTest extends BxDolTestCase
{
    public function testEditorCssRemovesCenteredMaxWidthAndUsesCompactStartGutter()
    {
        $sCss = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/editor/template/css/main.css');
        $this->assertNotFalse($sCss);

        $this->assertStringNotContainsString('calc(100% - 60px)', $sCss);
        $this->assertStringContainsString('.bx-form-input-html-editor .ce-block__content', $sCss);
        $this->assertStringContainsString('max-width: none;', $sCss);
        $this->assertStringContainsString('margin-inline: 0 !important;', $sCss);
        $this->assertStringContainsString('padding-inline-start: 3.375rem;', $sCss);
    }

    public function testEditorJsUsesCompactMinHeight()
    {
        $sJs = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/editor/js/editor.js');
        $this->assertNotFalse($sJs);

        $this->assertMatchesRegularExpression('/minHeight:[^,\n]*:\s*16\b/', $sJs);
    }
}
