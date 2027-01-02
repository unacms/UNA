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
    protected $_aPostingInputs = [];
    protected $_aPostingRules;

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

        $this->initPostingRules($aContentInfo);
        parent::initChecker ($aValues, $aSpecificValues);
        if($this->_aPostingInputs && $this->isSubmitted())
            $this->readPostingRules($aContentInfo);
    }

    protected function initPostingRules($aContentInfo)
    {
        // Form instances can be reused in the same request for another entry.
        $this->aInputs = array_diff_key($this->aInputs, $this->_aPostingInputs);
        $this->_aPostingInputs = [];
        $this->_aPostingRules = null;

        $oConfig = $this->_oModule->_oConfig;
        $CNF = $oConfig->CNF;
        $sField = $CNF['FIELD_POSTING_RULES'] ?? null;
        $sAfter = $CNF['FIELD_ALLOW_POST_TO'] ?? null;
        if(!$sField || !$sAfter || !isset($this->aInputs[$sAfter]) || !BxDolForm::isVisible($this->aInputs[$sAfter]))
            return;

        $sDisplay = $this->aParams['display'];
        if($sDisplay === $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']) {
            if(!$aContentInfo || !array_key_exists($sField, $aContentInfo) || $this->_oModule->checkAllowedChangeSettings($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
                return;
        }
        elseif($sDisplay !== $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD'])
            return;

        $aRules = json_decode(($aContentInfo[$sField] ?? '') ?: '{}', true);
        if(!is_array($aRules) || !$oConfig->isRoles())
            return;

        $aTypes = ['-' => _t('_sys_posting_role_none')];
        $aCreators = array_flip($this->_oModule->_oDb->getPostingModules());
        foreach(BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules', 'active' => 1]) as $aModule)
            if(isset($aCreators[$aModule['name']]))
                $aTypes[$aModule['name']] = $aModule['title'];

        $aInputs = [];
        foreach($oConfig->getRoles() as $iRole => $sTitle) {
            $sName = 'post_modules_' . $iRole;
            $aInputs[$sName . '_header'] = [
                'type' => 'block_header',
                'name' => $sName . '_header',
                'caption' => _t('_sys_posting_role_types', $sTitle),
                'collapsed' => !isset($aRules[$iRole]),
            ];
            $aInputs[$sName] = [
                'type' => 'checkbox_set',
                'name' => $sName,
                'caption' => _t('_sys_posting_role_help'),
                'values' => $aTypes,
                'bulk_actions_min_options' => PHP_INT_MAX, // Select all would include the exclusive deny option.
                'value' => isset($aRules[$iRole]) ? ($aRules[$iRole] ?: ['-']) : [],
            ];
            $aInputs[$sName . '_end'] = ['type' => 'block_end', 'name' => $sName . '_end'];
        }

        // Browsers omit unchecked sets. Other clients can omit this whole section.
        $aInputs['post_modules_present'] = ['type' => 'hidden', 'name' => 'post_modules_present', 'value' => 1];
        $this->_aPostingInputs = array_fill_keys(array_keys($aInputs), true);
        $iOffset = array_search($sAfter, array_keys($this->aInputs), true) + 1;
        $this->aInputs = array_slice($this->aInputs, 0, $iOffset, true) + $aInputs + array_slice($this->aInputs, $iOffset, null, true);
    }

    protected function readPostingRules($aContentInfo)
    {
        $oConfig = $this->_oModule->_oConfig;
        $sField = $oConfig->CNF['FIELD_POSTING_RULES'];
        $aRules = json_decode($aContentInfo[$sField] ?? '', true) ?: [];
        $bInvalid = false;
        $bComplete = $this->getCleanValue('post_modules_present') == 1;
        foreach(array_keys($oConfig->getRoles()) as $iRole) {
            $sName = 'post_modules_' . $iRole;
            $aSelected = $this->getCleanValue($sName);
            if(!$aSelected && !is_array($aSelected)) {
                if(!$bComplete)
                    continue;
                $aSelected = [];
            }

            $aTypes = $this->aInputs[$sName]['values'];
            if(!is_array($aSelected) || array_filter($aSelected, static fn($sType) => !is_string($sType) || !isset($aTypes[$sType]))
                || (in_array('-', $aSelected, true) && count($aSelected) > 1)) {
                $this->aInputs[$sName]['error'] = _t('_sys_posting_role_invalid');
                $this->aInputs[$sName . '_header']['collapsed'] = false;
                $bInvalid = true;
                continue;
            }

            // A disabled module should recover its old rule when re-enabled.
            $aUnavailable = array_diff($aRules[$iRole] ?? [], array_keys($aTypes));
            if(in_array('-', $aSelected, true))
                $aRules[$iRole] = [];
            elseif($aSelected || $aUnavailable)
                $aRules[$iRole] = array_merge(array_unique($aSelected), $aUnavailable);
            else
                unset($aRules[$iRole]);
        }

        if($bInvalid)
            $this->setValid(false);
        else
            $this->_aPostingRules = $aRules;
    }

    protected function savePostingRules(&$aValues, $aContentInfo = false)
    {
        $sField = $this->_oModule->_oConfig->CNF['FIELD_POSTING_RULES'] ?? null;
        if(!$sField)
            return;

        unset($aValues[$sField]);
        if($this->_aPostingRules === null || ($aContentInfo && $this->_oModule->checkAllowedChangeSettings($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED))
            return;

        if($this->_aPostingRules || !empty($aContentInfo[$sField]))
            $aValues[$sField] = $this->_aPostingRules ? json_encode($this->_aPostingRules) : '';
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

        $this->savePostingRules($aValsToAdd);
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

        $this->savePostingRules($aValsToAdd, $aContentInfo);
        $mixedResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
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
