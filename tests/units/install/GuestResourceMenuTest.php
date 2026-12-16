<?php

class GuestResourceMenuTest extends BxDolTestCase
{
    public function testManagementExcludesOnlyGuestsAndBrowsingStaysPublic(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/resources/install/sql/enable.sql');
        foreach (['profile', 'group'] as $sType) {
            $this->assertMatchesRegularExpression("~'trigger_{$sType}_view_actions', 'bx_resources', 'resources-manage', [^\n]+, 2147483646, 1, 0, 0\\)~", $sSql);
            $this->assertMatchesRegularExpression("~'trigger_{$sType}_view_submenu', 'bx_resources', 'resources-(?:author|context)', [^\n]+, 2147483647, 1,~", $sSql);
        }
    }
}
