<?php

class ApiV2PrivacyContextTest extends ApiV2TestCase
{
    public function testLargeContextChooserUsesTheSameEligibleGroupsAsTheForm(): void
    {
        $this->requireModule('bx_posts');
        $this->requireModule('bx_groups');
        $this->bxLoginAsAdmin();
        $iProfile = bx_get_logged_profile_id();
        $sEnabled = getParam('sys_enable_post_to_context_for_privacy');
        $sHidden = getParam('sys_hide_post_to_context_for_privacy');
        $sObject = 'bx_posts_allow_view_to';
        $aParams = ['display' => 'bx_posts_entry_add'];
        $oPrivacy = BxDolPrivacy::getObjectInstance($sObject);
        try {
            setParam('sys_enable_post_to_context_for_privacy', 'on');
            setParam('sys_hide_post_to_context_for_privacy', '');
            $aGroups = [];
            for ($i = 0; $i <= BxDolPrivacy::CONTEXT_PAGE_SIZE; $i++)
                $aGroups[] = $this->seedGroup($iProfile);

            $aFull = BxDolPrivacy::getGroupChooser($sObject, $iProfile, $aParams);
            $aLazy = BxDolPrivacy::getGroupChooser($sObject, $iProfile, $aParams + ['context_picker' => true]);
            $this->assertStringContainsString('data-module="bx_groups"', $aLazy['content']);
            $this->assertSame($aFull['value'], $aLazy['value']);
            $this->assertNotContains(-$aGroups[0], array_column($aLazy['values'], 'key'));
            $aExpected = array_values(array_filter(array_column($aFull['values'], 'key'), fn($iKey) => is_numeric($iKey) && in_array(-(int)$iKey, $aGroups)));
            $this->assertCount(count($aGroups), $aExpected);

            $aNormal = BxDolPrivacy::getGroupChooser($sObject, $iProfile, $aParams + ['exclude_contexts' => true]);
            $this->assertSame(array_column($aNormal['values'], 'key'), array_values(array_filter(
                array_column($aLazy['values'], 'key'), fn($sKey) => !is_numeric($sKey) || (int)$sKey >= 0
            )));
            $aApiKeys = array_column(BxDolForm::getInputPrivacyGroupsAPI($sObject, $iProfile), 'key');
            $this->assertNotEmpty($aApiKeys);
            foreach ($aApiKeys as $sKey)
                $this->assertGreaterThan(0, (int)$sKey);

            $aSeen = [];
            $iOffset = 0;
            do {
                $aPage = $oPrivacy->getContextPage('bx_groups', $aParams['display'], $iOffset);
                $this->assertLessThanOrEqual(BxDolPrivacy::CONTEXT_PAGE_SIZE, count($aPage['items']));
                $aSeen = array_merge($aSeen, array_column($aPage['items'], 'key'));
                $iOffset += BxDolPrivacy::CONTEXT_PAGE_SIZE;
                $this->assertLessThanOrEqual(count($aGroups) + count($aFull['values']) + BxDolPrivacy::CONTEXT_PAGE_SIZE, $iOffset);
            } while ($aPage['more']);
            rsort($aExpected, SORT_NUMERIC);
            $this->assertSame($aExpected, array_values(array_intersect($aSeen, $aExpected)));
            // A submission with the selected ID must not expand other groups again.
            $aConfig = BxDolModule::getInstance('bx_posts')->_oConfig->CNF;
            $sForm = $aConfig['OBJECT_FORM_ENTRY'];
            $sDisplay = $aParams['display'];
            $sField = $aConfig['FIELD_ALLOW_VIEW_TO'];
            $aPost = $_POST;
            BxDolForm::unSetObjectInstance($sForm, $sDisplay);
            try {
                $iChoice = end($aExpected);
                $_POST[$sField] = (string)$iChoice;
                $oForm = BxTemplFormView::getObjectInstance($sForm, $sDisplay);
                $this->assertStringContainsString('data-module="bx_groups"', $oForm->aInputs[$sField]['content']);
                $oForm->initChecker([$sField => $iChoice]);
                $this->assertSame($iChoice, (int)$oForm->getCleanValue($sField));
                $aKeys = array_column($oForm->aInputs[$sField]['values'], 'key');
                $this->assertSame([$iChoice], array_values(array_intersect($aExpected, $aKeys)));
            } finally {
                BxDolForm::unSetObjectInstance($sForm, $sDisplay);
                $_POST = $aPost;
            }

            $this->assertSame([], $oPrivacy->getContextPage('bx_groups', $aParams['display'], -1)['items']);
            setParam('sys_hide_post_to_context_for_privacy', 'bx_groups');
            $this->assertSame([], $oPrivacy->getContextPage('bx_groups', $aParams['display'], 0)['items']);
            setParam('sys_hide_post_to_context_for_privacy', '');
            setParam('sys_enable_post_to_context_for_privacy', '');
            $this->assertSame([], $oPrivacy->getContextPage('bx_groups', $aParams['display'], 0)['items']);
            setParam('sys_enable_post_to_context_for_privacy', 'on');
            $this->bxBecomeGuest();
            $this->assertSame([], $oPrivacy->getContextPage('bx_groups', $aParams['display'], 0)['items']);
        } finally {
            setParam('sys_hide_post_to_context_for_privacy', $sHidden);
            setParam('sys_enable_post_to_context_for_privacy', $sEnabled);
        }
    }
}
