<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Create/Edit Person Form.
 */
class BxPersonsFormEntry extends BxBaseModProfileFormEntry
{
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_persons';
        parent::__construct($aInfo, $oTemplate);

        if (isset($this->aInputs['birthday'])) {
            if (!isset($this->aInputs['birthday']['attrs']) || !is_array($this->aInputs['birthday']['attrs']))
                $this->aInputs['birthday']['attrs'] = [];
            $this->aInputs['birthday']['attrs']['max'] = date('Y');
        }
    }

    public function getCode($bDynamicMode = false)
    {
        $sInfo = parent::getCode($bDynamicMode);
        $CNF = &$this->_oModule->_oConfig->CNF;
        if (!$sInfo || bx_is_api() || $this->aParams['display'] !== $CNF['OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL'] || !$this->_iContentId)
            return $sInfo;

        $oViewer = BxDolProfile::getInstance();
        if (!$oViewer || $oViewer->getModule() !== $this->MODULE || (int)$oViewer->getContentId() !== (int)$this->_iContentId)
            return $sInfo;

        // Editing as a moderator or another profile on the same account stays on the edit page.
        $aPerson = $this->_oModule->_oDb->getContentInfoById($this->_iContentId);
        if (!$aPerson || $this->_oModule->checkAllowedEdit($aPerson) !== CHECK_ACTION_RESULT_ALLOWED)
            return $sInfo;

        $iBlock = $this->getEditBlockId();
        $sEdit = $this->_oModule->serviceGetLinkEdit($this->_iContentId);
        if (!$iBlock || !$sEdit)
            return $sInfo;

        // Only preview simple fields shared by the Info display and the loaded edit form.
        $aFields = [];
        foreach ($this->aInputs as $aInput) {
            if (empty($aInput['name']) || empty($aInput['caption']) || !empty($aInput['html']) || $this->_isSecretInput($aInput))
                continue;
            if (!in_array($aInput['type'] ?? '', ['text', 'textarea', 'select'], true)
                || !self::isVisible($aInput) || !$this->isInputVisible($aInput))
                continue;

            $aFields[] = [
                'name' => bx_html_attribute($aInput['name']),
                'caption' => bx_process_output($aInput['caption'])
            ];
        }

        $oTemplate = $this->_oModule->_oTemplate;
        $bDynamicMode = $bDynamicMode || bx_is_dynamic_request();
        $sJs = $oTemplate->addJs('profile_info.js', $bDynamicMode);
        return $oTemplate->parseHtmlByName('profile_info.html', [
            'info' => $sInfo,
            'edit' => bx_html_attribute($sEdit),
            'form' => bx_html_attribute($CNF['OBJECT_FORM_ENTRY']),
            'block' => $iBlock,
            'bx_repeat:fields' => $aFields
        ]) . ($bDynamicMode ? $sJs : '');
    }

    // Only embed the standard edit service. Studio can remove it or supply a custom display.
    protected function getEditBlockId()
    {
        $sUri = $this->_oModule->_oConfig->getEntryUri('edit');
        $aPage = BxDolPageQuery::getPageObject(BxDolPageQuery::getPageObjectNameByURI($sUri));
        $oAcl = BxDolAcl::getInstance();
        if (!$aPage || (!isAdmin() && !$oAcl->isMemberLevelInSet($aPage['visible_for_levels'])))
            return 0;

        $oQuery = new BxDolPageQuery($aPage);
        foreach ($oQuery->getPageBlocks() as $aCell) {
            foreach ($aCell as $aBlock) {
                if ($aBlock['type'] !== 'service' || !$oAcl->isMemberLevelInSet($aBlock['visible_for_levels']))
                    continue;

                $aCall = BxDolService::decodeServiceCall($aBlock['content']);
                if (($aCall['module'] ?? '') === $this->MODULE && ($aCall['method'] ?? '') === 'entity_edit'
                    && empty($aCall['params']) && empty($aCall['class']))
                    return (int)$aBlock['id'];
            }
        }

        return 0;
    }
}

/** @} */
