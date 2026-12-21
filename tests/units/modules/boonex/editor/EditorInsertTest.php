<?php

/**
 * The Editor module has the functions the attachments' buttons call, as Quill and Froala do, and keeps an inserted
 * video, audio or poll (an iframe) in the saved text and when the text opens again.
 *
 * There is no JavaScript runner with a DOM here: this only guards that the code for it stays in the script, not
 * that it works in a browser.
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
        $this->assertStringContainsString("BxFrameBlock.wrap(doc, 'iframe', 'bx-frame');", $s);

        // Editor.js calls a tool's static prepare() itself
        $this->assertStringNotContainsString('static prepare', $s);
    }

    public function testCodeIsSavedEscaped(): void
    {
        $s = self::script();
        $this->assertStringContainsString('edjsHTML({code: bx_ex_editor_custom_parser_code,', $s);
        $this->assertStringContainsString("'<pre><code>' + $('<div>').text(block.data.code).html() + '</code></pre>'", $s);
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

    public function testAnEditorWithoutImagesStillDropsPastedOnes(): void
    {
        // its tool for the attachments' pictures takes only what the script wraps as it reads the saved text
        $s = self::script();
        $this->assertStringContainsString("return {tags: ['BX-IMAGE']};", $s);
        $this->assertStringNotContainsStringIgnoringCase("return {tags: ['img']};", $s);
    }

    public function testSplittingAParagraphKeepsItsOtherPicturesAndEnds(): void
    {
        // two pictures in a row: the part with the second one has no text, and removing it left the loop without an end
        $s = self::script();
        $this->assertStringContainsString('while (oHolder.parentNode && oHolder.parentNode !== oDoc.body) {', $s);
        $this->assertStringContainsString("!oPart.textContent.trim() && !oPart.querySelector('img, iframe, video, audio, hr')", $s);
    }

    public function testDeletingAVideoFindsItsFrameInASavedText(): void
    {
        $sRoot = __DIR__ . '/../../../../../modules/base/';
        $this->assertStringContainsString("'iframe[src=\"' + sEmbedBaseUrl + iFileId + '\"]'", (string)file_get_contents($sRoot . 'general/js/forms.js'));
        foreach (['video', 'sound'] as $sType)
            $this->assertStringContainsString("{js_instance_name}, '__embed_url__');", (string)file_get_contents($sRoot . 'text/template/form_ghost_template_' . $sType . '.html'));
    }

    public function testAFormWithoutATextFieldDoesNotBreakTheButtons(): void
    {
        // such a form passes an empty editor id, and $('#') throws
        $this->assertStringNotContainsString("$('#' + sEditorId).data(", self::script());
    }
}
