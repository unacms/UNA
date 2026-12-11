<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A post page's comments block: the number in its title, "Comments (1)", is an element the
 * comments JS changes when a comment is added or removed, so it doesn't stay at 0 until reload.
 * The plain title (the apps and other callers) stays text.
 */
#[Group('integration')]
class CmtsBlockTitleCountTest extends BxDolIntegrationTestCase
{
    /**
     * Comments of the latest post, or of the latest feed item on a site without posts: the block is the same.
     */
    protected function postCmts(): BxTemplCmts
    {
        $oModules = BxDolModuleQuery::getInstance();
        $oDb = BxDolDb::getInstance();
        foreach (['bx_posts' => 'bx_posts_posts', 'bx_timeline' => 'bx_timeline_events'] as $sSystem => $sTable) {
            if (!$oModules->isEnabledByName($sSystem))
                continue;

            $iId = (int)$oDb->getOne("SELECT `id` FROM `" . $sTable . "` ORDER BY `id` DESC LIMIT 1");
            if (!$iId)
                continue;

            $oCmts = new BxTemplCmts($sSystem, $iId);
            if ($oCmts->isEnabled())
                return $oCmts;
        }

        $this->markTestSkipped('There are no posts or feed items with comments.');
    }

    public function testBlockTitleHasTheCountAsAnElement(): void
    {
        $oCmts = $this->postCmts();

        $sTitle = $oCmts->getCommentsBlockTitleHtml();
        $iCount = (int)$oCmts->getCommentsCountAll(0, true);

        $this->assertStringContainsString('data-cmt-title-count="' . $oCmts->getJsObjectName() . '"', $sTitle);
        $this->assertMatchesRegularExpression('/data-cmt-title-count="[^"]+">' . $iCount . '<\/span>/', $sTitle);
        $this->assertSame($oCmts->getCommentsBlockTitle(), strip_tags($sTitle), 'The text is the same as the plain title.');
        $this->assertStringNotContainsString('<', $oCmts->getCommentsBlockTitle());
    }

    public function testCommentsBlockUsesTheTitleWithTheElement(): void
    {
        $oCmts = $this->postCmts();
        $this->bxLoginAsAdmin();

        // Live updates read the page's query string, which a CLI run has not.
        $bQuery = array_key_exists('QUERY_STRING', $_SERVER);
        if (!$bQuery)
            $_SERVER['QUERY_STRING'] = '';

        try {
            $mixedBlock = $oCmts->getCommentsBlock([], ['in_designbox' => false, 'show_empty' => false]);
        }
        finally {
            if (!$bQuery)
                unset($_SERVER['QUERY_STRING']);
        }
        if (!is_array($mixedBlock))
            $this->markTestSkipped('The admin cannot view these comments.');

        $this->assertStringContainsString('data-cmt-title-count="' . $oCmts->getJsObjectName() . '"', $mixedBlock['title']);
    }

    public function testJsUpdatesTheTitleCount(): void
    {
        $sJs = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'inc/js/classes/BxDolCmts.js');

        // _updateCountLabels runs after a comment is added (cmtUpdateCounter), removed (cmtRemove) or comes by socket.
        $this->assertMatchesRegularExpression('/_updateCountLabels = function[\s\S]*?data-cmt-title-count/', $sJs);
    }
}
