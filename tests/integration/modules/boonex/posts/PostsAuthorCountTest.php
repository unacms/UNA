<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The author block of a post counts the author's posts in the form the number needs: "1 post", "2 posts".
 */
#[Group('integration')]
class PostsAuthorCountTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');
    }

    public function testCountHasAPluralForm(): void
    {
        if (BxDolLanguages::getInstance()->getCurrentLanguage() != 'en')
            $this->markTestSkipped('The site language is not English.');

        // Before the migration runs on this site, the string comes from the module's language file.
        global $LANG;
        $sKey = '_bx_posts_txt_all_entries_by_one';
        $bAdded = false;
        if (!isset($LANG[$sKey])) {
            $oXml = simplexml_load_file(BX_DIRECTORY_PATH_MODULES . 'boonex/posts/install/langs/en.xml');
            $aFound = $oXml ? $oXml->xpath('//string[@name="' . $sKey . '"]') : [];
            $this->assertNotEmpty($aFound, 'The language file has the "1 post" form.');
            $LANG[$sKey] = (string)$aFound[0];
            $bAdded = true;
        }

        try {
            $this->assertSame('1 post', _tn('_bx_posts_txt_all_entries_by', 1));
            $this->assertSame('2 posts', _tn('_bx_posts_txt_all_entries_by', 2));
            $this->assertSame('0 posts', _tn('_bx_posts_txt_all_entries_by', 0));
        }
        finally {
            if ($bAdded)
                unset($LANG[$sKey]);
        }
    }

    public function testRussianHasAllForms(): void
    {
        $sFile = BX_DIRECTORY_PATH_MODULES . 'boonex/russian/data/langs/bx_posts/ru.xml';
        if (!file_exists($sFile))
            $this->markTestSkipped('No Russian language files.');

        $oXml = simplexml_load_file($sFile);
        foreach (['', '_one', '_few'] as $sSuffix)
            $this->assertNotEmpty($oXml->xpath('//string[@name="_bx_posts_txt_all_entries_by' . $sSuffix . '"]'), "Russian has _bx_posts_txt_all_entries_by$sSuffix.");
    }

    public function testAuthorBlockUsesThePluralForm(): void
    {
        $aPost = BxDolDb::getInstance()->getRow("SELECT * FROM `bx_posts_posts` ORDER BY `id` DESC LIMIT 1");
        if (empty($aPost))
            $this->markTestSkipped('There are no posts.');

        $oProfile = BxDolProfile::getInstance((int)$aPost['author']);
        if (!$oProfile)
            $this->markTestSkipped('The author of the post is gone.');

        $oModule = BxDolModule::getInstance('bx_posts');
        $iCount = (int)$oModule->serviceGetMenuAddonManageToolsProfileStats($oProfile->id());

        $sDesc = $oModule->_oTemplate->getAuthorDesc($aPost, $oProfile);
        if ($sDesc === '' || strpos($sDesc, 'href=') === false)
            $this->markTestSkipped('The author block has no link to the author\'s posts.');

        $this->assertStringContainsString(_tn('_bx_posts_txt_all_entries_by', $iCount), $sDesc);
    }
}
