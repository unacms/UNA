<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Reviews Reviews
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Create/Edit entry form
 */
class BxReviewsFormEntry extends BxBaseModTextFormEntry
{
    protected $_aRatingOptions;
    protected $_sGhostTemplateCover = 'form_ghost_template_cover.html';
	
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_reviews';

        parent::__construct($aInfo, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        if ($this->_oModule->_oDb->getParam($CNF['PARAM_CONTEXT_CONTROL_ENABLE'])) {
            unset($this->aInputs[$CNF['FIELD_ALLOW_VIEW_TO']]);
        } else {
            unset($this->aInputs[$CNF['FIELD_REVIEWED_PROFILE']]);
        }
    }

    // Apps submit the individual select fields as siblings. Reassemble the
    // Studio options before the same checker used by the web form runs.
    public function initChecker($aValues = [], $aSpecificValues = [])
    {
        $sField = $this->_oModule->_oConfig->CNF['FIELD_VOTING_OPTIONS'];
        if ($this->_bIsApi && isset($this->aInputs[$sField])) {
            $sMethod = $this->aFormAttrs['method'];
            $aVotes = [];
            foreach ($this->getRatingOptions() as $aOption) {
                $iId = (int)$aOption['id'];
                $mixedRate = self::getSubmittedValue($sField . '_' . $iId, $sMethod, $aSpecificValues);
                if ($mixedRate !== false)
                    $aVotes[$iId] = $mixedRate;
            }
            if ($aVotes)
                self::setSubmittedValue($sField, $aVotes, $sMethod, $aSpecificValues);
        }

        parent::initChecker($aValues, $aSpecificValues);
    }

    public function getCodeAPI()
    {
        $aForm = parent::getCodeAPI();
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sField = $CNF['FIELD_VOTING_OPTIONS'];
        if (!isset($aForm['inputs'][$sField]) || $this->isViewMode())
            return $aForm;

        $aInputs = [];
        foreach ($aForm['inputs'] as $sKey => $aInput) {
            if ($sKey != $sField) {
                $aInputs[$sKey] = $aInput;
                continue;
            }

            $aChoices = [['key' => '0', 'value' => _t('_Select_one')]];
            for ($i = 1, $iMax = $this->getMaxStars(); $i <= $iMax; $i++)
                $aChoices[] = ['key' => (string)$i, 'value' => (string)$i];

            foreach ($this->getRatingOptions() as $aOption) {
                $iId = (int)$aOption['id'];
                $sName = $sField . '_' . $iId;
                $aInputs[$sName] = [
                    'name' => $sName,
                    'type' => 'select',
                    'caption' => _t($aOption['lkey']),
                    'value' => (string)(int)($aInput['value'][$iId] ?? 0),
                    'values' => $aChoices,
                ];
            }
        }
        $aForm['inputs'] = $aInputs;
        return $aForm;
    }

    protected function getRatingOptions()
    {
        return $this->_aRatingOptions ??= $this->_oModule->_oDb->getVotingOptions();
    }

    protected function getMaxStars()
    {
        $iMax = (int)$this->_oModule->_oDb->getParam($this->_oModule->_oConfig->CNF['PARAM_MAX_STARS']);
        return $iMax > 0 ? $iMax : 5;
    }

    public function insert ($aValsToAdd = [], $isIgnore = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (($iReviewFor = $this->safeCustomPostToContext()) !== false)
            $aValsToAdd[$CNF['FIELD_ALLOW_VIEW_TO']] = $iReviewFor;

        $this->calcAvgVoting($aValsToAdd);

        $aValsToAdd[$CNF['FIELD_STATUS']] = 'active';
        
        return parent::insert ($aValsToAdd, $isIgnore);
    }

    public function update ($iContentId, $aValsToAdd = [], &$aTrackTextFieldsChanges = null)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (($iReviewFor = $this->safeCustomPostToContext()) !== false)
            $aValsToAdd[$CNF['FIELD_ALLOW_VIEW_TO']] = $iReviewFor;

        $this->calcAvgVoting($aValsToAdd);

        return parent::update ($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
    }

    protected function calcAvgVoting(&$aValsToAdd) {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sField = $CNF['FIELD_VOTING_OPTIONS'];
        if (!isset($this->aInputs[$sField]))
            return;

        $sVotes = $this->getCleanValue($sField);
        if (!$sVotes)
            return;

        $aVotes = array_filter(unserialize($sVotes, ['allowed_classes' => false]));
        $aValsToAdd[$CNF['FIELD_VOTING_AVG']] = $aVotes ? array_sum($aVotes) / count($aVotes) * 5 / $this->getMaxStars() : 0;
    }

