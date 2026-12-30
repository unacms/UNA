<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

class BxTasksFormEntryChecker extends BxDolFormChecker
{
    public function isTrackableField($aInput)
    {
        return parent::isTrackableField($aInput) || in_array($aInput['name'], ['stickers', 'type']);
    }
}

/**
 * Create/Edit entry form
 */
class BxTasksFormEntry extends BxBaseModTextFormEntry
{
    protected $_iContextId;

    protected $_sGhostTemplateCover = 'form_ghost_template_cover.html';

    protected $_aProperties;

    protected $_aStickerColors = [];

    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_tasks';

        $aInfo['params'] ??= [];
        $aInfo['params']['checker'] = 'BxTasksFormEntryChecker';

        parent::__construct($aInfo, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_aProperties = $this->_oModule->_oConfig->getProperties();
        if($this->_bIsApi)
            $this->_aProperties[] = $CNF['FIELD_INITIAL_MEMBERS'];

        if(($sKf = $CNF['FIELD_ALLOW_VIEW_TO'] ?? false) && isset($this->aInputs[$sKf])) {
            if(!$this->_bIsApi) {
                $this->aInputs[$sKf]['attrs'] ??= [];
                $this->aInputs[$sKf]['attrs']['onchange'] = $this->_oModule->_oConfig->getJsObject('tasks') . '.changeAlloViewTo(this);';
            }
            else
                $this->aInputs[$sKf]['request_url_change'] = $this->MODULE . '/process_task_form&params[]=';
        }
    }

    public function setContextId($iContextId)
    {
        if($this->_iContextId == $iContextId)
            return;

        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_iContextId = $iContextId;

        if(($sKf = 'FIELD_ALLOW_VIEW_TO') && isset($CNF[$sKf]) && isset($this->aInputs[$CNF[$sKf]]))
            $this->aInputs[$CNF[$sKf]] = array_merge($this->aInputs[$CNF[$sKf]], [
                'type' => 'hidden',
                'value' => -$iContextId
            ]);

        if(($sKf = 'FIELD_TASKLIST') && isset($CNF[$sKf]) && isset($this->aInputs[$CNF[$sKf]])) {
            $aLists = [['id' => 0, 'title' => _t('_bx_tasks_txt_list_inbox')]];
            if(($aListsAdd = $this->_oModule->_oDb->getLists($this->_iContextId)) && is_array($aListsAdd))
                $aLists = array_merge($aLists, $aListsAdd);

            foreach($aLists as $aList)
                $this->aInputs[$CNF[$sKf]]['values'][$aList['id']] = $aList['title'];
        }

        if(($sKf = 'FIELD_TYPE') && isset($CNF[$sKf]) && isset($this->aInputs[$CNF[$sKf]])) {
            $aItems = $this->_oModule->_oDb->getPreValues([
                'sample' => 'context_list', 
                'context_id' => $this->_iContextId, 
                'list' => 'type',
                'active' => 1
            ]);

            if($aItems && is_array($aItems)) {
                $this->aInputs[$CNF[$sKf]]['values'] = [
                    '' => _t('_sys_please_select')
                ];

                foreach($aItems as $aItem)
                    $this->aInputs[$CNF[$sKf]]['values'][$aItem['value']] = $aItem['title'];
            }
        }

        if(($sKf = 'FIELD_STICKERS') && isset($CNF[$sKf]) && isset($this->aInputs[$CNF[$sKf]])) {
            $aItems = $this->_oModule->_oDb->getPreValues([
                'sample' => 'context_list', 
                'context_id' => $this->_iContextId, 
                'list' => 'sticker'
            ]);

            if($aItems && is_array($aItems)) {
                $this->aInputs[$CNF[$sKf]]['values'] = [];
                $this->_aStickerColors = [];

                foreach($aItems as $aItem) {
                    $this->aInputs[$CNF[$sKf]]['values'][$aItem['value']] = $aItem['title'];
                    if(!empty($aItem['color']))
                        $this->_aStickerColors[$aItem['value']] = $aItem['color'];
                }
            }
        }
    }

    public function genViewRowValue(&$aInput)
    {
        $sValue = parent::genViewRowValue($aInput);
        if($this->_oModule->isAllowManage($this->_iContentId) && !empty($aInput['name']) && in_array($aInput['name'], $this->_aProperties))
            $sValue = $this->_oModule->_oTemplate->parseLink('javascript:void(0)', $sValue ?: _t('_bx_tasks_txt_set'), [
                'onclick' => 'javascript:' . $this->_oModule->_oConfig->getJsObject('tasks') . '.processTaskEdit' . bx_gen_method_name($aInput['name']) . '(' . $this->_iContentId . ', this)'
            ]);

        return $sValue;
    }

