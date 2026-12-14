<?php

/**
 * Contact's footer item goes with the footer's links, just before the copyright notice (the tools follow it), and to the
 * apps too. Read from the module's enable SQL and its app SQL.
 */
class ContactFooterItemSqlTest extends \PHPUnit\Framework\TestCase
{
    private const DIR = __DIR__ . '/../../../modules/boonex/contact/';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::DIR . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    public function testANewSiteGetsItBeforeTheCopyright(): void
    {
        $s = self::read('install/sql/enable.sql');
        $this->assertStringContainsString("SET @iMIOrder = (SELECT `order` FROM `sys_menu_items` WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='copyright' LIMIT 1);", $s);
        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `order` = `order` + 1 WHERE `set_name`='sys_footer' AND `order` >= @iMIOrder AND `order` < 9999;", $s, 'The copyright notice and what follows it move one place.');
        $this->assertStringContainsString("'page.php?i=contact', '', '', '', '', 2147483647, 1, 1, @iMIOrder);", $s);

        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='bx_contact' AND `name`='contact';", self::read('install/sql/enable-app.sql'));
    }
}
