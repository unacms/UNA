<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    MapShow Members Map
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMapShowModule extends BxDolModule
{
    private function getDuration()
    {
        // The expiry column is an unsigned 32-bit Unix timestamp.
        $iHours = (int)getParam('bx_mapshow_initial_timeframe_users_shown_in_hours');
        return $iHours > 0 && $iHours <= intdiv(4294967295 - time(), 3600) ? $iHours : 0;
    }

    public function serviceGetMap()
    {
        if (bx_is_api())
            return [];

        $sControl = $this->getSharingControl();
        return $this->_oTemplate->getMap($this->_oDb->getAreas(time()), $sControl);
    }

    public function actionGetMapPoints()
    {
        header('Cache-Control: no-store');
        echoJson($this->_oDb->getAreas(time()));
    }

    private function getSharingControl()
    {
        $iProfile = bx_get_logged_profile_id();
        if (!$iProfile)
            return '';

        $bSharing = $this->_oDb->isSharing($iProfile, time());
        $aArea = $this->getProfileArea($iProfile);
        $iHours = $this->getDuration();
        if (!$bSharing && (!$aArea || !$iHours))
            return $iHours ? MsgBox(_t('_bx_mapshow_add_city')) : '';

        $oForm = $this->getForm($bSharing, $iHours, $iProfile, $aArea);
        $oForm->initChecker();
        if (!$oForm->isSubmittedAndValid())
            return $oForm->getCode();

        $sAction = $oForm->getCleanValue('map_action');
        if (!is_string($sAction) || !hash_equals($this->getAction($bSharing, $iProfile, $iHours, $aArea), $sAction))
            return MsgBox(_t('_bx_mapshow_changed'));

        $bSaved = $bSharing
            ? $this->_oDb->withdraw($iProfile)
            : $this->_oDb->share($iProfile, $aArea, time() + $iHours * 3600);
        if (!$bSaved)
            return MsgBox(_t('_bx_mapshow_changed'));

        if ($bSharing && (!$iHours || !$aArea))
            return MsgBox(_t('_bx_mapshow_removed'));

        return $this->getForm(!$bSharing, $iHours, $iProfile, $aArea)->getCode();
    }

    private function getAction($bSharing, $iProfile, $iHours, $aArea)
    {
        // A stale form must never opt in a different profile or share a changed area for longer.
        return $bSharing ? 'withdraw-' . $iProfile : hash_hmac('sha256',
            'bx_mapshow|' . serialize([$iProfile, $aArea, $iHours]), BX_DOL_SECRET);
    }

    private function getForm($bSharing, $iHours, $iProfile, $aArea)
    {
        return new BxTemplFormView([
            'form_attrs' => ['id' => 'bx_mapshow_share', 'name' => 'bx_mapshow_share', 'method' => 'post', 'action' => ''],
            'params' => ['db' => ['submit_name' => 'map_submit']],
            'inputs' => [
                'map_action' => ['name' => 'map_action', 'type' => 'hidden', 'value' => $this->getAction($bSharing, $iProfile, $iHours, $aArea)],
                'map_info' => ['name' => 'map_info', 'type' => 'value', 'value' => $bSharing
                    ? _t('_bx_mapshow_sharing') : _t('_bx_mapshow_notice', $iHours)],
                'map_submit' => ['name' => 'map_submit', 'type' => 'submit',
                    'value' => _t($bSharing ? '_bx_mapshow_stop' : '_bx_mapshow_share')],
            ],
        ], $this->_oTemplate);
    }

    private function getProfileArea($iProfile)
    {
        $oProfile = BxDolProfile::getInstance($iProfile);
        if (!$oProfile || !$oProfile->isActive())
            return [];

        $sModule = $oProfile->getModule();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return [];

        $oModule = BxDolModule::getInstance($sModule);
        $sObject = $oModule->_oConfig->CNF['OBJECT_METATAGS'] ?? '';
        $oMeta = $sObject ? BxDolMetatags::getObjectInstance($sObject) : false;
        if (!$oMeta || $oMeta->getModule() !== $sModule)
            return [];

        return self::approximateArea($oMeta->locationGet($oProfile->getContentId()) ?: []);
    }

    // Quantize before persistence. A quarter-degree cell spans roughly 28 km north to south.
    public static function approximateArea(array $aLocation)
    {
        if (!trim($aLocation['city'] ?? '') || !is_numeric($aLocation['lat'] ?? null) || !is_numeric($aLocation['lng'] ?? null))
            return [];

        $fLat = (float)$aLocation['lat'];
        $fLng = (float)$aLocation['lng'];
        if (!is_finite($fLat) || !is_finite($fLng) || abs($fLat) > 90 || abs($fLng) > 180 || (!$fLat && !$fLng))
            return [];

        return ['lat' => round($fLat * 4) / 4, 'lng' => round($fLng * 4) / 4];
    }
}

/** @} */