    protected function genCustomViewRowValueTasksList(&$aInput)
    {
        if(!isset($aInput['value']))
            return null;

        return isset($aInput['value']) && isset($aInput['values'][$aInput['value']]) ? $aInput['values'][$aInput['value']] : null;
    }

    public function getCode($bDynamicMode = false)
    {
        $this->_replaceMarkersInControls('controls_edit');

        $sResult = parent::getCode($bDynamicMode);
        $sInclude = $this->_oModule->_oTemplate->addJs(array('tasks.js'), $bDynamicMode);
        $sResult .= ($bDynamicMode ? $sInclude : '') . $this->_oModule->_oTemplate->getJsCodeView('tasks');
    	return $sResult;
    }

    public function getCodeAPI()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aResult = parent::getCodeAPI();

        $aResult['params'] ??= [];
        if(($sK = 'view_mode') && isset($this->aParams[$sK]) && $this->aParams[$sK]) {
            $aResult['params']['request_url'] = $this->MODULE . '/set_property/&params[]=' . $this->_iContentId . '&params[]=';
            $aResult['params']['context_id'] = (int)$this->_iContextId;
            foreach($aResult['inputs'] as $aInput)
                if(($sName = $aInput['name'] ?? false) && (in_array($sName, $this->_aProperties) || $sName == ($CNF['FIELD_STICKERS'] ?? '')))
                    $aResult['inputs'][$sName]['editable'] = true;

            // labels' colours (value => colour), as the site draws them
            if(($sKs = $CNF['FIELD_STICKERS'] ?? false) && isset($aResult['inputs'][$sKs]))
                $aResult['inputs'][$sKs]['colors'] = $this->_aStickerColors ?: new stdClass();
        }

