<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Migration 2026121420 (Timeline): a context's creation post that was stored as "only me" (2) while it was taken for a
 * welcome post gets the context's own view privacy back; the welcome post of a module that acts as a profile (a
 * person, a workspace) keeps "only me".
 */
#[Group('integration')]
class ContextPostPrivacyMigrationTest extends BxDolIntegrationTestCase
{
    private const MIGRATION = 'modules/boonex/timeline/migrations/2026121420_install_context_post_privacy.php';

    private array $_aEventIds = [];

    protected function tearDown(): void
    {
        if ($this->_aEventIds) {
            $oDb = BxDolDb::getInstance();
            $oDb->query("DELETE FROM `bx_timeline_events` WHERE `id` IN (" . $oDb->implode_escape($this->_aEventIds) . ")");
        }

        parent::tearDown();
    }

    public function testContextPostGetsItsPrivacyBackAndWelcomePostKeepsOnlyMe(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed');

        $oDb = BxDolDb::getInstance();

        // A context with a data row and a profile, from whatever context module the site has.
        $aContext = false;
        foreach (['bx_groups', 'bx_events', 'bx_spaces'] as $sModule) {
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
                continue;

            $sTable = $oDb->getOne("SELECT `table` FROM `sys_objects_privacy` WHERE `object` = :object", ['object' => $sModule . '_allow_view_to']);
            $aRow = $sTable ? $oDb->getRow("SELECT `d`.`id`, `d`.`allow_view_to` FROM `" . $sTable . "` AS `d` INNER JOIN `sys_profiles` AS `p` ON `p`.`content_id` = `d`.`id` AND `p`.`type` = :type WHERE `d`.`allow_view_to` <> '2' LIMIT 1", ['type' => $sModule]) : false;
            if (!empty($aRow)) {
                $aContext = ['type' => $sModule, 'id' => (int)$aRow['id'], 'privacy' => (string)$aRow['allow_view_to']];
                break;
            }
        }
        if (!$aContext)
            $this->markTestSkipped('No group, event or space to post about');

        $iContextPost = $this->_addPost($aContext['type'], $aContext['id']);

        // Welcome posts of the modules that act as profiles (`subtypes` bit 2), whatever their data says.
        $aWelcomePosts = [];
        foreach ($oDb->getAll("SELECT `p`.`type`, MIN(`p`.`content_id`) AS `content_id` FROM `sys_profiles` AS `p` INNER JOIN `sys_modules` AS `m` ON `m`.`name` = `p`.`type` AND (`m`.`subtypes` & 2) <> 0 GROUP BY `p`.`type`") as $aRow)
            $aWelcomePosts[$aRow['type']] = $this->_addPost($aRow['type'], (int)$aRow['content_id']);

        for ($i = 0; $i < 2; $i++)
            (static function (string $sPath) {
                return require $sPath; // NOSONAR
            })(BX_DIRECTORY_PATH_ROOT . self::MIGRATION);

        $this->assertSame($aContext['privacy'], (string)$oDb->getOne("SELECT `object_privacy_view` FROM `bx_timeline_events` WHERE `id` = :id", ['id' => $iContextPost]));
        foreach ($aWelcomePosts as $sType => $iWelcomePost)
            $this->assertSame('2', (string)$oDb->getOne("SELECT `object_privacy_view` FROM `bx_timeline_events` WHERE `id` = :id", ['id' => $iWelcomePost]), $sType . ' welcome post changed');
    }

    private function _addPost(string $sType, int $iObjectId): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_timeline_events` (`owner_id`, `type`, `action`, `object_id`, `object_owner_id`, `object_privacy_view`, `description`, `date`, `status`) VALUES (1, :type, 'added', :object, 1, '2', 'phpunit', UNIX_TIMESTAMP(), 'active')", ['type' => $sType, 'object' => $iObjectId]);

        return $this->_aEventIds[] = (int)$oDb->lastId();
    }
}
