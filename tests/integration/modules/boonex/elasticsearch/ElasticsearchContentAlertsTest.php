<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ElasticsearchContentAlertsTest extends BxDolIntegrationTestCase
{
    public function testLateContentRegistrationIsAdditiveAndIdempotent(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_elasticsearch'))
            $this->markTestSkipped('Requires Elasticsearch.');

        $oDb = BxDolModule::getInstance('bx_elasticsearch')->_oDb;
        $sUnit = 'test_els_' . bin2hex(random_bytes(5));
        $aParams = ['unit' => $sUnit];
        $sRegistered = "SELECT a.`action` FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id`=h.`id`
            WHERE h.`name`='bx_elasticsearch' AND a.`unit`=:unit ORDER BY a.`action`";
        try {
            // Overlapping events need one subscription. Empty actions need none.
            $oDb->query("INSERT INTO `sys_objects_content_info`
                (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`)
                VALUES (:name, '', :unit, 'added', 'added', '', '', '')", $aParams + ['name' => $sUnit]);

            $this->assertSame([], $oDb->getColumn($sRegistered, $aParams));
            $oDb->registerContentAlerts();
            $this->assertSame(['added'], $oDb->getColumn($sRegistered, $aParams));
            $oDb->registerContentAlerts();
            $this->assertSame(['added'], $oDb->getColumn($sRegistered, $aParams));
        }
        finally {
            $oDb->query("DELETE FROM `sys_alerts` WHERE `unit`=:unit", $aParams);
            $oDb->query("DELETE FROM `sys_objects_content_info` WHERE `alert_unit`=:unit", $aParams);
            BxDolAlerts::cacheInvalidate();
        }
    }
}
