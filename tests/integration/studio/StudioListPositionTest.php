<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioListPositionTest extends BxDolIntegrationTestCase
{
    public static function lists(): array
    {
        return [
            'estimates' => ['tasks', 'install', 'bx_tasks_estimates', [0, 1, 1, 1, 1, 1, 1]],
            'categories' => ['reviews', 'install', 'bx_reviews_cats', array_replace(range(0, 39), [27 => 26])],
            'actions' => ['antispam', 'enable', 'bx_antispam_ip_table_actions', [0, 0]],
        ];
    }

    #[DataProvider('lists')]
    public function testOnlyUnmodifiedListsAdoptFreshPositions(string $sModule, string $sScope, string $sKey, array $aOld): void
    {
        $oDb = BxDolDb::getInstance();
        $sPath = BX_DIRECTORY_PATH_MODULES . 'boonex/' . $sModule . '/';
        $sInstall = file_get_contents($sPath . 'install/sql/' . $sScope . '.sql');
        $sMigration = file_get_contents($sPath . 'migrations/2027010268_' . $sScope . '_space_list_positions.sql');

        // Use the module's actual insert and migration under a private test key.
        $sList = 'test_positions_' . bin2hex(random_bytes(8));
        $aBindings = ['list' => $sList];
        $this->assertSame(1, preg_match("/INSERT INTO `sys_form_pre_values`[^;]*VALUES\\s*\\('$sKey', [^;]+;/", $sInstall, $aMatch));
        $sInsert = str_replace("'$sKey'", "'$sList'", $aMatch[0]);
        $sUpdate = str_replace("'$sKey'", "'$sList'", $sMigration);
        $read = fn() => $oDb->getAll("SELECT * FROM `sys_form_pre_values` WHERE `Key` = :list ORDER BY `id`", $aBindings);
        $apply = function () use ($oDb, $sUpdate) {
            $this->assertNotFalse($oDb->query($sUpdate));
        };

        try {
            $this->assertSame(count($aOld), (int)$oDb->query($sInsert));
            $aFresh = $read();
            $this->assertEquals(range(1000, count($aOld) * 1000, 1000), array_column($aFresh, 'Order'));
            $aCases = [];
            foreach($aFresh as $i => $aRow)
                $aCases[] = 'WHEN ' . (int)$aRow['id'] . ' THEN ' . (int)$aOld[$i];
            $oDb->query("UPDATE `sys_form_pre_values` SET `Order` = CASE `id` " . implode(' ', $aCases) . " END WHERE `Key` = :list", $aBindings);
            $aOriginal = $read();

            $iId = (int)$aOriginal[1]['id'];
            foreach(['Order' => 17, 'Value' => 'custom', 'LKey' => '_custom', 'LKey2' => '_alternate', 'Data' => 'custom'] as $sColumn => $mCustom) {
                $sChange = "UPDATE `sys_form_pre_values` SET `$sColumn` = :value WHERE `id` = :id";
                $oDb->query($sChange, ['value' => $mCustom, 'id' => $iId]);
                $aCustomized = $read();
                $this->assertNotSame($aOriginal, $aCustomized);
                $apply();
                $this->assertSame($aCustomized, $read());
                $oDb->query($sChange, ['value' => $aOriginal[1][$sColumn], 'id' => $iId]);
            }

            $oDb->query("INSERT INTO `sys_form_pre_values` SET `Key` = :list, `Value` = 'extra'", $aBindings);
            $aExtended = $read();
            $apply();
            $this->assertSame($aExtended, $read());
            $oDb->query("DELETE FROM `sys_form_pre_values` WHERE `Key` = :list AND `Value` = 'extra'", $aBindings);
            $this->assertSame($aOriginal, $read());
            $apply();
            $this->assertSame($aFresh, $read());
            $apply();
            $this->assertSame($aFresh, $read());
        }
        finally {
            $oDb->query("DELETE FROM `sys_form_pre_values` WHERE `Key` = :list", $aBindings);
        }
    }
}
