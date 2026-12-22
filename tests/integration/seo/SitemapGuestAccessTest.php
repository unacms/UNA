<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SitemapGuestAccessTest extends BxDolIntegrationTestCase
{
    public function testPublicMenuLinkRespectsPageVisibility(): void
    {
        $this->bxBecomeGuest();
        $oDb = BxDolDb::getInstance();
        $aPage = $oDb->getRow("SELECT p.`id`, p.`url`, p.`visible_for_levels`
            FROM `sys_objects_page` p JOIN `sys_menu_items` m ON m.`link` = p.`url`
            WHERE m.`set_name` = 'sys_footer' AND m.`active` = 1 AND (m.`visible_for_levels` & 1)
            AND (p.`visible_for_levels` & 1) AND p.`meta_robots` NOT LIKE '%noindex%' LIMIT 1");
        $this->assertNotEmpty($aPage);
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($aPage['url']));
        $oMap = BxDolSitemap::getInstance();
        $this->assertContains($sUrl, array_column($oMap->getUrls(), 'loc'));
        try {
            $oDb->query("UPDATE `sys_objects_page` SET `visible_for_levels` = 2147483646 WHERE `id` = :id", ['id' => $aPage['id']]);
            $this->assertNotContains($sUrl, array_column($oMap->getUrls(), 'loc'));
        } finally {
            $oDb->query("UPDATE `sys_objects_page` SET `visible_for_levels` = :levels WHERE `id` = :id",
                ['levels' => $aPage['visible_for_levels'], 'id' => $aPage['id']]);
        }
    }

    public function testProfileUsesSiteConfirmationPolicy(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->bxBecomeGuest();
        $oDb = BxDolDb::getInstance();
        $sHide = getParam('sys_account_hide_unconfirmed_accounts');
        $sType = getParam('sys_account_confirmation_type');
        $iPerson = $iAccount = 0;
        try {
            $oDb->query("INSERT INTO `sys_accounts` SET `name` = 'Sitemap', `profile_id` = 0, `email` = :email,
                `phone` = '', `password` = '', `salt` = '', `email_confirmed` = 1, `phone_confirmed` = 0",
                ['email' => 'sitemap-' . bin2hex(random_bytes(8)) . '@example.invalid']);
            $iAccount = (int)$oDb->lastId();
            $oDb->query("INSERT INTO `bx_persons_data` SET `author` = :author, `fullname` = 'Sitemap', `last_name` = '',
                `added` = 1, `changed` = 1, `picture` = 0, `cover` = 0, `cover_data` = '', `description` = '',
                `labels` = '', `location` = '', `settings` = '', `allow_view_to` = :public",
                ['author' => $iAccount, 'public' => BX_DOL_PG_ALL]);
            $iPerson = (int)$oDb->lastId();
            $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = 'bx_persons',
                `content_id` = :person, `status` = 'active'", ['account' => $iAccount, 'person' => $iPerson]);
            $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=view-persons-profile&id=' . $iPerson));
            $oMap = BxDolSitemap::getInstance();
            setParam('sys_account_hide_unconfirmed_accounts', 'on');
            foreach ([
                BX_ACCOUNT_CONFIRMATION_NONE => true,
                BX_ACCOUNT_CONFIRMATION_EMAIL => true,
                BX_ACCOUNT_CONFIRMATION_PHONE => false,
                BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE => true,
                BX_ACCOUNT_CONFIRMATION_EMAIL_PHONE => false,
            ] as $sMode => $bExpected) {
                setParam('sys_account_confirmation_type', $sMode);
                $this->assertSame($bExpected, in_array($sUrl, array_column($oMap->getModuleEntries('bx_persons'), 'loc'), true), $sMode);
            }
            $oDb->query("UPDATE `sys_accounts` SET `email_confirmed` = 0 WHERE `id` = :id", ['id' => $iAccount]);
            setParam('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE);
            $this->assertNotContains($sUrl, array_column($oMap->getModuleEntries('bx_persons'), 'loc'));
            setParam('sys_account_hide_unconfirmed_accounts', '');
            $this->assertContains($sUrl, array_column($oMap->getModuleEntries('bx_persons'), 'loc'));
        } finally {
            setParam('sys_account_confirmation_type', $sType);
            setParam('sys_account_hide_unconfirmed_accounts', $sHide);
            if ($iPerson) {
                BxDolPage::deleteSeoLink('bx_persons', 'bx_persons', $iPerson);
                $oDb->query("DELETE FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `content_id` = :id AND `account_id` = :account", ['id' => $iPerson, 'account' => $iAccount]);
                $oDb->query("DELETE FROM `bx_persons_data` WHERE `id` = :id", ['id' => $iPerson]);
            }
            if ($iAccount)
                $oDb->query("DELETE FROM `sys_accounts` WHERE `id` = :id", ['id' => $iAccount]);
        }
    }
}
