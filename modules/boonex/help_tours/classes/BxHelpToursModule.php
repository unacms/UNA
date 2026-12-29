<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Help Tours Help Tours
 * @ingroup     UnaModules
 *
 * @{
 */

class BxHelpToursModule extends BxDolModule
{
    public function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    public function serviceGetHelpTour($iTourId)
    {
        static $_bAlreadyPlacedATour;

        if ($_bAlreadyPlacedATour || !$iTourId) {
            return;
        }

        // Studio links identify one tour, even when several blocks share a page.
        $iPreview = isAdmin() ? filter_var(bx_get('help_tour_preview', 'get'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($iPreview && $iPreview !== (int)$iTourId) {
            return;
        }

        $aTour = $this->_oDb->getTourDetails($iTourId);
        if (!$aTour || (!$iPreview && $this->_oDb->isHelpTourSeen(getLoggedId(), $iTourId))) {
            return;
        }

        $aTour['preview'] = (bool)$iPreview;
        $aHelpTourItems = $this->_oDb->getHelpTourItems($iTourId);
        $mixedItem = $iPreview ? bx_get('help_tour_item', 'get') : false;
        if ($mixedItem !== false) {
            $iItem = filter_var($mixedItem, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $aHelpTourItems = array_filter($aHelpTourItems, static fn($aItem) => (int)$aItem['id'] === $iItem);
        }
        if (!$aHelpTourItems) {
            return;
        }

        $sCode = $this->_oTemplate->getHelpTourCode($aTour, $aHelpTourItems);
        $_bAlreadyPlacedATour = !empty($sCode);
        return $sCode;
    }

    public function serviceResponseAccountDelete($oAlert)
    {
        if ('account' != $oAlert->sUnit || 'delete' != $oAlert->sAction) return;

        $this->_oDb->deleteAccountData($oAlert->iObject);
    }

    public function actionTourSeen()
    {
        $iLoggedId = getLoggedId();
        $iTourId = (int)bx_get('tour');
        if (!$iLoggedId) {
            $iCode = 1;
        } elseif (!BxDolForm::isCsrfTokenValid(bx_process_input(bx_get('csrf_token')), false)) {
            $iCode = 2;
        } elseif (!$iTourId || !$this->_oDb->isTour($iTourId)) {
            $iCode = 3;
        } else {
            $iCode = $this->_oDb->trackTourSeen($iLoggedId, $iTourId) ? 0 : 4;
        }
        echoJson(['code' => $iCode]);
    }
}

/** @} */
