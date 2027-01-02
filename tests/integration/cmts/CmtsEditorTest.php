<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CmtsEditorTest extends BxDolIntegrationTestCase
{
    private array $aGet;
    private array $aClasses;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        $this->aClasses = $GLOBALS['bxDolClasses'] ?? [];
        $_GET['api'] = 1;
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');
    }

    protected function tearDown(): void
    {
        $_GET = $this->aGet;
        $GLOBALS['bxDolClasses'] = $this->aClasses;
        parent::tearDown();
    }

    private function comments(int $iField, int $iSystem = 3): BxTemplCmts
    {
        $o = new class('bx_timeline', 1) extends BxTemplCmts {
            public string $sText = '';
            private int $iEditor = 3;

            public function configure(int $iField, int $iSystem): void
            {
                $this->_aSystem['html'] = $iSystem;
                $this->iEditor = $iField;
                $this->_unsetFormObject(BX_CMT_ACTION_POST);
                $this->_unsetFormObject(BX_CMT_ACTION_EDIT);
            }

            protected function _getFormObject($sAction = BX_CMT_ACTION_POST)
            {
                $oForm = parent::_getFormObject($sAction);
                $oForm->aInputs['cmt_text']['html'] = $this->iEditor;
                return $oForm;
            }

            public function isPostAllowed($isPerformAction = false) { return true; }
            public function isReplyAllowed($mixedCmt, $isPerformAction = false) { return true; }
            public function isEditAllowed($aCmt, $isPerformAction = false) { return true; }
            public function getCommentRow($iCmtId) { return $this->getCommentSimple($iCmtId); }
            public function getCommentSimple($iCmtId)
            {
                return ['cmt_id' => $iCmtId, 'cmt_author_id' => 1, 'cmt_text' => $this->sText];
            }
        };
        $o->configure($iField, $iSystem);
        return $o;
    }

    public function testEditorAndInputFilterAgreeForPostsRepliesAndEdits(): void
    {
        foreach([[0, 3, 0], [0, 2, 0], [3, 0, 0], [3, 2, 2], [3, 3, 3]] as [$iField, $iSystem, $iExpected]) {
            $o = $this->comments($iField, $iSystem);
            foreach([$o->getFormPost(), $o->getFormPost(2), $o->getFormEdit(2)] as $aResult) {
                $aText = $aResult['form']->aInputs['cmt_text'];
                $this->assertSame($iExpected, $aText['html']);
                // Comment forms can wrap the standard filters. Verify the submitted text for each display.
                $oForm = clone $aResult['form'];
                $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_SPECIFIC;
                $sInput = "First line\n<strong>Second line</strong>";
                $oForm->initChecker([], ['cmt_text' => $sInput]);
                $sPlain = BxDolFormCheckerHelper::passXssMultiline($sInput);
                $sRich = BxDolFormCheckerHelper::passXssHtml($sInput);
                $this->assertNotSame($sPlain, $sRich);
                $this->assertSame($iExpected ? $sRich : $sPlain, $oForm->getCleanValue('cmt_text'));
            }
        }
    }

    public function testRichQuoteKeepsMarkupAndDoesNotPrefillAnotherReply(): void
    {
        $o = $this->comments(3);
        $o->sText = '<strong>Original</strong>';
        $sQuote = $o->getFormPost(2, ['quote' => true])['form']->aInputs['cmt_text']['value'];
        $this->assertStringContainsString('<blockquote>' . $o->sText . '</blockquote>', $sQuote);
        $this->assertEmpty($o->getFormPost(3)['form']->aInputs['cmt_text']['value'] ?? '');
    }

    public function testPlainEditAndQuoteUseTextWithoutChangingStoredMarkup(): void
    {
        $o = $this->comments(0);
        $o->sText = '<p>First <strong>line</strong></p><p>Second &amp; last</p>';
        $sPlain = "First line\n\nSecond &amp; last";
        $this->assertSame($sPlain, $o->getFormEdit(2)['form']->aInputs['cmt_text']['value']);
        $this->assertSame("> First line\n> \n> Second &amp; last\n\n", $o->getFormPost(2, ['quote' => true])['form']->aInputs['cmt_text']['value']);
        $this->assertEmpty($o->getFormPost(3)['form']->aInputs['cmt_text']['value'] ?? '');
        $this->assertStringContainsString('<strong>', $o->sText);

        $o->sText = BxDolFormCheckerHelper::passXssMultiline("Two  spaces\r\n<literal>");
        $this->assertSame("Two  spaces\n&lt;literal&gt;", $o->getFormEdit(2)['form']->aInputs['cmt_text']['value']);
    }
}
