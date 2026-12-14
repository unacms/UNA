<?php

/**
 * Score in an actions menu: Up and Down with their titles are as wide as their text (a class of their own), so the
 * titles do not overlap in the capsule; without a title they stay round icon buttons.
 */
class ScoreLabeledButtonTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testAButtonWithItsTitleHasAClassOfItsOwn(): void
    {
        $s = self::read('template/scripts/BxBaseScore.php');
        $this->assertStringContainsString("if(!empty(\$aParams['show_do_vote_label']))", $s);
        $this->assertStringContainsString("\$this->_sStylePrefix . '-do-vote-labeled'", $s);
    }

    public function testTheClassMakesTheButtonAsWideAsItsText(): void
    {
        $this->assertMatchesRegularExpression('/\.bx-score-do-vote\.bx-score-do-vote-labeled \{\s*width: auto;\s*padding: 0 0\.625rem;\s*white-space: nowrap;\s*\}/', self::read('template/css/score.css'));
    }
}