        return $aResult;
    }
    
    public function initChecker ($aValues = array (), $aSpecificValues = array())
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $bValues = $aValues && !empty($aValues['id']);

        $aContentInfo = $bValues ? $this->_oModule->_oDb->getContentInfoById($aValues['id']) : false;
        if(!empty($aContentInfo) && is_array($aContentInfo))
            $this->setContextId(abs($aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']]));

        if($this->aParams['display'] == $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT'] && isset($CNF['FIELD_PUBLISHED']) && isset($this->aInputs[$CNF['FIELD_PUBLISHED']]))
            if($bValues && in_array($aValues[$CNF['FIELD_STATUS']], array('active', 'hidden')))
                unset($this->aInputs[$CNF['FIELD_PUBLISHED']]);

        if(($sKey = 'FIELD_COVER') && isset($CNF[$sKey], $this->aInputs[$CNF[$sKey]])) {
            if($bValues)
                $this->aInputs[$CNF['FIELD_COVER']]['content_id'] = $aValues['id'];

            $this->aInputs[$CNF['FIELD_COVER']]['ghost_template'] = $this->_oModule->_oTemplate->parseHtmlByName($this->_sGhostTemplateCover, $this->_getCoverGhostTmplVars($aContentInfo));
        }

        if(($sKey = 'FIELD_INITIAL_MEMBERS') && isset($CNF[$sKey], $this->aInputs[$CNF[$sKey]])) {
            if($bValues)
                $this->aInputs[$CNF[$sKey]]['value'] = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTION'])->getConnectedInitiators($aValues['id']);
            else
                $this->aInputs[$CNF[$sKey]]['value'] = [bx_get_logged_profile_id()];
        }

        parent::initChecker ($aValues, $aSpecificValues);

        if($this->isViewMode() && $this->aParams['display'] == $CNF['OBJECT_FORM_ENTRY_DISPLAY_VIEW'] && $aContentInfo)
            $this->_addBoardInputs($aContentInfo);
    }

    /**
     * The assistant that added the task, who works on it now and until when (a claim), the question it waits for an answer to, and the open tasks it waits for: rows of
     * the view only, on the site and in the apps, while there is something to show.
     */
    protected function _addBoardInputs($aContentInfo)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        // one form object serves every task of a request: the rows of the one before go
        unset($this->aInputs[$CNF['FIELD_CLAIMED_BY']], $this->aInputs[$CNF['FIELD_LEASE_UNTIL']], $this->aInputs[$CNF['FIELD_QUESTION']], $this->aInputs['depends_on'], $this->aInputs['agent']);

        if(($aAgent = BxDolAgentMark::get($CNF['TABLE_ENTRIES'], $aContentInfo[$CNF['FIELD_ID']])) !== null)
            $this->aInputs['agent'] = [
                'type' => 'value',
                'name' => 'agent',
                'caption' => _t('_bx_tasks_form_entry_input_agent'),
                'value' => $aAgent['name'],
            ];

        if((int)$aContentInfo[$CNF['FIELD_COMPLETED']])
            return;

        $iUntil = (int)($aContentInfo[$CNF['FIELD_LEASE_UNTIL']] ?? 0);
        $iHolder = (int)($aContentInfo[$CNF['FIELD_CLAIMED_BY']] ?? 0);
        if($iHolder && $iUntil >= time() && (int)$aContentInfo[$CNF['FIELD_STATE']] == BX_TASKS_STATE_IN_PROGRESS && ($oHolder = BxDolProfile::getInstance($iHolder)) !== false) {
            $aAgent = BxDolAgentMark::get($CNF['MARK_CLAIM'], $aContentInfo[$CNF['FIELD_ID']]);
            $sAgent = $aAgent !== null ? ' · ' . $aAgent['name'] : '';
            $this->aInputs[$CNF['FIELD_CLAIMED_BY']] = [
                'type' => 'value',
                'name' => $CNF['FIELD_CLAIMED_BY'],
                'caption' => _t('_bx_tasks_form_entry_input_claimed_by'),
                'value' => $oHolder->getDisplayName() . $sAgent,
                'profile_id' => $iHolder,
                'agent' => $sAgent,
            ];
            $this->aInputs[$CNF['FIELD_LEASE_UNTIL']] = [
                'type' => 'datetime',
                'name' => $CNF['FIELD_LEASE_UNTIL'],
                'caption' => _t('_bx_tasks_form_entry_input_lease_until'),
                'value' => $iUntil,
            ];
        }

        if(($aQuestion = $this->_oModule->getQuestion($aContentInfo)) !== false)
            $this->aInputs[$CNF['FIELD_QUESTION']] = [
                'type' => 'value',
                'name' => $CNF['FIELD_QUESTION'],
                'caption' => _t('_bx_tasks_form_entry_input_question'),
                'value' => mb_strimwidth(trim(html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div)\b[^>]*>/i', ' ', (string)$aQuestion['cmt_text'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 300, '…'),
            ];

        if(($aTasks = $this->_oModule->_oDb->getOpenDependencies($aContentInfo[$CNF['FIELD_ID']]))) {
            $this->_oModule->primeIdentifiers($aTasks);

            $aItems = [];
            foreach($aTasks as $aTask)
                $aItems[(int)$aTask[$CNF['FIELD_ID']]] = $this->_oModule->getIdentifier($aTask) ?: '#' . (int)$aTask[$CNF['FIELD_ID']];

            $this->aInputs['depends_on'] = [
                'type' => 'value',
                'name' => 'depends_on',
                'caption' => _t('_bx_tasks_form_entry_input_depends_on'),
                'value' => implode(', ', $aItems),
                'tasks' => $aItems,
            ];
        }
    }

    protected function genCustomViewRowValueClaimedBy(&$aInput)
    {
        $oHolder = BxDolProfile::getInstance((int)$aInput['profile_id']);

        return $oHolder ? $this->_oModule->_oTemplate->parseLink($oHolder->getUrl(), bx_process_output($oHolder->getDisplayName())) . bx_process_output($aInput['agent'] ?? '') : null;
    }

    protected function genCustomViewRowValueAgent(&$aInput)
    {
        return bx_process_output($aInput['value']);
    }

    protected function genCustomViewRowValueQuestion(&$aInput)
    {
        return bx_process_output($aInput['value']);
    }

    protected function genCustomViewRowValueDependsOn(&$aInput)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aLinks = [];
        foreach($aInput['tasks'] as $iId => $sIdentifier)
            $aLinks[] = $this->_oModule->_oTemplate->parseLink(bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $iId)), bx_process_output($sIdentifier));

        return implode(', ', $aLinks);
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

        if(empty($aValsToAdd[$CNF['FIELD_PUBLISHED']])) {
            $iPublished = 0;
            if(isset($this->aInputs[$CNF['FIELD_PUBLISHED']]))
                $iPublished = $this->getCleanValue($CNF['FIELD_PUBLISHED']);
                
             if(empty($iPublished))
                 $iPublished = time();

             $aValsToAdd[$CNF['FIELD_PUBLISHED']] = $iPublished;
        }

        $aValsToAdd[$CNF['FIELD_STATUS']] = $aValsToAdd[$CNF['FIELD_PUBLISHED']] > $aValsToAdd[$CNF['FIELD_ADDED']] ? 'awaiting' : 'active';

        $iContentId = parent::insert ($aValsToAdd, $isIgnore);
        if(!empty($iContentId)) {
            // every way a task is added comes here: the site's forms, API v2, the import
            $this->_oModule->assignNumber($iContentId);

            BxDolAgentMark::add($CNF['TABLE_ENTRIES'], $iContentId, $aValsToAdd[$CNF['FIELD_AUTHOR']] ?? bx_get_logged_profile_id());

            $this->processFiles($CNF['FIELD_COVER'], $iContentId, true);

            if(isset($this->aInputs['initial_members']))
                $this->_oModule->setAssignments($iContentId, $this->aInputs['initial_members']['value']);
        }
        return $iContentId;
    }

    public function update ($iContentId, $aValsToAdd = array(), &$aTrackTextFieldsChanges = null)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(empty($aValsToAdd[$CNF['FIELD_PUBLISHED']]) && isset($this->aInputs[$CNF['FIELD_PUBLISHED']])) {
            $iPublished = $this->getCleanValue($CNF['FIELD_PUBLISHED']);
            if(empty($iPublished))
                $iPublished = time();

            $aValsToAdd[$CNF['FIELD_PUBLISHED']] = $iPublished;
        }

        if(isset($this->aInputs['initial_members'])) {
            $this->_oModule->setAssignments($iContentId, $this->aInputs['initial_members']['value']);
        }

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);
        $aValsToAdd[$CNF['FIELD_ALLOW_VIEW_TO']] = $aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']];

        $iResult = parent::update ($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
        $this->processFiles($CNF['FIELD_COVER'], $iContentId, false);   
        return $iResult;
    }

    public function delete ($iContentId, $aContentInfo = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(($sKey = 'OBJECT_REPORTS_TIME') && !empty($CNF[$sKey]) && ($o = BxDolReport::getObjectInstance($CNF[$sKey], $iContentId)))
            $o->onObjectDelete();

        $this->_oModule->_oDb->deleteTimer(['content_id' => $iContentId]);

        return parent::delete($iContentId, $aContentInfo);
    }

    protected function genCustomViewRowValueStickers (&$aInput)
    {
        if(empty($aInput['value']) || !is_array($aInput['value']))
            return null;

        $aStickers = $this->_oModule->getStickers($aInput['value'], $this->_iContextId);
        if(!$aStickers)
            return null;

        return $this->_oModule->_oTemplate->getStickers($aStickers);
    }

    protected function genCustomViewRowValueGhIssueUrl(&$aInput)
    {
        return $aInput['value'] ? bx_linkify(bx_process_output($aInput['value'])) : null;
    }

    protected function _getCoverGhostTmplVars($aContentInfo = [])
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

    	return array (
            'name' => $this->aInputs[$CNF['FIELD_COVER']]['name'],
            'content_id' => $this->aInputs[$CNF['FIELD_COVER']]['content_id'],
            'editor_id' => isset($CNF['FIELD_TEXT_ID']) ? $CNF['FIELD_TEXT_ID'] : '',
            'thumb_id' => isset($CNF['FIELD_THUMB']) && isset($aContentInfo[$CNF['FIELD_THUMB']]) ? $aContentInfo[$CNF['FIELD_THUMB']] : 0,
            'name_thumb' => isset($CNF['FIELD_THUMB']) ? $CNF['FIELD_THUMB'] : ''
        );
    }

    protected function _getPhotoGhostTmplVars($aContentInfo = array())
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

    	return [
            'name' => $this->aInputs[$CNF['FIELD_PHOTO']]['name'],
            'content_id' => (int)$this->aInputs[$CNF['FIELD_PHOTO']]['content_id'],
            'editor_id' => isset($CNF['FIELD_TEXT_ID']) ? $CNF['FIELD_TEXT_ID'] : '',
            'bx_if:set_thumb' => [
                'condition' => false,
                'content' => []
            ]
    	];
    }

    protected function genCustomInputInitialMembers ($aInput)
    {
        if($this->_bIsApi) {
            $aInput['ajax_get_suggestions'] = $this->MODULE . '/get_initial_members&params[]=' . $this->_iContextId . '&params[]=';

            $aInput['value_data'] = [];
            foreach($aInput['value'] as $iProfileId)
                $aInput['value_data'][] = BxDolProfile::getData($iProfileId);
        }
        else
            $aInput['ajax_get_suggestions'] = BX_DOL_URL_ROOT . "modules/?r=" . $this->_oModule->_oConfig->getUri() . "/ajax_get_initial_members/" . $this->_iContextId;

        return $this->genCustomInputUsernamesSuggestions($aInput);
    }

    protected function genCustomViewRowValueInitialMembers ($aInput)
    {
        if(empty($aInput['value']) || !is_array($aInput['value']))
            return null;

        return $this->_oModule->_oTemplate->entryAssignments($aInput['value'], [
            'unit_name' => 'unit_wo_info',
            'unit_size' => 'icon'
        ]);
    }
}

/** @} */
