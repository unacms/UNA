<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class NotificationCaptionTest extends BxDolIntegrationTestCase
{
    public function testTimelineShortTitleCountsCharactersBeforeEscaping(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oConfig = BxDolModule::getInstance('bx_timeline')->_oConfig;
        $sPrefix = str_repeat('é', $oConfig->getCharsDisplayMinTitle() - 2);
        $this->assertSame($sPrefix . '&quot;A...', $oConfig->getTitleShort('<p>' . $sPrefix . '&quot;AB</p>'));
        $this->assertSame($sPrefix . '&amp;A', $oConfig->getTitleShort($sPrefix . '&#38;A'));
    }

    public function testNotificationCaptionKeepsEscapedTextAndWholeEntities(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');

        $this->bxLoginAsAdmin();
        $oModule = BxDolModule::getInstance('bx_notifications');
        $sPrefix = str_repeat('é', $oModule->_oConfig->getContentMaxLen() - 2);
        $aEvent = [
            'id' => 0, 'processed' => 1, 'type' => 'post', 'action' => 'comment',
            'author_id' => bx_get_logged_profile_id(), 'owner_id' => bx_get_logged_profile_id(),
            'object_owner_id' => bx_get_logged_profile_id(),
            'content' => ['lang_key' => '_bx_ntfs_txt_author_name_wrapped'],
        ];
        foreach ([
            $sPrefix . '"AB' => $sPrefix . '&quot;A&#8230;',
            $sPrefix . '&quot;AB' => $sPrefix . '&quot;A&#8230;',
            $sPrefix . '&amp;Z' => $sPrefix . '&amp;Z',
            '&lt;b&gt;' => '&lt;b&gt;',
            '&amp;lt;b&amp;gt;' => '&amp;lt;b&amp;gt;',
        ] as $sInput => $sExpected) {
            $aPost = $aEvent;
            $aPost['content']['entry_caption'] = $sInput;
            $aParsed = $oModule->_oTemplate->getPost($aPost, ['perform_privacy_check' => false, 'return_parsed_content' => true]);
            $this->assertSame($sExpected, $aParsed['content']['entry_caption']);
        }
    }
}
