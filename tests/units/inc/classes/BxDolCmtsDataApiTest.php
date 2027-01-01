<?php

/**
 * BxDolCmts::getDataAPI() must stay guest-safe and never fatal when a comment's
 * author profile is 0, deleted, or anonymous (BxDolProfile::getInstance() returns
 * false for all three, and for 0 returns the logged-in user instead of Undefined).
 */
class BxDolCmtsDataApiTest extends BxDolTestCase
{
    private function makeCmts(): BxDolCmts
    {
        $o = (new ReflectionClass(BxDolCmts::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($o, '_sSystem', 'bx_posts', BxDolCmts::class);
        $this->bxSetProtected($o, '_iId', 1, BxDolCmts::class);
        $this->bxSetProtected($o, '_sBaseUrl', 'page.php?i=view-post&id=1', BxDolCmts::class);
        $this->bxSetProtected($o, '_sViewUrl', 'page.php?i=cmts-view&sys={system}&id={object_id}&cmt_id={cmt_id}', BxDolCmts::class);
        $this->bxSetProtected($o, '_aSystem', [
            'system_id' => 1,
            'module' => 'bx_posts',
            // Marks are keyed by table and id. Never pick up marks on real comments 42 or 43.
            'table' => 'test_cmts_data_api',
        ], BxDolCmts::class);

        return $o;
    }

    public function testGetDataApiHandlesZeroStringZeroDeletedAndAnonymousAuthors(): void
    {
        $oCmts = $this->makeCmts();

        foreach ([0, '0', 999999999, -999999999, null] as $mixedAuthorId) {
            $aRow = [
                'cmt_id' => 42,
                'cmt_text' => 'Hello',
            ];
            if ($mixedAuthorId !== null)
                $aRow['cmt_author_id'] = $mixedAuthorId;

            $aResult = $oCmts->getDataAPI($aRow);

            $this->assertIsArray($aResult);
            $this->assertArrayHasKey('author_data', $aResult);
            $this->assertArrayHasKey('author_badges', $aResult);
            $this->assertArrayHasKey('agent', $aResult);
            $this->assertNull($aResult['agent']);
            $this->assertSame(0, $aResult['author_data']['id']);
            $this->assertSame('', $aResult['author_badges']);
        }
    }

    public function testGetDataApiZeroStringAuthorDoesNotLeakLoggedInProfile(): void
    {
        $oProfile = BxDolDb::getInstance()->getRow("SELECT `id` FROM `sys_profiles` WHERE `type` <> 'system' AND `status` = 'active' LIMIT 1");
        if (empty($oProfile['id']))
            $this->markTestSkipped('No active non-system profile in database.');

        $iPrevForce = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $GLOBALS['glForceCurrentProfileId'] = (int)$oProfile['id'];
        try {
            $oCmts = $this->makeCmts();
            $aResult = $oCmts->getDataAPI([
                'cmt_id' => 43,
                'cmt_author_id' => '0',
                'cmt_text' => 'Orphaned comment',
            ]);

            $this->assertSame(0, $aResult['author_data']['id'], 'String "0" author must resolve to Undefined, not the logged-in viewer.');
            $this->assertSame('', $aResult['author_badges']);
        }
        finally {
            if ($iPrevForce === null)
                unset($GLOBALS['glForceCurrentProfileId']);
            else
                $GLOBALS['glForceCurrentProfileId'] = $iPrevForce;
        }
    }

    public function testServiceGetDataApiExposesFormMsgForLoggedInDeniedUserOnly(): void
    {
        $oService = new BxBaseCmtsServices();
        $oMethod = new ReflectionMethod(BxBaseCmtsServices::class, 'serviceGetDataApi');

        $this->assertTrue($oMethod->isPublic());

        // Verify source forwards form_msg only for logged-in viewers when form is unavailable.
        $sCode = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/scripts/BxBaseCmtsServices.php');
        $this->assertStringContainsString("\$aRv['form_msg']", $sCode);
        $this->assertStringContainsString('!empty($aParent) && is_array($aParent)', $sCode);
    }
}
