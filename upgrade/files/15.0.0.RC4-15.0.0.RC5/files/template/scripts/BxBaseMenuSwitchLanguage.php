<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Site main menu representation.
 */
class BxBaseMenuSwitchLanguage extends BxTemplMenu
{
    protected $_sType;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);

        $this->_sType = str_replace('sys_switch_language_', '', $this->_sObject);
    }

    public function getMenuItems ()
    {
        $this->loadData();

        $aItems = parent::getMenuItems();

        // The language in use, for screen readers too.
        foreach($aItems as $iKey => $aItem)
            if(isset($aItem['class_add']) && strpos($aItem['class_add'], 'bx-menu-tab-active') !== false)
                $aItems[$iKey]['attrs'] = (isset($aItem['attrs']) ? $aItem['attrs'] : '') . ' aria-current="true"';

        return $aItems;
    }

    protected function loadData()
    {
        $aLanguages = BxDolLanguagesQuery::getInstance()->getSwitcherLanguages();
        if(count($aLanguages) < 2)
            return;

        $oLanguages = BxDolLanguages::getInstance();
        $bSystem = $this->_sType == 'popup' && !isLogged() && !bx_is_api();
        $sLanguage = $oLanguages->getCurrentLangName();
        $this->setSelected('', 'lang-' . ($bSystem && !isset($aLanguages[$_COOKIE['lang'] ?? '']) ? 'auto' : $sLanguage));

        list($sPageLink, $aPageParams) = $this->{'getBaseUrl' . bx_gen_method_name($this->_sType)}();

        $oPermalink = BxDolPermalinks::getInstance();
        $sMethod = 'getItemTitle' . bx_gen_method_name($this->_sType);

        $aTitles = [];
        if($bSystem)
            $aTitles['auto'] = _t('_sys_menu_item_title_switch_language_auto', mb_strtoupper($oLanguages->getSystemLangName()));

        foreach($aLanguages as $sName => $aLanguage) {
            $sTitle = getParam($aLanguage['module'] . '_switcher_title');
            // Keep Studio overrides. Stock titles use the language pack's own name.
            if($bSystem && (!$sTitle || $sTitle === $aLanguage['Title']))
                $sTitle = $aLanguage['native_title'];
            $aTitles[$sName] = $sTitle ?: $aLanguage['Title'];
        }

        $aItems = array();
        foreach($aTitles as $sName => $sLang) {
            $aPageParams['lang'] = $sName;

            $aItems[] = array(
                'id' => $sName,
                'name' => 'lang-' . $sName,
                'class' => '',
                'title' => $this->$sMethod($sName, $sLang),
                'target' => '_self',
                'icon' => $this->_sType == 'popup' ? ($sName === 'auto' ? 'languages' : $this->getLanguageGlyph($sName)) : '',
                'link' => bx_html_attribute($oPermalink->permalink(bx_append_url_params($sPageLink, $aPageParams))),
                'onclick' => ''
            );
        }

        $this->_aObject['menu_items'] = $aItems;
    }

    protected function getBaseUrlPopup()
    {
        return bx_get_base_url_popup();
    }

    protected function getBaseUrlInline()
    {
        return bx_get_base_url_inline();
    }

    protected function getItemTitlePopup($sName, $sTitle)
    {
        // A language with a glyph shows it as the row's icon (above), as NEO's switcher does; others keep the flag.
        return $this->_oTemplate->parseHtmlByName('menu_switch_language_title.html', [
            'icon' => $sName === 'auto' || $this->getLanguageGlyph($sName) ? '' : genFlag($sName),
            'title' => htmlspecialchars($sTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        ]);
    }

    /**
     * The language's code drawn as a glyph ("EN", "RU"), an inline SVG from xymbols
     * (https://github.com/componext/xymbols, the glyphs NEO's language switcher uses), or '' when xymbols has none.
     * Region and script subtags are dropped (pt-BR is "PT"), and Norwegian Bokmål and Nynorsk are "NO".
     */
    protected function getLanguageGlyph($sName)
    {
        static $aCache = [];

        $sCode = strtolower(preg_replace('/[-_].*$/', '', $sName));
        if(in_array($sCode, ['nb', 'nn'])) {
            $sCode = 'no';
        }
        if(!preg_match('/^[a-z]{2,3}$/', $sCode)) {
            return '';
        }

        if(!isset($aCache[$sCode])) {
            $sPath = BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'xymbols/locales/' . $sCode . '.svg';
            $sSvg = file_exists($sPath) ? file_get_contents($sPath) : false;
            $aCache[$sCode] = $sSvg !== false ? trim($sSvg) : '';
        }

        return $aCache[$sCode];
    }

    protected function getItemTitleInline($sName, $sTitle)
    {
        return $this->_oTemplate->parseHtmlByName('menu_switch_language_title.html', [
            'icon' => genFlag($sName),
            'title' => ''
        ]);
    }
}

/** @} */
