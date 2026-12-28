<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Events with a start date only (date_end = 0) render their form, timeline post and unit vars
 * without throwing or falling back to 1970-01-01, and the cover input is active on Add/Edit Event.
 */
#[Group('integration')]
class EventsStartOnlyDateAndCoverTest extends BxDolIntegrationTestCase
{
    private array $_aCreatedEventIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');
    }

    protected function tearDown(): void
    {
        try {
            if (!empty($this->_aCreatedEventIds) && BxDolModuleQuery::getInstance()->isEnabledByName('bx_events')) {
                $oModule = BxDolModule::getInstance('bx_events');
                foreach ($this->_aCreatedEventIds as $iId) {
                    $oModule->serviceDeleteEntity($iId);
                }
            }
        }
        finally {
            $this->_aCreatedEventIds = [];
            parent::tearDown();
        }
    }

    public function testWebRsvpUpdatesAttendanceAndSubscriptionControls(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = (int)bx_get_logged_profile_id();
        if (!$iAuthor)
            $this->markTestSkipped('User profile is not available.');

        $this->bxLoginAsAdmin();
        $iMember = (int)bx_get_logged_profile_id();
        if (!$iMember)
            $this->markTestSkipped('Admin profile is not available.');

        $this->assertNotSame($iAuthor, $iMember);
        $oModule = BxDolModule::getInstance('bx_events');
        $iEvent = $this->createStartOnlyEvent($oModule, $iAuthor);
        $iProfile = BxDolProfile::getInstanceByContentAndType($iEvent, 'bx_events')->id();
        $oConnection = BxDolConnection::getObjectInstance($oModule->_oConfig->CNF['OBJECT_CONNECTIONS']);
        // The cover button owns the connection object even when there is no followers counter yet.
        $oFollow = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->assertStringContainsString('"sContentType":' . json_encode(BX_CONNECTIONS_CONTENT_TYPE_INITIATORS), $oFollow->getElement($iProfile, $iMember));
        $this->assertStringContainsString('"sContentType":' . json_encode(BX_CONNECTIONS_CONTENT_TYPE_CONTENT), $oFollow->getElement($iProfile, $iMember, ['content_type' => BX_CONNECTIONS_CONTENT_TYPE_CONTENT]));

        $_POST['out'] = 'eval';
        $_POST['params'] = 'uniq_id=&dynamic_mode=1';
        foreach (['actionAdd', 'actionRemove'] as $sMethod) {
            $aResult = $oConnection->$sMethod($iProfile, $iMember);
            $this->assertFalse($aResult['err'], $aResult['msg']);
            $sRelated = implode('', $aResult['related_controls']);
            $this->assertStringContainsString('bx-conn-counter-bx-events-fans-' . $iProfile, $sRelated);
            $this->assertStringContainsString('bx-conn-counter-sys-profiles-subscriptions-' . $iProfile, $sRelated);
            $this->assertStringContainsString('bx-conn-sys-profiles-subscriptions-' . $iProfile, $sRelated);
        }

        $_POST['card'] = 1;
        $_POST['params'] = 'uniq_id=cardAb12&dynamic_mode=1&show_do_as_primary=1';
        foreach (['actionAdd', 'actionRemove'] as $sMethod) {
            $aResult = $oConnection->$sMethod($iProfile, $iMember);
            $this->assertFalse($aResult['err'], $aResult['msg']);
            $this->assertArrayHasKey('data', $aResult);
            $this->assertArrayNotHasKey('related_controls', $aResult);
            $this->assertStringContainsString('bx-events-snippet-meta', $aResult['card_meta']);
            $this->assertStringContainsString('bx-conn-sys-profiles-subscriptions-' . $iProfile, $aResult['card_meta']);
            $this->assertStringNotContainsString('bx-events-view-meta', $aResult['card_meta']);
        }
    }

    private function createStartOnlyEvent($oModule, int $iAuthor): int
    {
        $iStart = time() + 5 * 86400;
        $aAdded = $oModule->serviceEntityAddForcedly($iAuthor, [
            'event_name' => 'Start-only test ' . bin2hex(random_bytes(4)),
            'event_desc' => 'Integration test event with no end date.',
            'event_cat' => 1,
            'date_start' => date('Y-m-d H:i:s', $iStart),
            'date_end' => '',
            'timezone' => 'UTC',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);

        $this->assertIsArray($aAdded);
        $this->assertSame(0, (int)($aAdded['code'] ?? 1));
        $iEventId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iEventId);
        $this->_aCreatedEventIds[] = $iEventId;

        return $iEventId;
    }

    public function testStartOnlyEventRendersWithoutFatalOrEpochEndDate(): void
    {
        $this->bxLoginAsAdmin();
        $iAdminProfileId = (int)bx_get_logged_profile_id();
        if (!$iAdminProfileId)
            $this->markTestSkipped('Admin profile is not available.');

        $oModule = BxDolModule::getInstance('bx_events');
        $iEventId = $this->createStartOnlyEvent($oModule, $iAdminProfileId);
        // View form renders without throwing on empty date_end.
        $oForm = BxDolForm::getObjectInstance('bx_event', 'bx_event_view');
        $this->assertNotFalse($oForm);
        $aContentInfo = $oModule->_oDb->getContentInfoById($iEventId);
        $this->assertSame(0, (int)$aContentInfo['date_end']);

        $oForm->initChecker($aContentInfo);
        $sHtml = $oForm->getCode();
        $this->assertIsString($sHtml);
        $this->assertNotEmpty($sHtml);

        $aDateStartInput = $oForm->aInputs['date_start'];
        $aDateEndInput = $oForm->aInputs['date_end'];
        $this->assertNotEmpty($oForm->genViewRowValue($aDateStartInput));
        $this->assertNull($oForm->genViewRowValue($aDateEndInput));

        // Timeline post omits date_end instead of returning 0.
        $aEvent = [
            'id' => 0,
            'object_id' => $iEventId,
            'owner_id' => $iAdminProfileId,
            'date' => time(),
            'content' => '',
            'title' => '',
            'description' => '',
            'action' => 'added',
        ];
        $aTimelinePost = $oModule->serviceGetTimelinePost($aEvent);
        $this->assertIsArray($aTimelinePost);
        $this->assertArrayHasKey('date_start', $aTimelinePost['content']);
        $this->assertArrayNotHasKey('date_end', $aTimelinePost['content']);

        $iStart = (int)$aContentInfo['date_start'];
        $this->assertTimelineDates($aTimelinePost, [$iStart]);

        // Unit vars leave date_end_f empty instead of formatting Unix epoch 0.
        $aUnitVars = $oModule->_oTemplate->unitVars($aContentInfo);
        $this->assertNotEmpty($aUnitVars['date_start_f']);
        $this->assertSame('', $aUnitVars['date_end']);
        $this->assertSame('', $aUnitVars['date_end_f']);

        $oDb = BxDolDb::getInstance();
        $iEnd = $iStart + 3600;
        $oDb->query("UPDATE `bx_events_data` SET `date_end` = :end WHERE `id` = :id", ['end' => $iEnd, 'id' => $iEventId]);
        $this->assertTimelineDates($oModule->serviceGetTimelinePost($aEvent), [$iStart, $iEnd]);

        // An event with neither date_start nor date_end must not crash the site timeline or unitVars.
        $oDb->query("UPDATE `bx_events_data` SET `date_start` = 0, `date_end` = 0 WHERE `id` = :id", ['id' => $iEventId]);
        $aUndatedPost = $oModule->serviceGetTimelinePost($aEvent);
        $this->assertTimelineDates($aUndatedPost, []);
        $this->assertIsArray($aUndatedPost);
        $this->assertArrayNotHasKey('date_start', $aUndatedPost['content']);
        $this->assertArrayNotHasKey('date_end', $aUndatedPost['content']);
    }

    private function assertTimelineDates(array $aPost, array $aExpected): void
    {
        $sHtml = $aPost['content']['raw'] ?? '';
        $this->assertDoesNotMatchRegularExpression('/\b(?:dtstart|dtend)\b/i', $sHtml);
        preg_match_all('/<time\b[^>]*\bdatetime="([^"]+)"/i', $sHtml, $aMatches);
        $this->assertSame($aExpected, array_map('strtotime', $aMatches[1]));
    }

    public function testEventAppIncludesDescriptionAndTimelineBlocks(): void
    {
        $oDb = BxDolDb::getInstance();
        $aTitles = ['_bx_events_page_block_title_profile_description'];
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline')) {
            $aTitles[] = '_sys_page_block_title_create_post_context';
            $aTitles[] = '_bx_timeline_page_block_title_view_profile';
        }
        foreach ($aTitles as $sTitle)
            $this->assertSame(1, (int)$oDb->getOne(
                "SELECT COUNT(*) FROM `sys_pages_blocks` WHERE `object` = 'bx_events_view_profile' AND `title` = :title AND `active_api` = 1",
                ['title' => $sTitle]
            ), $sTitle);
    }

    public function testCoverInputEnabledOnEventAddAndEditForms(): void
    {
        $oDb = BxDolDb::getInstance();
        $aRows = $oDb->getAll(
            "SELECT `display_name`, `active` FROM `sys_form_display_inputs` WHERE `display_name` IN ('bx_event_add', 'bx_event_edit') AND `input_name` = 'cover' ORDER BY `display_name`"
        );
        $this->assertCount(2, $aRows);
        foreach ($aRows as $aRow) {
            $this->assertSame(1, (int)$aRow['active'], "Expected cover to be active on {$aRow['display_name']}");
        }
    }
}
