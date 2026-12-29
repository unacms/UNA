<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

class BxBaseSearch extends BxDolSearch
{
    protected $_oTemplate;

    protected $_sIdForm = 'sys_search_form';
    protected $_sIdResults = 'sys_search_results';
    protected $_sIdLoading;
    protected $_sSuffixLiveSearch = '_quick';
    protected $_sClassResults = '';

    protected $_iSearchLenth;
    protected $_sSearchFunctionParams;

    public function __construct($aChoice, $oTemplate)
    {
        if (!is_array($aChoice) && $aChoice != '')
            $aChoice = array($aChoice);
        parent::__construct($aChoice);

        $this->_oTemplate = $oTemplate ? $oTemplate : BxDolTemplate::getInstance();

        $this->_sIdLoading = $this->_sIdForm;

        $this->_iSearchLenth = (int)getParam('sys_live_search_limit');
        $this->_sSearchFunctionParams = "%d, '%s', '%s', '%s', %d, %d";
    }

    public function setLiveSearch($bLiveSearch)
    {
        parent::setLiveSearch($bLiveSearch);

        if($this->_bLiveSearch) {
            $this->_sIdForm .= $this->_sSuffixLiveSearch;
            $this->_sIdResults .= $this->_sSuffixLiveSearch;
            $this->_sIdLoading = $this->_sIdResults;
        }
    }

    /**
     * Ids of their own for one more search form on the page (the header's search popup next to the sidebar's
     * search): the live search writes its results into the first element with the results id. Call it after
     * setLiveSearch. The results keep their class.
     */
    public function setIdSuffix($sSuffix)
    {
        if(!$this->_sClassResults)
            $this->_sClassResults = str_replace('_', '-', $this->_sIdResults);

        $aIds = [
            $this->_sIdForm => $this->_sIdForm . $sSuffix,
            $this->_sIdResults => $this->_sIdResults . $sSuffix,
        ];
        $this->_sIdLoading = $aIds[$this->_sIdLoading] ?? $this->_sIdLoading;
        $this->_sIdForm = $aIds[$this->_sIdForm];
        $this->_sIdResults = $aIds[$this->_sIdResults];
    }

    public function getForm($iDesignBoxTemplate = BX_DB_PADDING_DEF, $sTitle = false, $bOnlyForm = false)
    {
        if ($this->_sMetaType || $this->_sCategoryObject)
            return '';

        if (false === $sTitle)
            $sTitle = _t( "_Search");

        $aSection = '';
        if (bx_get('type'))
            $aSection = bx_process_input(bx_get('type'));
        else if (bx_get('section'))
            $aSection = bx_process_input(bx_get('section'));

        $aForm = $this->_getForm([
            'section' => $aSection,
            'keyword' => bx_get('keyword') ? bx_process_input(bx_get('keyword')) : ''
        ]);

        $oForm = new BxTemplFormView($aForm);
        $sForm = $oForm->getCode();

        if (!$this->_bLiveSearch) {
            $o = new BxTemplPaginate(array());
            $o->addCssJs();
        }
        if ($bOnlyForm)
            return $sForm;

        return $this->_oTemplate->parseHtmlByName('designbox_container.html', array(
            'class_add' => '',
            'bx_if:show_html_id' => array(
                'condition' => false,
                'content' => array(),
            ),
            'content' => DesignBoxContent($sTitle, $sForm, $iDesignBoxTemplate)
        ));
    }

    public function getResultsContainer($sCode = '')
    {
        return $this->_oTemplate->parseHtmlByName('search_result.html', [
            'html_id' => $this->_sIdResults,
            'class' => $this->_sClassResults ? $this->_sClassResults : str_replace('_', '-', $this->_sIdResults),
            'content' => $sCode
        ]);
    }

    /** The page and its AJAX endpoint use the same search scope. Preserve custom search hooks. */
    public static function fromKeywordRequest($sClass)
    {
        $mixedSections = bx_get('section');
        $bClassic = in_array($sClass, ['BxTemplSearch', 'BxElsSearch'], true);
        if($bClassic && is_string($mixedSections) && $mixedSections !== '')
            $mixedSections = [$mixedSections];

        $oSearch = new $sClass($mixedSections);
        $oSearch->setLiveSearch(bx_get('live_search') ? 1 : 0);
        $oSearch->setMetaType(bx_process_input(bx_get('type')));
        $oSearch->setCategoryObject(bx_process_input(bx_get('cat')));

        if($bClassic && !bx_get('type') && !bx_get('cat') && filter_var(bx_get('comments'), FILTER_VALIDATE_BOOLEAN))
            $oSearch->includeComments();

        return $oSearch;
    }

