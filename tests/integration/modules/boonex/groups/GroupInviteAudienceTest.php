<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[Group('integration')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class GroupInviteAudienceTest extends BxDolIntegrationTestCase
{
    public static function contexts(): array
    {
        return [['bx_groups', 'group'], ['bx_events', 'event']];
    }

    #[DataProvider('contexts')]
    public function testInvitePreviewRechecksSelectedProfiles(string $sModule, string $sType): void
    {
        foreach([$sModule, 'bx_persons'] as $sName)
            if(!BxDolModuleQuery::getInstance()->isEnabledByName($sName))
                $this->markTestSkipped($sName . ' is not installed.');

        $this->bxLoginAsAdmin();
        $iInviter = (int)bx_get_logged_profile_id();
        $iAccount = $this->bxAccount('admin')->id();
        $oModule = BxDolModule::getInstance($sModule);
        $CNF = $oModule->_oConfig->CNF;
        $oDb = BxDolDb::getInstance();
        $oHelper = $oModule->getFormsHelper();
        BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']);
        $sFans = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTIONS'])->getTable();
        $aPost = $_POST;
        $aRows = [];
        $fnInsert = static function ($sTable, $aValues) use ($oDb, &$aRows) {
            $oDb->query("INSERT INTO `{$sTable}` SET " . $oDb->arrayToSQL($aValues));
            $iId = (int)$oDb->lastId();
            $aRows[] = [$sTable, $iId];
            return $iId;
        };

        try {
            $iEntry = $fnInsert($CNF['TABLE_ENTRIES'], [
                'author' => $iInviter, 'added' => time(), 'changed' => time(), 'picture' => 0, 'cover' => 0,
                $sType . '_name' => 'Invite ' . bin2hex(random_bytes(5)), $sType . '_desc' => 'Invite test',
                $sType . '_cat' => 0, 'allow_view_to' => BX_DOL_PG_ALL, 'status' => 'active', 'status_admin' => 'active',
            ]);
            $iContext = $fnInsert('sys_profiles', ['account_id' => $iAccount, 'type' => $sModule, 'content_id' => $iEntry, 'status' => 'active']);
            $aPeople = [];
            for($i = 0; $i < 7; $i++) {
                $iPerson = $fnInsert('bx_persons_data', [
                    'author' => $iAccount, 'added' => time(), 'changed' => time(), 'fullname' => 'Recipient ' . $i,
                    'allow_view_to' => BX_DOL_PG_ALL, 'allow_contact_to' => BX_DOL_PG_ALL,
                ]);
                $iPid = $aPeople[] = $fnInsert('sys_profiles', [
                    'account_id' => $iAccount, 'type' => 'bx_persons', 'content_id' => $iPerson, 'status' => $i === 5 ? 'suspended' : 'active',
                ]);
                $fnInsert('sys_profiles_conn_friends', ['initiator' => $iInviter, 'content' => $iPid, 'mutual' => (int)($i !== 6), 'added' => time()]);
                $fnInsert('sys_profiles_conn_subscriptions', ['initiator' => $iPid, 'content' => $iInviter, 'added' => time()]);
                $fnInsert('bx_persons_favorites_track', ['author_id' => $iInviter, 'object_id' => $iPerson, 'date' => time()]);
            }
            $fnInsert($sFans, ['initiator' => $aPeople[2], 'content' => $iContext, 'mutual' => 1, 'added' => time()]);
            $fnInsert($CNF['TABLE_INVITES'], ['group_profile_id' => $iContext, 'invited_profile_id' => $aPeople[3],
                'author_profile_id' => $iInviter, 'key' => bin2hex(random_bytes(12)), 'added' => time()]);
            $fnInsert('sys_profiles_conn_bans', ['initiator' => $aPeople[4], 'content' => $iInviter, 'added' => time()]);

            $aTypes = ['bx_persons' => 'bx_persons_favorites_track'];
            $fnGet = fn($sSource) => array_map('intval', $oModule->_oDb->getInviteCandidates($sSource, $iInviter, $iContext, $aTypes, $aPeople[0] - 1, 10));
            $this->assertSame([$aPeople[0], $aPeople[1]], $fnGet('friends'));
            $this->assertSame([$aPeople[0], $aPeople[1], $aPeople[6]], $fnGet('followers'));
            $this->assertSame($fnGet('followers'), $fnGet('favorites'));
            $this->assertSame([], $fnGet('other'));

            $_POST = [];
            $sHtml = $oHelper->inviteForm($iEntry);
            $this->assertStringContainsString('name="invite_audience"', $sHtml);
            $oForm = $oHelper->getObjectFormInvite();
            $oPreview = new ReflectionMethod($oHelper, 'prepareInviteAudience');
            $_POST = ['invite_audience' => 'friends'];
            $this->assertFalse($oPreview->invoke($oHelper, $oForm, $iEntry));
            $this->assertContains($aPeople[0], $oForm->aInputs['initial_members']['value']);
            $_POST['invite_revision'] = $oForm->aInputs['invite_revision']['value'];
            $_POST['initial_members'] = [(string)$aPeople[2]];
            $this->assertFalse($oPreview->invoke($oHelper, $oForm, $iEntry));
            $_POST['initial_members'] = [(string)$aPeople[0]];
            $this->assertTrue($oPreview->invoke($oHelper, $oForm, $iEntry));
            $fnInsert($sFans, ['initiator' => $iContext, 'content' => $aPeople[0], 'mutual' => 0, 'added' => time()]);
            $this->assertFalse($oPreview->invoke($oHelper, $oForm, $iEntry));
            $this->assertNotContains($aPeople[0], $oForm->aInputs['initial_members']['value']);
            $this->assertFalse($oModule->_oDb->isInviteByInvited($aPeople[0], $iContext));

            // Real form validation must let a cleared picker reach a different preview.
            $sPrevious = $_POST['invite_revision'];
            $_POST = [
                'do_submit' => '1', 'invite_audience' => 'followers', 'invite_revision' => $sPrevious,
                'csrf_token' => BxDolForm::getCsrfToken(),
            ];
            $sHtml = $oHelper->inviteForm($iEntry);
            $this->assertStringContainsString('name="initial_members[]"', $sHtml);
            $this->assertNotSame($sPrevious, $oForm->aInputs['invite_revision']['value']);
            $_POST['invite_revision'] = $oForm->aInputs['invite_revision']['value'];
            $_POST['csrf_token'] = BxDolForm::getCsrfToken();
            $_POST['invite_audience'] = '';
            $oHelper->inviteForm($iEntry);
            $this->assertSame('', $oForm->aInputs['invite_revision']['value']);

            // Simulate a full scan of private profiles before the first contactable one.
            $oScan = new class($oModule) extends BxBaseModGroupsFormsEntryHelper {
                public int $iRecipient;

                protected function getInviteRecipients($sAudience, $iContext, $iLimit, $iAfter, &$iNext)
                {
                    $iNext = $iAfter ? 0 : $this->iRecipient - 1;
                    return $iAfter && $sAudience === 'friends' ? [$this->iRecipient] : [];
                }
            };
            $oScan->iRecipient = $aPeople[1];
            $_POST = ['invite_audience' => 'friends'];
            $this->assertFalse($oPreview->invoke($oScan, $oForm, $iEntry));
            $this->assertSame([], $oForm->aInputs['initial_members']['value']);
            $sCursor = $oForm->aInputs['invite_cursor']['value'];
            $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/D', $sCursor);
            $_POST['invite_cursor'] = $sCursor;
            $this->assertFalse($oPreview->invoke($oScan, $oForm, $iEntry));
            $this->assertSame([$aPeople[1]], $oForm->aInputs['initial_members']['value']);
            $_POST['invite_audience'] = 'favorites';
            $this->assertFalse($oPreview->invoke($oScan, $oForm, $iEntry));
            $this->assertSame([], $oForm->aInputs['initial_members']['value']);
            $_POST['invite_cursor'] = $oForm->aInputs['invite_cursor']['value'];
            $this->assertFalse($oPreview->invoke($oScan, $oForm, $iEntry));
            $this->assertSame('', $oForm->aInputs['invite_cursor']['value']);
            $this->assertFalse(BxDolSession::getInstance()->isValue('invite_audience_scan'));
        } finally {
            $_POST = $aPost;
            foreach(array_reverse($aRows) as [$sTable, $iId])
                $oDb->query("DELETE FROM `{$sTable}` WHERE id = :id", ['id' => $iId]);
            $this->bxBecomeGuest();
        }
    }
}
