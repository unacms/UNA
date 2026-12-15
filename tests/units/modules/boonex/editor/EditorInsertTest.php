<?php

/**
 * The Editor module has the functions the attachments' buttons call, as Quill and Froala do, and keeps an inserted
 * video, audio or poll (an iframe) in the saved text and when the text opens again.
 */
class EditorInsertTest extends BxDolTestCase
{
    private static function script(): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../../modules/boonex/editor/js/editor.js');
        if ($s === false)
            self::fail('editor.js is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testItHasTheFunctionsTheButtonsCall(): void
    {
        $s = self::script();
        foreach (['bx_editor_insert_html', 'bx_editor_insert_img', 'bx_editor_remove_img'] as $sFunction)
            $this->assertMatchesRegularExpression('/^function ' . $sFunction . ' \(/m', $s);
    }

    public function testAnIframeIsSavedAndReadBack(): void
    {
        $s = self::script();
        $this->assertStringContainsString('bxframe: BxFrameBlock', $s);
        $this->assertStringContainsString('bxframe: bx_ex_editor_custom_parser_bxframe', $s);
        $this->assertStringContainsString('BxFrameBlock.wrapFrames(doc);', $s);

        // Editor.js calls a tool's static prepare() itself
        $this->assertStringNotContainsString('static prepare', $s);
    }

    public function testOnlyTheLastSaveReachesTheForm(): void
    {
        $this->assertStringContainsString("if (iCurrent !== iSave)\n                return;", self::script());
    }

    public function testARealAsideIsNotTakenForAFrame(): void
    {
        $s = self::script();
        $this->assertStringContainsString("return {tags: ['BX-FRAME']};", $s);
        $this->assertStringNotContainsStringIgnoringCase("'aside'", $s);
    }

    public function testAFormWithoutATextFieldDoesNotBreakTheButtons(): void
    {
        // such a form passes an empty editor id, and $('#') throws
        $this->assertStringNotContainsString("$('#' + sEditorId).data(", self::script());
    }
}
