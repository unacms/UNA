<?php

/**
 * Studio's code editors (CodeMirror: Polyglot > Email texts, Designer, Builders) follow the dark scheme. codemirror.css is
 * a light theme and is added after Studio's general.css, so each dark rule is more specific than the rule it replaces.
 */
class CodeEditorDarkTest extends BxDolTestCase
{
    private static function css(): string
    {
        $s = file_get_contents(__DIR__ . '/../../../studio/template/css/general.css');
        if ($s === false)
            self::fail('studio/template/css/general.css is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testEditorSurfaceIsDark(): void
    {
        $s = self::css();

        $this->assertMatchesRegularExpression('/\n\.dark \.CodeMirror \{\s*background: #18181b;[^}]*color: #e4e4e7;/', $s);
        $this->assertMatchesRegularExpression('/\n\.dark \.CodeMirror-gutters \{[^}]*background-color: #18181b;/', $s);
        $this->assertMatchesRegularExpression('/\n\.dark \.CodeMirror \.CodeMirror-cursor \{\s*border-left-color: #f4f4f5;/', $s);
        $this->assertMatchesRegularExpression('/\n\.dark \.CodeMirror\.CodeMirror-focused \.CodeMirror-selected \{/', $s);
    }

    public function testEveryDefaultTokenColourHasADarkOne(): void
    {
        $s = self::css();

        foreach (['header', 'quote', 'keyword', 'atom', 'number', 'def', 'variable-2', 'variable-3', 'type', 'comment', 'string', 'string-2', 'meta', 'qualifier', 'builtin', 'bracket', 'tag', 'attribute', 'hr', 'link', 'error'] as $sToken)
            $this->assertMatchesRegularExpression('/\.dark \.cm-s-default \.cm-' . preg_quote($sToken, '/') . '[ ,{]/', $s, 'cm-' . $sToken);

        $this->assertStringContainsString('.dark div.CodeMirror span.CodeMirror-matchingbracket {', $s);
        $this->assertStringContainsString('.dark div.CodeMirror span.CodeMirror-nonmatchingbracket {', $s);
    }

    public function testEmailTextsEditorIsCodeMirror(): void
    {
        // the email text body is a code field, which BxDolForm turns into a CodeMirror editor
        $s = (string)file_get_contents(__DIR__ . '/../../../studio/template/scripts/BxBaseStudioPolyglotEtemplates.php');
        $this->assertStringContainsString("'code' => 1,", $s);
    }
}
