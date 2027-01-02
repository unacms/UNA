<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGroups Base classes for groups modules
 * @ingroup     UnaModules
 *
 * @{
 */

class BxBaseModGroupsFormChecker extends BxDolFormChecker
{
    protected $_sStatusValues;

    public function __construct($sHelper = '')
    {
        parent::__construct($sHelper);

        $this->_sStatusValues = [
            '0' => 'hidden',
            '1' => 'active',
            'hidden' => '0',
            'active' => '1',
        ];
    }

    public function fillWithValues(&$aInputs, &$aValues)
    {
        if(isset($aValues['status']) && array_key_exists($aValues['status'], $this->_sStatusValues))
            $aValues['status'] = $this->_sStatusValues[$aValues['status']];

        parent::fillWithValues($aInputs, $aValues);
    }

    public function get($sName, $sPass = 'Xss', $aParams = [])
    {
        $mixedVal = parent::get($sName, $sPass, $aParams);

        if($sName == 'status') {
            $sVal = $mixedVal ?: '0';
            if(array_key_exists($sVal, $this->_sStatusValues))
                $mixedVal = $this->_sStatusValues[$sVal];
        }

        return $mixedVal;
    }
}

/**
 * Create/Edit Group Form.
 */
class BxBaseModGroupsFormEntry extends BxBaseModProfileFormEntry
{
    protected $_bDisplayInvite;

    public function __construct($aInfo, $oTemplate = false)
    {
        if (!isset($this->_bAllowChangeUserForAdmins))
            $this->_bAllowChangeUserForAdmins = true;

        $aInfo['params']['checker'] ??= 'BxBaseModGroupsFormChecker';

        parent::__construct($aInfo, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_bDisplayInvite = isset($CNF['OBJECT_FORM_ENTRY_DISPLAY_INVITE']) && $CNF['OBJECT_FORM_ENTRY_DISPLAY_INVITE'] == $this->aParams['display'];

        if (isset($this->aInputs['initial_members'])) {
            // Nobody is preselected: the author joins as an admin anyway (BxBaseModGroupsFormsEntryHelper::makeAuthorAdmin).
            if(!isset($this->aInputs['initial_members']['value']))
                $this->aInputs['initial_members']['value'] = [];

            if($this->_bDisplayInvite)
                $this->aInputs['initial_members'] = array_merge($this->aInputs['initial_members'], [
                    'required' => 1,
                    'checker' => [
                        'func' => 'Avail',
                        'params' => [],
                        'error' => _t('_Enter_value_here'),
                    ]                    
                ]);
        }
    }

    function initChecker ($aValues = array (), $aSpecificValues = array())
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $bValues = $aValues && !empty($aValues['id']);
        $aContentInfo = $bValues ? $this->_oModule->_oDb->getContentInfoById($aValues['id']) : false;

        if(isset($CNF['FIELD_PUBLISHED']) && $this->aParams['display'] == $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT'] && isset($this->aInputs[$CNF['FIELD_PUBLISHED']]))
            if($bValues && in_array($aValues[$CNF['FIELD_STATUS']], array('active', 'hidden')))
                unset($this->aInputs[$CNF['FIELD_PUBLISHED']]);

        $this->addChatRole($aContentInfo);
        parent::initChecker ($aValues, $aSpecificValues);
    }

    private function chatContext($aEntry)
    {
        $a = $this->_oModule->_oConfig->CNF;
        $iViewer = (int)bx_get_logged_profile_id();
        if (!$iViewer || $this->aParams['display'] !== ($a['OBJECT_FORM_ENTRY_DISPLAY_EDIT'] ?? '')
            || (int)$aEntry[$a['FIELD_AUTHOR']] !== $iViewer || empty($a['TABLE_ADMINS'])
            || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            return false;

        return BxDolProfile::getInstanceByContentAndType($aEntry[$a['FIELD_ID']], $this->MODULE);
    }

    private function addChatRole($aEntry)
    {
        unset($this->aInputs['messenger_role']);
        if (!$aEntry || !($oContext = $this->chatContext($aEntry)))
            return;

        $oConfig = $this->_oModule->_oConfig;
        $iRole = BxDolModule::getInstance('bx_messenger')->_oDb->getChatRole($oContext->id());
        if (!$oConfig->isRoles() && $iRole === false)
            return;

        $aOptions = ['any' => _t('_bx_messenger_chat_any')];
        foreach ($oConfig->getRoles() ?: [] as $iId => $sLabel)
            if (is_int($iId) && $iId >= 0 && (!$oConfig->isMultiRoles() || $iId <= 32))
                $aOptions[$oConfig->roleIdI2S($iId)] = $sLabel;

        $sValue = $iRole === false ? 'any' : $oConfig->roleIdI2S($iRole);
        // An operator may have removed the role. Editing the title must not open the chat.
        if (!isset($aOptions[$sValue]))
            $aOptions[$sValue] = _t('_bx_messenger_chat_missing');

        $aInput = [
            'type' => 'select',
            'name' => 'messenger_role',
            'caption' => _t('_bx_messenger_chat_role'),
            'values' => $aOptions,
            'value' => $sValue,
        ];
        $iPosition = 0;
        foreach ($this->aInputs as $aExisting) {
            if (in_array($aExisting['type'] ?? '', ['submit', 'input_set']))
                break;
            $iPosition++;
        }
        $this->aInputs = array_slice($this->aInputs, 0, $iPosition, true)
            + ['messenger_role' => $aInput] + array_slice($this->aInputs, $iPosition, null, true);
    }

    private function saveChatRole($aEntry)
    {
        if (!isset($this->aInputs['messenger_role']) || !($oContext = $this->chatContext($aEntry)))
            return true;

        $sValue = $this->getSubmittedValue('messenger_role', $this->aFormAttrs['method'], $this->_aSpecificValues);
        if ($sValue === false)
            return true;
        if (!is_string($sValue) || !isset($this->aInputs['messenger_role']['values'][$sValue]))
            return false;

        $iRole = $sValue === 'any' ? null : $this->_oModule->_oConfig->roleIdS2I($sValue);
        return BxDolModule::getInstance('bx_messenger')->_oDb->setChatRole($oContext->id(), $this->MODULE, $iRole) !== false;
    }


    public function insert ($aValsToAdd = array(), $isIgnore = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(isset($CNF['FIELD_ADDED']) && empty($aValsToAdd[$CNF['FIELD_ADDED']])) {
            $iAdded = 0;
            if(isset($this->aInputs[$CNF['FIELD_ADDED']]))
                $iAdded = $this->getCleanValue($CNF['FIELD_ADDED']);

            if(empty($iAdded))
                 $iAdded = time();

            $aValsToAdd[$CNF['FIELD_ADDED']] = $iAdded;
        }

        if(isset($CNF['FIELD_PUBLISHED']) && empty($aValsToAdd[$CNF['FIELD_PUBLISHED']])) {
            $iPublished = 0;
            if(isset($this->aInputs[$CNF['FIELD_PUBLISHED']]))
                $iPublished = $this->getCleanValue($CNF['FIELD_PUBLISHED']);
                
             if(empty($iPublished))
                 $iPublished = time();

             $aValsToAdd[$CNF['FIELD_PUBLISHED']] = $iPublished;
        }

        if(!empty($CNF['FIELD_STATUS']) && empty($aValsToAdd[$CNF['FIELD_STATUS']]))
            $aValsToAdd[$CNF['FIELD_STATUS']] = (isset($CNF['FIELD_PUBLISHED']) && ($aValsToAdd[$CNF['FIELD_PUBLISHED']] > $aValsToAdd[$CNF['FIELD_ADDED']])) ? 'awaiting' : 'active';

        return parent::insert ($aValsToAdd, $isIgnore);
    }

    function update ($iContentId, $aValsToAdd = array(), &$aTrackTextFieldsChanges = null)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(isset($CNF['FIELD_PUBLISHED'])) {
            if(empty($aValsToAdd[$CNF['FIELD_PUBLISHED']]) && isset($this->aInputs[$CNF['FIELD_PUBLISHED']])) {
                $iPublished = $this->getCleanValue($CNF['FIELD_PUBLISHED']);
                if(empty($iPublished))
                    $iPublished = time();

                $aValsToAdd[$CNF['FIELD_PUBLISHED']] = $iPublished;
            }
        }

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);

        $mixedResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
        if ($mixedResult !== false && $aContentInfo && !$this->saveChatRole($aContentInfo))
            return false;

        if($mixedResult && ($iAuthorId = (int)$this->getCleanValue($CNF['FIELD_AUTHOR'])) && (int)$aContentInfo[$CNF['FIELD_AUTHOR']] != $iAuthorId) {
            $oProfileAuthor = BxDolProfile::getInstance($iAuthorId);
            $oProfileContent = BxDolProfile::getInstanceByContentAndType($iContentId, $this->MODULE);
            if($oProfileAuthor !== false && $oProfileContent !== false)
                $oProfileContent->move($oProfileAuthor->getAccountId());
        }

        return $mixedResult;
    }

    protected function genCustomInputInitialMembers ($aInput)
    {
        $aInput['ajax_get_suggestions'] = BX_DOL_URL_ROOT . "modules/?r=" . $this->_oModule->_oConfig->getUri() . "/ajax_get_initial_members";
        if(bx_is_api()) {
            $aInput['ajax_get_suggestions'] = $this->_oModule->_oConfig->getName() . "/get_initial_members&params[]=";

            $aInput['value_data'] = [];
            if(!empty($aInput['value']) && is_array($aInput['value']))
                foreach($aInput['value'] as $iProfileId)
                    if(($oProfile = BxDolProfile::getInstance($iProfileId)) !== false) {
                        $aProfile = $oProfile->getUnitAPI();
                        $aInput['value_data'][] = $aProfile['author_data'];
                    }
        }

        return $this->genCustomInputUsernamesSuggestions($aInput);
    }
}

/** @} */
