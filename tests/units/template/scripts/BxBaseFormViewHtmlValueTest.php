<?php

/**
 * Code written in a post is stored escaped ("&lt;b&gt;"). The edit form gives the editor exactly what is stored: with
 * the entities left as they are, the browser turned them into characters and the editor read the code as tags.
 */
class BxBaseFormViewHtmlValueTest extends BxDolTestCase
{
    private const STORED = '<p>a &amp; b</p><pre><code>for (i = 0; i&lt;n; i++) {' . "\n" . '    &lt;?php &lt;!-- x --&gt; &lt;b&gt;&amp;amp;&lt;/b&gt;' . "\n" . '}</code></pre>';

    protected function setUp(): void
    {
        parent::setUp();
        class_exists('BxDolEditor'); // defines BX_EDITOR_*
    }

    private function value(array $aInput): string
    {
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'phpunit-html-form', 'method' => 'post'], 'inputs' => []]);
        $aInput += ['type' => 'textarea', 'name' => 'text'];
        $sHtml = $oForm->genInputTextarea($aInput);

        $this->assertSame(1, preg_match('/<textarea[^>]*>(.*?)<\/textarea>/s', $sHtml, $a));

        // what a browser takes for the field's value
        return html_entity_decode($a[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function testAnHtmlFieldHoldsWhatIsStored(): void
    {
        $this->assertSame(self::STORED, $this->value(['html' => BX_EDITOR_STANDARD, 'value' => self::STORED]));
    }

    public function testAMemberSavingItUnchangedLosesNothing(): void
    {
        $aLogged = $GLOBALS['logged'] ?? null;
        $GLOBALS['logged'] = ['admin' => false, 'member' => true];
        unset($GLOBALS['oHtmlPurifier']);

        try {
            $sValue = $this->value(['html' => BX_EDITOR_STANDARD, 'value' => self::STORED]);
            $this->assertSame(self::STORED, bx_process_input($sValue, BX_DATA_HTML));
        }
        finally {
            $GLOBALS['logged'] = $aLogged;
            unset($GLOBALS['oHtmlPurifier']);
        }
    }

    public function testAPlainFieldIsAsBefore(): void
    {
        $this->assertSame('a & b', $this->value(['value' => 'a &amp; b']));
    }
}
