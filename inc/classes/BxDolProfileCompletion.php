<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Build prompts from the active profile's edit display. The original edit form
 * owns uploads, field privacy, validation, moderation and the actual write.
 */
class BxDolProfileCompletion
{
    private const DISMISS = 'dismiss_profile_completion';

    public static function getBlock()
    {
        if (!isLogged() || !($iProfile = bx_get_logged_profile_id()))
            return '';

        // The shared HTML cache key omits the profile. A copied block must
        // never put personal prompts or a session token in that cache.
        $aBlock = BxDolPage::getBlockProcessing();
        $aPage = empty($aBlock['object']) ? [] : BxDolPageQuery::getPageObject($aBlock['object']);
        if (!empty($aBlock['cache_lifetime']) || !empty($aPage['cache_lifetime']))
            return '';

        $oProfile = BxDolProfile::getInstance($iProfile);
        if (!$oProfile || !$oProfile->isActive() || (int)$oProfile->getAccountId() !== (int)getLoggedId())
            return '';

        $sModule = $oProfile->getModule();
        if ($sModule === 'system' || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule) || !$oProfile->isActAsProfile())
            return '';

        $sMode = getParam('sys_profile_completion_mode');
        $aFields = self::selectedFields($sModule, getParam('sys_profile_completion_fields'));
        if ($sMode === 'selected' && !$aFields)
            return '';

        $oQuery = BxDolProfileQuery::getInstance();
        $iLast = $oQuery->getProfileTrack($iProfile, self::DISMISS);
        if (self::isDismissed($iLast, (int)getParam('sys_profile_completion_delay'), time()))
            return '';

        $oModule = BxDolModule::getInstance($sModule);
        if (!($oModule instanceof BxBaseModProfileModule))
            return '';

        $iContent = $oProfile->getContentId();
        $aContent = $oModule->_oDb->getContentInfoById($iContent);
        if (!$aContent || $oModule->checkAllowedEdit($aContent) !== CHECK_ACTION_RESULT_ALLOWED)
            return '';

        $oForm = $oModule->getFormsHelper()->getObjectFormEdit();
        if (!$oForm || !($sUrl = $oProfile->getEditUrl()))
            return '';

        $aInputs = $oForm->aInputs;
        if (isset($aInputs['location']) && ($sObject = $oModule->_oConfig->CNF['OBJECT_METATAGS'] ?? '')) {
            $oTags = BxDolMetatags::getObjectInstance($sObject);
            if ($oTags && $oTags->locationsIsEnabled())
                $aContent['location'] = $oTags->locationGet($iContent);
        }

        $aResult = self::questions($aInputs, $aContent, $sMode, $aFields,
            (int)getParam('sys_profile_completion_limit'), getParam('sys_profile_completion_random') === 'on');
        if (!$aResult['questions'])
            return '';

        // A tab left open while switching profiles must never dismiss the new profile's prompts.
        if (($_POST[self::DISMISS] ?? '') === (string)$iProfile && is_string($_POST['csrf_token'] ?? null)
            && BxDolForm::isCsrfTokenValid($_POST['csrf_token']) && $oQuery->updateProfileTrack($iProfile, self::DISMISS) !== false) {
            if (!bx_get('dynamic') && !headers_sent() && str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/')) {
                header('Location: ' . bx_get_self_url(), true, 303);
                exit;
            }
            return '';
        }

        $aLinks = [];
        foreach ($aResult['questions'] as $aQuestion)
            $aLinks[] = [
                'url' => htmlspecialchars($sUrl . '#bx-form-element-' . rawurlencode($aQuestion['name'])),
                'label' => htmlspecialchars($aQuestion['caption'])
            ];

        return BxDolTemplate::getInstance()->parseHtmlByName('profile_completion.html', [
            'bx_if:progress' => [
                'condition' => getParam('sys_profile_completion_progress') === 'on',
                'content' => ['progress' => _t('_sys_profile_completion_progress', $aResult['percent'])]
            ],
            'bx_repeat:questions' => $aLinks,
            'profile_id' => $iProfile,
            'csrf_token' => BxDolForm::getCsrfToken()
        ]);
    }

    public static function isDismissed($iLast, $iDelay, $iNow)
    {
        return $iLast > 0 && ($iDelay === 0 || $iLast + $iDelay > $iNow);
    }

    public static function selectedFields($sModule, $sFields)
    {
        $aParts = explode(':', $sFields, 2);
        if (count($aParts) !== 2 || trim($aParts[0]) !== $sModule)
            return [];

        return array_filter(array_map('trim', explode(',', $aParts[1])));
    }

    public static function questions($aInputs, $aContent, $sMode, $aFields, $iLimit, $bRandom)
    {
        $aMissing = [];
        $iCount = 0;
        foreach ($aInputs as $aInput) {
            $sName = $aInput['name'] ?? '';
            if (!self::eligible($aInput, $sName, $sMode, $aFields) || !array_key_exists($sName, $aContent))
                continue;

            ++$iCount;
            if (self::missing($aInput, $aContent[$sName]))
                $aMissing[] = ['name' => $sName, 'caption' => $aInput['caption']];
        }

        // Measure the entire configured set before sampling the questions.
        $iPercent = $iCount ? intdiv(100 * ($iCount - count($aMissing)), $iCount) : 0;
        if ($bRandom)
            shuffle($aMissing);

        return ['percent' => $iPercent, 'questions' => $iLimit > 0 ? array_slice($aMissing, 0, $iLimit) : $aMissing];
    }

    private static function eligible($aInput, $sName, $sMode, $aFields)
    {
        if (!$sName || empty($aInput['caption']) || !BxDolForm::isVisible($aInput)
            || isset($aInput['attrs']['disabled']) || isset($aInput['attrs']['readonly'])
            || str_starts_with($sName, 'allow_') || !in_array($aInput['type'], [
                'text', 'textarea', 'select', 'select_multiple', 'radio_set', 'checkbox_set',
                'datepicker', 'dateselect', 'datetime', 'number', 'files', 'location'
            ], true))
            return false;

        return match ($sMode) {
            'required' => !empty($aInput['required']),
            'selected' => in_array($sName, $aFields, true),
            'all' => true,
            default => false
        };
    }

    private static function missing($aInput, $mixedValue)
    {
        if ($aInput['type'] === 'files' || $aInput['type'] === 'location')
            return empty($mixedValue);
        if (is_array($mixedValue))
            return !$mixedValue;
        if (in_array($aInput['type'], ['datepicker', 'dateselect', 'datetime'], true))
            return in_array((string)$mixedValue, ['', '0', '0000-00-00', '0000-00-00 00:00:00'], true);
        if ($mixedValue === 0 || $mixedValue === '0') {
            if (in_array($aInput['type'], ['checkbox_set', 'select_multiple'], true))
                return true;
            if (in_array($aInput['type'], ['select', 'radio_set'], true))
                return !self::hasZeroOption($aInput['values'] ?? []);
        }
        if ($aInput['type'] === 'textarea' && !empty($aInput['html']))
            $mixedValue = bx_html_to_plain_text((string)$mixedValue);

        return trim((string)$mixedValue) === '';
    }

    // Options may be keyed by value or supplied as an ordered list of key/value pairs.
    private static function hasZeroOption($aValues)
    {
        if (!is_array($aValues))
            return false;

        foreach ($aValues as $mixedKey => $mixedOption) {
            $mixedValue = is_array($mixedOption) ? ($mixedOption['key'] ?? null) : $mixedKey;
            if ($mixedValue === 0 || $mixedValue === '0')
                return true;
        }

        return false;
    }
}