    /** Elasticsearch and standard search have different section catalogues. */
    protected function commentParents()
    {
        $aParents = [];
        foreach(BxDolContentInfo::getSystems() as $sName => $aInfo) {
            $sParent = $aInfo['alert_unit'];
            if($sParent === $sName || $aInfo['class_name'] !== 'BxDolContentInfoCmts')
                continue;
            if(!empty($this->aClasses[$sParent]['GlobalSearch']) && !empty($this->aClasses[$sName]['GlobalSearch']))
                $aParents[$sName] = $sParent;
        }
        return $aParents;
    }

    public function includeComments()
    {
        if(count($this->aChoice) !== 1)
            return;

        $sSection = array_key_first($this->aChoice);
        foreach($this->commentParents() as $sComment => $sParent)
            if($sParent === $sSection)
                $this->aChoice[$sComment] = $this->aClasses[$sComment];
    }

    protected function _getForm($aValues = array())
    {
        $aParents = !$this->_bLiveSearch && !$this->_sMetaType && !$this->_sCategoryObject ? $this->commentParents() : [];
        $aTitles = $this->getKeyTitlesPairs();
        $sSection = is_array($aValues['section']) ? reset($aValues['section']) : $aValues['section'];
        // A bookmarked comments-only section must still be selected on the classic form.
        foreach($aParents as $sComment => $sParent)
            if($sComment !== $sSection && isset($aTitles[$sParent]))
                unset($aTitles[$sComment]);

        $aForm = array(
            'form_attrs' => array(
               'id' => $this->_sIdForm,
               'action' => BX_DOL_URL_ROOT . 'searchKeyword.php',
               'method' => 'get', // the results page has the keyword in its address, so it can be shared and bookmarked
            ),
            'params' => array(
                'csrf' => array(
                    'disable' => true,
                ),
            ),
            'inputs' => array(
                'live_search' => array(
                    'type' => 'hidden',
                    'name' => 'live_search',
                    'value' => $this->_bLiveSearch ? 1 : 0,
                ),
                'section' => array(
                    'type' => 'select',
                    'name' => 'section',
                    'caption' => _t('_Section'),
                    'values' => array_merge(array('' => _t('_search_in_all_section')), $aTitles),
                    'value' => $sSection,
                ),
                'keyword' => array(
                    'type' => 'text',
                    'name' => 'keyword',
                    'caption' => _t('_Keyword'),
                    'value' => $aValues['keyword'],
                ),
            )
        );

        if($aParents) {
            $aForm['inputs']['section']['attrs'] = [
                'data-comment-sections' => implode(' ', array_unique($aParents)),
                'onchange' => 'bx_search_comments(this)',
            ];
            $aForm['inputs']['comments'] = [
                'type' => 'checkbox', 'name' => 'comments', 'value' => 1,
                'caption' => _t('_sys_search_chip_comments'),
                'checked' => filter_var(bx_get('comments'), FILTER_VALIDATE_BOOLEAN),
                'tr_attrs' => in_array($sSection, $aParents, true) ? [] : ['hidden' => 'hidden'],
            ];
        }

        $aForm['inputs']['search'] = ['type' => 'submit', 'name' => 'search', 'value' => _t('_Search')];

        if ($this->_bLiveSearch) {
            $sJsParams = sprintf($this->_sSearchFunctionParams, $this->_iSearchLenth, '#' . $this->_sIdForm, '#' . $this->_sIdResults, '#' . $this->_sIdLoading, $this->_bLiveSearch, (int)getParam('sys_search_keyword_min_len'));

            unset($aForm['inputs']['section']);
            unset($aForm['inputs']['search']);
            unset($aForm['inputs']['keyword']['caption']);
            $aForm['inputs']['keyword']['area_label'] = '_Search'; // the caption is dropped for the live variant, so name the field explicitly
            $aForm['inputs']['keyword']['attrs']['placeholder'] = _t('_sys_search_placeholder');
            $aForm['inputs']['keyword']['attrs']['onkeydown'] = "return bx_search_on_type(event, $sJsParams);";
            $aForm['inputs']['keyword']['attrs']['onpaste'] = $aForm['inputs']['keyword']['attrs']['onkeydown'];
        }
        
        /**
         * @hooks
         * @hookdef hook-search-get_form 'search', 'get_form' - hook in create search form 
         * - $unit_name - equals `search`
         * - $action - equals `get_form` 
         * - $object_id - not used 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `object` - [object] current search object
         *      - `override_result` - [array] by ref, form arrray defenition, can be overridden in hook processing
         * @hook @ref hook-search-get_form
         */
        bx_alert('search', 'get_form', 0, 0, array('object' => $this, 'override_result' => &$aForm));

        return $aForm;
    }
            
    protected function getKeyTitlesPairs ()
    {
        $a = array();
        foreach ($this->aClasses as $sKey => $r)
            if ($this->_sMetaType || $r['GlobalSearch'])
                $a[$sKey] = _t($r['title']);
        return $a;
    }
}

/** @} */
