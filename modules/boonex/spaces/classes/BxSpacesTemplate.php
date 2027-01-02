<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defdroup    Spaces Spaces
 * @indroup     UnaModules
 *
 * @{
 */

/*
 * Spaces module representation.
 */
class BxSpacesTemplate extends BxBaseModGroupsTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_spaces';
        parent::__construct($oConfig, $oDb);

        // the gallery card (unit.html here) is the apps' card (unit_card.html), as people's and organizations' is
        $this->_bUnitCard = true;
        $this->_aUnitCardTemplates = ['unit.html', 'unit_with_cover.html', 'unit_with_cover_showcase.html'];
        $this->_sUnitCardViewIcon = 'arrow-circle-right';
    }
    
    public function entryChilds($aData, $aParams = [])
    {
        $oLinks = $this->_oModule->parentLinks();
        $iParent = (int)$aData['profile_id'];
        $bManage = !$this->_bIsApi && $oLinks->canManage($aData, (int)bx_get_logged_profile_id());
        $aChild = $this->_oModule->_oDb->getChildEntriesIdByProfileId($iParent);
        $aRequests = $bManage ? $this->_oModule->_oDb->getParentRequests($iParent) : [];
        if (!$aChild && !$aRequests)
            return false;

        $sToken = $bManage ? $oLinks->token() : '';
        $sPending = '';
        if ($aRequests) {
            $this->_oModule->_oDb->primeContentInfos(array_column($aRequests, 'child_id'));
            foreach ($aRequests as $aRequest) {
                $aChildData = $this->_oModule->_oDb->getContentInfoById($aRequest['child_id']);
                $bVisible = $oLinks->canReview($aChildData);
                $sPending .= $this->linkForm($sToken, $aRequest, $bVisible ? ['approve', 'decline'] : ['decline'],
                    $bVisible ? $aChildData : []);
            }
        }

        return $this->parseHtmlByName('entry-childs.html', [
            'bx_if:requests' => ['condition' => $sPending !== '', 'content' => ['requests' => $sPending]],
            'content' => $this->getBrowseQuick($aChild, $aParams['template'] ?? 'unit_wo_cover', $sToken, $iParent)
        ]);
    }

    private function linkForm($sToken, $aRequest, $aActions, $aChild = [], $sLabel = '')
    {
        if (!$sToken)
            return '';
        $aButtons = [];
        foreach ($aActions as $sAction)
            $aButtons[] = ['action' => $sAction, 'title' => _t('_bx_spaces_parent_' . $sAction)];
        return $this->parseHtmlByName('parent-link.html', [
            'endpoint' => bx_html_attribute(BX_DOL_URL_ROOT . 'modules/?r=' . $this->_oModule->_oConfig->getUri() . '/parent_link'),
            'token' => bx_html_attribute($sToken),
            'child' => (int)$aRequest['child_id'],
            'parent' => (int)$aRequest['parent_pid'],
            'request' => (int)$aRequest['id'],
            'bx_if:child' => ['condition' => !empty($aChild), 'content' => [
                'url' => $aChild ? bx_html_attribute($this->_oModule->_oConfig->getViewEntryUrl($aChild)) : '',
                'name' => $aChild ? bx_process_output($aChild['space_name']) : ''
            ]],
            'label' => $sLabel ?: (!$aChild && $aActions === ['decline'] ? _t('_bx_spaces_parent_unknown') : ''),
            'bx_repeat:buttons' => $aButtons,
        ]);
    }

    public function entryParent($aData, $aParams = [])
    {
        $iParent = (int)$aData['parent_space'];
        $sPending = '';
        $oLinks = $this->_oModule->parentLinks();
        if (!$this->_bIsApi && $oLinks->canManage($aData, (int)bx_get_logged_profile_id())
            && ($aRequest = $this->_oModule->_oDb->getParentRequest($aData['id']))) {
            $aTarget = $this->_oModule->_oDb->getContentInfoByProfileId($aRequest['parent_pid']);
            $sName = $oLinks->canReview($aTarget) ? bx_process_output($aTarget['space_name']) : _t('_bx_spaces_parent_unknown');
            $sPending = $this->linkForm($oLinks->token(), $aRequest, ['cancel'], [], _t('_bx_spaces_parent_requested', $sName));
        }
        $sParent = '';
        if ($iParent && $oLinks->canReview($this->_oModule->_oDb->getContentInfoByProfileId($iParent)))
            $sParent = $this->getBrowseQuick([$iParent], $aParams['template'] ?? 'unit_wo_cover');
        if (!$sParent && !$sPending)
            return false;
        return $this->parseHtmlByName('entry-parent.html', ['content' => $sPending . $sParent]);
    }

    public function entryRating($aData)
    {
        $CNF = &$this->getModule()->_oConfig->CNF;

        $sVotes = '';
        if(($oVotes = BxDolVote::getObjectInstance($CNF['OBJECT_VOTES_STARS'], $aData['id']))) {
            $sVotes = $oVotes->getElementBlock(['show_counter' => true, 'show_legend' => true]);
            if(!empty($sVotes))
                $sVotes = $this->parseHtmlByName('entry-rating.html', [
                    'content' => $sVotes,
                ]);
        }

        return $sVotes; 
    }

    protected function _getBrowsingFiltersContent($aParams)
    {
        $sModule = $this->_oConfig->getName();
        $sJsObject = $this->_oConfig->getJsObject('main');

        $sForm = $sModule . '_filters_' . $aParams['mode'];
        $aForm = [
            'form_attrs' => [
                'id' => $sForm,
                'name' => $sForm,
                'action' => ''
            ],
            'params' => [
                'db' => [
                    'table' => '',
                    'key' => '',
                    'uri' => '',
                    'uri_title' => '',
                    'submit_name' => ''
                ],
                'browse' => $aParams,
                'module' => $sModule,
                'object' => $sModule . '_filters',
                'display' => $sModule . '_filters_apply',
                'view_mode' => 0,
            ],
            'inputs' => [
                'controls' => [
                    'name' => 'controls',
                    'type' => 'input_set',
                    [
                        'name' => 'apply',
                        'type' => 'button',
                        'value' => _t('_bx_spaces_form_filters_input_do_apply'),
                        'attrs' => ['onclick' => $sJsObject . '.applyBrowsingFilter(this, ' . json_encode($aParams) . ')']
                    ], [
                        'name' => 'cancel',
                        'type' => 'button',
                        'value' => _t('_Cancel'),
                        'attrs' => [
                            'class' => 'bx-def-margin-sec-left',
                            'onclick' => "$('.bx-popup-applied:visible').dolPopupHide()"
                        ]
                    ],
                    
                ],
                
            ]
        ];

        $oForm = new BxTemplFormView($aForm);
        if($this->_bIsApi) 
            return [
                'name' => $oForm->getName(), 
                'data' => $oForm->getCodeAPI()
            ];

        $sIncludes = '';
        $sIncludes .= $this->addCss(['filters.css'], true);

        return $sIncludes . $oForm->getCode(true);
    }

    private function getBrowseQuick($aProfiles, $sTemplate = 'unit_wo_cover', $sToken = '', $iParent = 0)
    {
        $sRv = '';
        foreach ($aProfiles as $iProfileId) {
            $oProfile = BxDolProfile::getInstance($iProfileId);
            if(!$oProfile)
                continue;
            $sUnit = $oProfile->getUnit(false, array('template' => $sTemplate));
            $sRv .= $sUnit;
            if ($sUnit && $sToken)
                $sRv .= $this->linkForm($sToken, ['child_id' => $oProfile->getContentId(), 'parent_pid' => $iParent, 'id' => 0], ['detach']);
        }
        return $sRv;
    }
}

/** @} */