    protected function safeCustomPostToContext()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if (!isset($this->aInputs[$CNF['FIELD_REVIEWED_PROFILE']]))
            return false;

        $iProfile = (int)$this->getCleanValue($CNF['FIELD_REVIEWED_PROFILE']);
        if (!$iProfile)
            return BX_DOL_PG_ALL;

        $oProfile = BxDolProfile::getInstance($iProfile);
        $aModules = explode(',', $this->_oModule->_oDb->getParam($CNF['PARAM_CONTEXT_MODULES_AVAILABLE']));
        if (!$oProfile || !$oProfile->isActive() || !in_array($oProfile->getModule(), $aModules, true))
            return null;

        return -$iProfile;
    }

    protected function _checkContextPost($aValsToAdd, $aContentInfo = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sField = $CNF['FIELD_REVIEWED_PROFILE'];
        if (!isset($this->aInputs[$sField]))
            return parent::_checkContextPost($aValsToAdd, $aContentInfo);

        if (isset($aValsToAdd[$CNF['FIELD_ALLOW_VIEW_TO']]) && parent::_checkContextPost($aValsToAdd, $aContentInfo))
            return true;

        $this->aInputs[$sField]['error'] = _t('_sys_txt_access_denied');
        $this->setValid(false);
        return false;
    }

    protected function genCustomInputVotingOptions ($aInput)
    {
        if ($this->_bIsApi)
            return $this->_bGenFormApi ? '' : $aInput;

        return $this->_oModule->_oTemplate->getMultiVoting(isset($aInput['value']) ? $aInput['value'] : array(), true);
    }

    protected function genCustomInputReviewedProfile ($aInput)
    {
        $aInput['ajax_get_suggestions'] = BX_DOL_URL_ROOT . $this->_oModule->_oConfig->getBaseUri() . 'suggest_profile_for_review/';
        $aInput['custom']['only_once'] = true;
        if (isset($aInput['value']) && !is_array($aInput['value'])) $aInput['value'] = [$aInput['value']];
        if ($this->_bGenFormApi)
            return '';
        if ($this->_bIsApi) {
            $aInput['ajax_get_suggestions'] = $this->MODULE . '/get_profiles&params[]=';
            $iId = (int)($aInput['value'][0] ?? 0);
            if ($iId && ($oProfile = BxDolProfile::getInstance($iId)) && $oProfile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED)
                $aInput['value_data'] = [$oProfile->getUnitAPI(0, ['template' => 'unit_wo_info'])['author_data']];
            $aInput['value'] = $iId ? [$iId] : [];
            $aInput['type'] = 'initial_members';
            return $aInput;
        }

        return $this->genCustomInputUsernamesSuggestions($aInput);
    }

    protected function genCustomViewRowValueProduct($aInput) {
        if (empty($aInput['value']))
            return null;

        $sProduct = bx_process_output($aInput['value']);
        $sProductUrlEncoded = $aInput['value'];
        $sProductSearchUrl = BX_DOL_URL_ROOT . $this->_oModule->_oConfig->CNF['URI_SEARCH_PRODUCT'];
        $sProductSearchUrl = bx_append_url_params($sProductSearchUrl, ['keyword' => $sProductUrlEncoded]);
        return '<a href="'.$sProductSearchUrl.'">'.$sProduct.'</a>';
    }

    protected function genCustomViewRowValueReviewedProfile($aInput) {
        $oProfile = BxDolProfile::getInstance($aInput['value']);
        if (!$oProfile)
            return null;

        return '<a href="'.$oProfile->getUrl().'">'.$oProfile->getDisplayName().'</a>';
    }
}

class BxReviewsFormEntryCheckerHelper extends BxDolFormCheckerHelper {
    public function passVotingOptions ($s) {
        if (!is_array($s))
            return false;

        /*
         * Ratings are rendered into HTML attributes later, so keep only
         * integer option ids mapped to integer ratings within the allowed range.
         */
        $iMax = (int)getParam('bx_reviews_voting_max_stars');
        if ($iMax < 1)
            $iMax = 5;

        $aClean = [];
        foreach ($s as $mixedId => $mixedRate) {
            if (!is_scalar($mixedId) || !is_numeric($mixedId) || !is_scalar($mixedRate) || !is_numeric($mixedRate))
                continue;

            $aClean[(int)$mixedId] = max(0, min($iMax, (int)$mixedRate));
        }

        return serialize($aClean);
    }

    public function passOneIntArray ($s) {
        if (is_array($s)) return intval($s[0] ?? 0);
        else return intval($s);
    }

    public function displayVotingOptions ($s) {
        return $s ? unserialize($s, ['allowed_classes' => false]) : [];
    }
}

/** @} */
