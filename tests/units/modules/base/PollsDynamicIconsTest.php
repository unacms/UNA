<?php

/**
 * A poll's answers, results and form come by AJAX: the page processes what it puts in (bxProcessHtml), which draws the
 * icons, and the switch between answers and results has icons in the Lucide set.
 */
class PollsDynamicIconsTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testWhatComesLaterIsProcessed(): void
    {
        foreach (['modules/base/general/js/polls.js', 'modules/boonex/polls/js/entry.js'] as $sPath) {
            $s = self::read($sPath);
            $iReplaced = preg_match_all('/\.replaceWith\(oData\.\w+\);/', $s);
            $this->assertGreaterThan(0, $iReplaced);
            $this->assertSame($iReplaced, preg_match_all('/\.replaceWith\(oData\.\w+\);\n\s*[^\n]+\.bxProcessHtml\(\);/', $s), $sPath);
        }
        $this->assertStringContainsString("append(oItem);\n            oItem.bxProcessHtml();", self::read('modules/base/general/js/polls.js'));
    }

    public function testViewSwitchIconsAreInTheLucideSet(): void
    {
        $oIconset = BxDolIconset::getObjectInstance('sys_lucide');
        $this->assertSame('vote', $oIconset->getLucideName('vote-yea'));
        $this->assertSame('chart-bar', $oIconset->getLucideName('poll-h'));
    }
}
