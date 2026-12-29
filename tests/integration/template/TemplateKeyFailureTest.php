<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TemplateKeyFailureTest extends BxDolIntegrationTestCase
{
    public function testInnerFailureIsReportedBeforeTryingTheNextKey(): void
    {
        $oTemplate = BxDolTemplate::getInstance();
        $oParse = new ReflectionMethod($oTemplate, '_parseContentKeys');
        // Only the first replacement has a deliberately low limit. Later ones would clear the error.
        $this->expectException(BxDolTemplatePatternException::class);
        $this->expectExceptionMessage('Backtrack limit exhausted');
        $oParse->invoke($oTemplate, '<bx_text:_all />', [
            '~(*NO_JIT)(*LIMIT_MATCH=1)<bx_text:([_a-z]+) />~' => 'get_text'
        ]);
    }

    public function testTemplateCacheDeclinesFailedCompilation(): void
    {
        $oTemplate = BxDolTemplate::getInstance();
        $sKey = '<bx_text:_all />';
        $sLimit = ini_set('pcre.backtrack_limit', '1');
        try {
            $mixed = $oTemplate->_compileContent($sKey, '$aVars', 0, []);
        }
        finally {
            ini_set('pcre.backtrack_limit', $sLimit);
        }

        $this->assertFalse($mixed);
        $this->assertSame(_t('_all'), $oTemplate->_compileContent($sKey, '$aVars', 0, []));
    }

    public function testConditionalAndRepeatFailuresDoNotLeavePartialOutput(): void
    {
        $oTemplate = BxDolTemplate::getInstance();
        foreach(['bx_if:show', 'bx_repeat:rows'] as $sKey) {
            $sContent = "before<{$sKey}>inside</{$sKey}>after";
            $sLimit = ini_set('pcre.backtrack_limit', '1');
            try {
                $sResult = $oTemplate->_parseContent($sContent, [$sKey => []]);
                $mixed = $oTemplate->_compileContent($sContent, '$aVars', 0, [$sKey => []]);
            }
            finally {
                ini_set('pcre.backtrack_limit', $sLimit);
            }
            $this->assertSame('', $sResult);
            $this->assertFalse($mixed);
        }
    }

    public function testNoMatchAndEmptyContentAreValid(): void
    {
        $oTemplate = BxDolTemplate::getInstance();
        $this->assertSame('', $oTemplate->_compileContent('', '$aVars', 0, []));
        $this->assertSame('plain', $oTemplate->_compileContent('plain', '$aVars', 0, []));
        $this->assertSame(_t('_all'), $oTemplate->_parseContent('<bx_text:_all />', []));
    }
}
