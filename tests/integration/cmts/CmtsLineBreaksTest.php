<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CmtsLineBreaksTest extends BxDolIntegrationTestCase
{
    private function clean(string $sText, string $sPass, string $sDisplay): string
    {
        $oForm = clone BxDolForm::getObjectInstance('sys_comment', $sDisplay, false, 'line_breaks');
        $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
        $oForm->aInputs['cmt_text']['db']['pass'] = $sPass;
        $oForm->initChecker([], ['cmt_text' => $sText]);
        return $oForm->getCleanValue('cmt_text');
    }

    public function testPlainCommentKeepsOneBreakAndEscapesMarkup(): void
    {
        foreach (['sys_comment_post', 'sys_comment_edit'] as $sDisplay) {
            $this->assertSame(
                bx_process_input("Café\r\nB <b>text</b>", BX_DATA_TEXT_MULTILINE),
                $this->clean("Café\r\n \t\n\r\nB <b>text</b>", 'XssMultiline', $sDisplay)
            );
        }
    }

    public function testEmptyEditorParagraphsAndRepeatedBreaks(): void
    {
        foreach (['sys_comment_post', 'sys_comment_edit'] as $sDisplay) {
            $this->assertSame(
                bx_process_input('<p>One</p><p>Two<br>Three</p>', BX_DATA_HTML),
                $this->clean('<p>One</p><p><br></p><p>&nbsp;</p><p>Two<br> <br/><br />Three</p>', 'XssHtml', $sDisplay)
            );
            $this->assertSame('', $this->clean('<p><br></p><p><br></p>', 'XssHtml', $sDisplay));
        }
    }

    public function testDoesNotJoinParagraphsOrChangeOtherForms(): void
    {
        $sHtml = '<p>One</p><p>Two</p><p>Three<br>Four</p>';
        $this->assertSame(bx_process_input($sHtml, BX_DATA_HTML), $this->clean($sHtml, 'XssHtml', 'sys_comment_post'));
        $sOtherText = "One\n\nTwo";
        $this->assertSame(bx_process_input($sOtherText, BX_DATA_TEXT_MULTILINE), BxDolFormCheckerHelper::passXssMultiline($sOtherText));
    }

    public function testPreservesCodeAndSanitizesAfterNormalization(): void
    {
        $sCode = "<pre>a\n\nb<br><br>c</pre><code>d<br><br>e</code>";
        $sLink = '<p><a href="javascript:void(0)">text</a></p>';
        $this->assertSame(
            bx_process_input($sCode . $sLink, BX_DATA_HTML),
            $this->clean($sCode . '<p></p>' . $sLink, 'XssHtml', 'sys_comment_post')
        );
    }
}
