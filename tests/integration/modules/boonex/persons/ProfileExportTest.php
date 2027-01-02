<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileExportTest extends BxDolIntegrationTestCase
{
    private function grid(string $sModule)
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped('Profile module is not installed.');

        $this->bxLoginAsAdmin();
        $sObject = $sModule . '_administration';
        $aOptions = BxDolGridQuery::getGridObject($sObject);
        $this->assertNotEmpty($aOptions['actions_bulk']['export_selected_profiles']['active']);
        $this->assertNotEmpty($aOptions['actions_independent']['export_all_profiles']['active']);

        // Construct an uncached grid so a change of reader cannot leak into other tests.
        $oGrid = BxDolGrid::getObjectInstance($sObject);
        $this->assertNotFalse($oGrid);
        return new $oGrid($aOptions);
    }

    private function download($oGrid, array $aPost): string
    {
        $_POST = $aPost;
        ob_start();
        try {
            $oGrid->performActionDownloadProfiles();
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testBothExportPickersReleaseTheirCheckboxesOnClose(): void
    {
        $oGrid = $this->grid('bx_persons');
        $aPost = $_POST;
        try {
            $_POST['ids'] = ['1'];
            foreach (['performActionExportAllProfiles', 'performActionExportSelectedProfiles'] as $sAction) {
                ob_start();
                try {
                    $oGrid->$sAction();
                    $aResult = json_decode(ob_get_contents(), true, 512, JSON_THROW_ON_ERROR);
                } finally {
                    ob_end_clean();
                }
                $this->assertTrue($aResult['popup']['options']['removeOnClose']);
                $this->assertStringContainsString('name="download"', $aResult['popup']['html']);
                $this->assertStringContainsString('input[type=checkbox]:checked', $aResult['popup']['html']);
            }
        } finally {
            $_POST = $aPost;
        }
    }

    public function testSelectedPersonUsesContentIdAndProfileOwner(): void
    {
        $oGrid = $this->grid('bx_persons');
        $aRow = BxDolDb::getInstance()->getRow("SELECT p.content_id, p.id, p.account_id
            FROM sys_profiles p JOIN bx_persons_data c ON c.id=p.content_id
            WHERE p.type='bx_persons' ORDER BY p.id LIMIT 1");
        if (!$aRow)
            $this->markTestSkipped('No person profile installed.');

        $sCsv = $this->download($oGrid, [
            'selection' => (string)$aRow['content_id'], 'profile' => ['profile.id'], 'account' => ['account.id'],
        ]);
        $this->assertSame("profile.id,account.id\r\n{$aRow['id']},{$aRow['account_id']}\r\n", $sCsv);
    }

    public function testOrganizationFieldsStaySeparateAndPrivateColumnsAreRejected(): void
    {
        $oGrid = $this->grid('bx_organizations');
        $oDb = BxDolModule::getInstance('bx_organizations')->_oDb;
        $aFields = $oDb->getProfileExportFields();
        $this->assertArrayHasKey('profile.org_name', $aFields);
        $this->assertArrayNotHasKey('profile.fullname', $aFields);
        $this->assertArrayNotHasKey('profile.picture', $aFields);
        $this->assertSame(['account.id', 'account.name', 'account.email', 'account.phone'],
            array_values(array_filter(array_keys($aFields), fn($sKey) => str_starts_with($sKey, 'account.'))));
        foreach (['account.password', 'account.salt', 'account.ip', 'profile.author', ['profile.id'], 'profile.id'] as $mBad)
            $this->assertNull($oDb->getProfileExport(['profile.id', $mBad], null));

        $this->assertNull($oDb->getProfileExport([], null));
        $this->assertNull($oDb->getProfileExport(['account.email'], []));
        $this->assertStringStartsWith("profile.org_name\r\n", $this->download($oGrid, ['selection' => 'all', 'profile' => ['profile.org_name']]));
    }

    public function testInvalidSelectionAndUnauthorizedReadersCannotDownload(): void
    {
        $oGrid = $this->grid('bx_persons');
        foreach ([null, '', '1,', '0', '1,-1', ['1'], '4294967296'] as $mSelection)
            $this->assertSame('[]', $this->download($oGrid, ['selection' => $mSelection, 'account' => ['account.email']]));

        $aPost = ['selection' => 'all', 'account' => ['account.email']];
        $this->bxBecomeGuest();
        $this->assertSame('[]', $this->download($oGrid, $aPost));
        $this->bxLoginAsUser();
        $this->assertSame('[]', $this->download($oGrid, $aPost));
    }

    public function testDisabledGridActionAndSpreadsheetValues(): void
    {
        $oGrid = $this->grid('bx_persons');
        $aOptions = BxDolGridQuery::getGridObject($oGrid->getObject());
        $aOptions['actions_independent']['export_all_profiles']['active'] = 0;
        $this->assertSame('[]', $this->download(new $oGrid($aOptions), ['selection' => 'all', 'profile' => ['profile.id']]));
        $oCell = new ReflectionMethod($oGrid, 'csvCell');
        foreach (['=1', ' +42', '-1', "@name", "\t=1", "\u{FEFF}=1", "\u{FF1D}1"] as $sValue)
            $this->assertSame("'" . $sValue, $oCell->invoke($oGrid, $sValue));

        $this->assertSame("Résumé, \"a\"\nb", $oCell->invoke($oGrid, "Résumé, \"a\"\nb"));
    }
}
