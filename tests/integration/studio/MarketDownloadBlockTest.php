<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketDownloadBlockTest extends BxDolIntegrationTestCase
{
    public function testMarketCleanupPreservesTheOtherModulesDownloadBlock(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/market/install/sql/disable.sql');
        $this->assertSame(1, preg_match('/^DELETE FROM `sys_pages_blocks` WHERE [^;]+;/m', $sSql, $aMatch));
        $oDb = BxDolDb::getInstance();
        $sTable = 'test_market_blocks_' . bin2hex(random_bytes(5));
        $oDb->query("CREATE TEMPORARY TABLE `{$sTable}` (`module` varchar(64), `object` varchar(64), `active` tinyint)");
        try {
            $oDb->query("INSERT INTO `{$sTable}` VALUES
                ('bx_market','bx_market_download_entry',1),
                ('bx_market','bx_market_home',1),
                ('bx_googletagman','bx_market_download_entry',0)");
            $sDelete = str_replace('`sys_pages_blocks`', "`{$sTable}`", $aMatch[0]);
            // The installer executes disable SQL during both install and enable.
            $oDb->query($sDelete);
            $oDb->query($sDelete);
            $this->assertSame(['bx_googletagman'], $oDb->getColumn("SELECT `module` FROM `{$sTable}`"));
            $this->assertSame(0, (int)$oDb->getOne("SELECT `active` FROM `{$sTable}`"));
        }
        finally {
            $oDb->query("DROP TEMPORARY TABLE `{$sTable}`");
        }
    }
}
