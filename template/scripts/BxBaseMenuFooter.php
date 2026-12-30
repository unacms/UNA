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
class BxBaseMenuFooter extends BxTemplMenu
{
    /**
     * Ids of the menus the footer's Theme, Sounds and Accessibility items open.
     */
    public const POPUP_COLOR_SCHEME = 'bx-menu-footer-color-scheme';
    public const POPUP_SOUNDS = 'bx-menu-footer-sounds';
    public const POPUP_ACCESSIBILITY = 'bx-menu-footer-accessibility';
    public const POPUP_INPLACE_EDIT = 'bx-menu-footer-inplace-edit';

    /**
     * The footer's tools. From desktop width they sit on the right, links and text on the left, as in the apps'
     * footer; on smaller screens everything is centred and wraps.
     */
    public const TOOLS = ['switch_language', 'switch_template', 'color_scheme', 'sounds', 'accessibility', 'edit_mode', 'powered_by'];

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);
    }

    public function getCode ()
    {
        return parent::getCode() . $this->getSwitcherPopups() . getVersionComment();
    }

    /**
     * Compact footer markup without switcher popups or version comment, safe to embed inside
     * the account dropdown without duplicating #bx-menu-footer or switcher popup DOM IDs.
     */
    public function getCodeCompact ()
    {
        $sCode = parent::getCode();
        if($sCode)
            $sCode = preg_replace('/\s+id="bx-menu-footer"/', '', $sCode, 1);

        return $sCode;
    }

    /**
     * The menus of the Theme, Sounds and Accessibility items, for the items the footer shows. They are outside the
     * menu's cache, and the visitor's own choice is marked by script: bx_sound_mark_switches, bx_a11y_mark_switches
     * and the template's colour scheme code.
     */
    public function getSwitcherPopups()
    {
        $sResult = '';

        if($this->_isItemShown('color_scheme'))
            $sResult .= BxTemplFunctions::getInstance()->getColorSchemeMenu(self::POPUP_COLOR_SCHEME);

        if($this->_isItemShown('sounds'))
            $sResult .= $this->getSoundsMenu();

        if($this->_isItemShown('accessibility')) {
            $sResult .= BxTemplFunctions::getInstance()->getAccessibilityMenu(self::POPUP_ACCESSIBILITY, $this->getButtonStyle());
        }

        if($this->_isItemShown('edit_mode'))
            $sResult .= $this->getInplaceEditMenu();

        return $sResult;
    }

    /**
     * The operator's edit mode, on or off, as the Sounds menu: the page's script (BxDolPageInplaceEdit.js) keeps the
     * choice and marks it.
     */
    public function getInplaceEditMenu()
    {
        $aItems = [];
        foreach(['on' => 'pencil', 'off' => 'pencil-off'] as $sMode => $sIcon)
            $aItems[] = [
                'id' => self::POPUP_INPLACE_EDIT . '-' . $sMode,
                'name' => 'inplace-edit-' . $sMode,
                'class' => '',
                'link' => 'javascript:void(0)',
                'onclick' => "if(window.oBxDolPageInplaceEdit) oBxDolPageInplaceEdit.setMode(" . ($sMode == 'on' ? 'true' : 'false') . "); $('#" . self::POPUP_INPLACE_EDIT . "').dolPopupHide();",
                'target' => '',
                'icon' => $sIcon,
                'title' => _t('_sys_page_inplace_edit_' . $sMode),
                'attrs_add' => 'data-bx-inplace-edit-option="' . $sMode . '"',
            ];

        $oMenu = new BxTemplMenu(['template' => 'menu_vertical.html', 'menu_id' => self::POPUP_INPLACE_EDIT . '-items', 'menu_items' => $aItems], $this->_oTemplate);

        return BxTemplFunctions::getInstance()->transBox(self::POPUP_INPLACE_EDIT, $oMenu->getCode(), true);
    }

    public function getSoundsMenu()
    {
        $aIcons = ['full' => 'volume-2', 'quiet' => 'volume-1', 'off' => 'volume-x'];

        $aItems = [];
        foreach(BxDolSounds::LEVELS as $sLevel)
            $aItems[] = [
                'id' => self::POPUP_SOUNDS . '-' . $sLevel,
                'name' => 'sounds-' . $sLevel,
                'class' => '',
                'link' => 'javascript:void(0)',
                'onclick' => "bx_sound_set_level('" . $sLevel . "'); $('#" . self::POPUP_SOUNDS . "').dolPopupHide();",
                'target' => '',
                'icon' => $aIcons[$sLevel],
                'title' => _t('_sys_txt_sounds_level_' . $sLevel),
                'attrs_add' => 'data-bx-sounds-option="' . $sLevel . '"',
            ];

        $oMenu = new BxTemplMenu(['template' => 'menu_vertical.html', 'menu_id' => self::POPUP_SOUNDS . '-items', 'menu_items' => $aItems], $this->_oTemplate);

        return BxTemplFunctions::getInstance()->transBox(self::POPUP_SOUNDS, $oMenu->getCode(), true);
    }

    /**
     * The copyright notice: "© 2026 Site." in full, "© 2026 Site" on phones. The owner is the site title; the full
     * form ends the name with its own full stop, so a title like "Acme Inc." doesn't get a second one.
     */
    public function getCopyright($bShort = false)
    {
        $sOwner = trim((string)getParam('site_title'));

        return $bShort ? _t('_sys_txt_copyright_short', date('Y'), $sOwner) : _t('_sys_txt_copyright_full', date('Y'), rtrim($sOwner, '.'));
    }

    /**
     * Two groups, as in the apps' footer: the links and text up to the first tool (bx-menu-footer-tools-start), and
     * the tools from it on. menu_footer.html draws each group as a list: from desktop width they sit at the two ends,
     * on smaller screens each wraps as a whole, onto its own centred line when they don't fit side by side.
     * The apps get the items as one list (getCodeAPI reads `bx_repeat:menu_items`).
     */
    protected function _getTemplateVars ()
    {
        $aVars = parent::_getTemplateVars();
        if($this->_bIsApi || empty($aVars['bx_repeat:menu_items'])) {
            return $aVars;
        }

        $aGroups = ['links' => [], 'tools' => []];
        $sGroup = 'links';
        foreach($aVars['bx_repeat:menu_items'] as $aItem) {
            if(strpos($aItem['class_add'] ?? '', 'bx-menu-footer-tools-start') !== false) {
                $sGroup = 'tools';
            }

            $aGroups[$sGroup][] = $aItem;
        }

        foreach($aGroups as $sGroup => $aItems) {
            // Each group is a separate list, with its own first row.
            if ($aItems) {
                $aItems[0]['bx_if:divider_before']['condition'] = false;
            }

            $aVars['bx_if:' . $sGroup] = [
                'condition' => !empty($aItems),
                'content' => ['bx_repeat:menu_' . $sGroup => $aItems],
            ];
        }

        return $aVars;
    }

    public function getMenuItems ()
    {
        $aItems = parent::getMenuItems();
        $bToolsStart = false;
        foreach($aItems as $iKey => $aItem) {
            switch($aItem['name']) {
                case 'switch_language':
                    // The site's code-and-label markup; the apps draw their own switcher from `languages` (_getMenuItemAPI).
                    if(!$this->_bIsApi)
                        $aItems[$iKey] = $this->_getLanguageItem($aItems[$iKey]);
                    break;

                case 'switch_template':
                    // The base menu already resolved Studio's Icon only setting, including the no-icon fallback.
                    if(!$this->_bIsApi && $aItem['bx_if:title']['condition']) {
                        $aTemplates = get_templates_array(true, true);
                        $sTemplateTitle = $aTemplates[$this->_oTemplate->getCode()] ?? '';
                        $sTitle = _t('_sys_menu_item_title_switch_template_mask', $aItem['title'], $sTemplateTitle);
                        $aItems[$iKey]['title'] = $sTitle;
                        $aItems[$iKey]['bx_if:title']['content']['title'] = $sTitle;
                    }

                    // Opens its menu at itself, as the language switcher (bx_menu_popup marks it expanded); in the
                    // account menu that menu stays open under it (bx_menu_popup_inline).
                    if(!$this->_bIsApi)
                        $aItems[$iKey]['attrs'] .= ' aria-haspopup="menu" aria-expanded="false"';
                    break;

                /**
                 * Icon only, as in the apps' footer: the icon shows the current choice and the menu (getSwitcherPopups)
                 * names each one. The item's system title names the button.
                 */
                case 'color_scheme':
                    if(!$this->_bIsApi)
                        $aItems[$iKey]['attrs'] .= ' aria-haspopup="menu" aria-expanded="false" data-bx-color-scheme-switch="1"';
                    break;

                case 'sounds':
                    if(!$this->_bIsApi)
                        $aItems[$iKey]['attrs'] .= ' aria-haspopup="menu" aria-expanded="false" data-bx-sounds-switch="1"';
                    break;

                // The apps draw their own switch (no `attrs` there).
                case 'edit_mode':
                    if(!$this->_bIsApi) {
                        $aItems[$iKey]['attrs'] .= ' aria-haspopup="menu" aria-expanded="false" data-bx-inplace-edit-switch="1"';
                    }
                    break;

                case 'accessibility':
                    $aItems[$iKey] = $this->_addAccessibilityAttrs($aItems[$iKey]);
                    break;

            }

            $aItems[$iKey] = $this->_addTooltip($aItems[$iKey]);

            // The page you're on: the footer keeps its link in the foreground colour, and screen readers hear it.
            if(isset($aItems[$iKey]['class_add']) && strpos($aItems[$iKey]['class_add'], 'bx-menu-tab-active') !== false)
                $aItems[$iKey]['attrs'] .= ' aria-current="page"';

            $aItems[$iKey] = $this->_addTitleAttrs($aItems[$iKey]);

            if(!$bToolsStart && in_array($aItem['name'], self::TOOLS)) {
                $aItems[$iKey]['class_add'] = ($aItems[$iKey]['class_add'] ?? '') . ' bx-menu-footer-tools-start';
                $bToolsStart = true;
            }

            $aItems[$iKey] = $this->_addTextOrLink($aItems[$iKey]);

            // The edit mode: the tools show something other than their titles, except the design switcher where its
            // mask shows the title as it is. The copyright notice is edited as its own string (BxBasePage::getInplaceTextTarget).
            $sClassAdd = str_replace([' bx-menu-item-inplace-info', ' bx-menu-item-inplace'], '', $aItems[$iKey]['class_add'] ?? '');
            if($aItem['name'] == 'copyright') {
                if($this->_isInplaceEdit())
                    $aItems[$iKey]['class_add'] = $sClassAdd . ' bx-menu-item-inplace';
            }
            else if(in_array($aItem['name'], self::TOOLS) && !($aItem['name'] == 'switch_template' && $aItems[$iKey]['title'] === $aItem['title']))
                $aItems[$iKey]['class_add'] = $sClassAdd;
        }

        return $aItems;
    }

    /**
     * As in the apps' footer: the language in use by its code ("EN"), named by the code and in full ("EN, Language: English");
     * its menu opens above it and marks the current one.
     */
    protected function _getLanguageItem ($a)
    {
        $sLanguage = BxDolLanguages::getInstance()->getCurrentLangName();
        $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
        $sLabel = _t('_sys_menu_item_title_switch_language_current', $aLanguages[$sLanguage] ?? $sLanguage);
        // The name starts with the code it shows, so speech users can say what they see (WCAG 2.5.3 Label in Name).
        $bShowCode = empty($a['icon_only']);
        $sName = $bShowCode ? mb_strtoupper($sLanguage) . ', ' . $sLabel : $sLabel;
        $sTitle = $this->_oTemplate->parseHtmlByName('menu_footer_language.html', [
            'code' => bx_process_output($sLanguage)
        ]);

        $a['title'] = $sTitle;
        $a['bx_if:title']['condition'] = $bShowCode;
        $a['bx_if:title']['content']['title'] = $sTitle;
        $a['title_attr'] = bx_html_attribute($sLabel);
        $a['attrs'] = preg_replace('/ (title|aria-label)="[^"]*"/', '', $a['attrs']) . ' aria-label="' . bx_html_attribute($sName) . '" aria-haspopup="menu" aria-expanded="false"';

        return $a;
    }

    /** Use the shared tooltip for the language code and icon controls in both footer locations. */
    protected function _addTooltip ($a)
    {
        if($this->_bIsApi)
            return $a;

        $bLanguage = $a['name'] == 'switch_language';
        $sTooltip = '';
        if($bLanguage || $a['name'] == 'powered_by' || !empty($a['icon_only']) || empty($a['bx_if:title']['condition'])) {
            $sTooltip = $bLanguage ? $a['title_attr'] : $this->_getMenuTitle($a);
            $a['attrs'] = preg_replace('/ title="[^"]*"/', '', $a['attrs'] ?? '');
        }

        $a['bx_if:tooltip'] = [
            'condition' => $sTooltip !== '',
            'content' => ['tooltip' => $sTooltip],
        ];

        return $a;
    }

    /**
     * The item's tooltip, on its link and on its image, from its title where it has none of its own.
     */
    protected function _addTitleAttrs ($a)
    {
        $bTitleAttr = isset($a['title_attr']);
        $bTitleAttrImage = isset($a['bx_if:image']['content']['title_attr']);
        if($bTitleAttr && $bTitleAttrImage)
            return $a;

        $sTitleAttr = bx_html_attribute(strip_tags($a['title']));

        if(!$bTitleAttr)
            $a['title_attr'] = $sTitleAttr;

        if(!$bTitleAttrImage)
            $a['bx_if:image']['content']['title_attr'] = $sTitleAttr;

        return $a;
    }

    /**
     * An item with neither a link nor a script is text, not a link: the copyright notice, or a line an
     * admin adds in Navigation. menu_footer.html shows the short form on phones.
     */
    protected function _addTextOrLink ($a)
    {
        $bText = $this->_isTextItem($a);
        $aText = $bText ? $this->_getItemText($a) : ['text' => '', 'text_short' => ''];

        $a['bx_if:text'] = [
            'condition' => $bText,
            'content' => [
                'text' => $aText['text'],
                'text_short' => $aText['text_short'],
            ]
        ];
        $a['bx_if:link'] = [
            'condition' => !$bText,
            'content' => $a
        ];

        return $a;
    }

    /**
     * Text items reach the apps as text too, with both forms (`text`, `text_short`) as plain text.
     */
    protected function _getMenuItemAPI ($a)
    {
        $aResult = parent::_getMenuItemAPI($a);

        // The badge has no title: the apps name it, as the site does in its tooltip and aria-label.
        if($a['name'] == 'powered_by')
            $aResult['title_attr'] = _t('_sys_txt_powered_by_una');

        // Icon only, as on the site: the apps name their Accessibility button with the item's system title.
        if($a['name'] == 'accessibility') {
            $aResult['title_attr'] = _t('_sys_menu_item_title_system_accessibility');
        }

        // Icon only too: the apps name their Edit mode switch with the item's system title.
        if($a['name'] == 'edit_mode') {
            $aResult['title_attr'] = _t('_sys_page_inplace_edit_mode');
        }

        // The apps show their language switcher with the site's languages only (the item is sent while there are two or more, see _isVisible).
        if($a['name'] == 'switch_language') {
            $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
            $aResult['languages'] = array_keys($aLanguages);
            if(!isLogged())
                foreach($aLanguages as $sCode => $sLanguage)
                    $aResult['language_labels'][$sCode] = _t('_sys_menu_item_title_switch_language_current', $sLanguage);
        }

        if($a['name'] == 'color_scheme' && !isLogged()) {
            $aResult['title_attr'] = $aResult['title'] ?: _t($a['title_system'] ?? '_sys_menu_item_title_system_color_scheme');
            foreach(BxTemplFunctions::getInstance()->getColorSchemeOptions() as $aOption) {
                $aOption['icon'] = BxDolIconset::getObjectInstance()->getIcon($aOption['icon']);
                $aResult['color_schemes'][] = $aOption;
            }
        }

        if(!$this->_isTextItem($a))
            return $aResult;

        $aText = $this->_getItemText($a);
        $fPlain = function($s) {
            return html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        };

        return array_merge($aResult, [
            'display_type' => 'text',
            'link' => '',
            'text' => $fPlain($aText['text']),
            'text_short' => $fPlain($aText['text_short']),
        ]);
    }

    /**
     * The Accessibility item opens the menu with the contrast and motion switches. API items have no `attrs`: the apps
     * draw their own button, which title_attr names (_getMenuItemAPI).
     */
    protected function _addAccessibilityAttrs ($aItem)
    {
        if(!$this->_bIsApi) {
            $aItem['attrs'] .= ' aria-haspopup="menu" aria-expanded="false"';
        }

        return $aItem;
    }

    /**
     * The badge is the UNA logo; "Powered by UNA" is its tooltip and accessible name, in the site's language.
     */
    protected function _getMenuTitle ($a)
    {
        if($a['name'] == 'powered_by')
            return bx_html_attribute(_t('_sys_txt_powered_by_una'));

        return parent::_getMenuTitle($a);
    }

    protected function _isTextItem ($a)
    {
        $sOnclick = trim(isset($a['onclick']) ? (string)$a['onclick'] : '');

        // A site that still has the old Copyright row (a link to the popup, on_copyright_click) shows it as text too.
        if(isset($a['name']) && $a['name'] == 'copyright' && $sOnclick == 'on_copyright_click()')
            return true;

        return trim(isset($a['link']) ? (string)$a['link'] : '') === '' && $sOnclick === '';
    }

    /**
     * The text of a text item: the copyright notice, else the item's title. HTML-safe.
     */
    protected function _getItemText ($a)
    {
        if($a['name'] == 'copyright')
            return [
                'text' => bx_process_output($this->getCopyright()),
                'text_short' => bx_process_output($this->getCopyright(true)),
            ];

        $sTitle = isset($a['title']) ? _t($a['title']) : '';

        return ['text' => $sTitle, 'text_short' => $sTitle];
    }

    protected function _isVisible ($a)
    {
        if(!parent::_isVisible($a))
            return false;

        $bResult = true;
        switch ($a['name']) {
            case 'switch_language':
                $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
                if(count($aLanguages) <= 1)
                    $bResult = false;
                break;

            case 'color_scheme':
                // NEO changes its own colour scheme independently of the site's PHP template.
                $bResult = $this->_bIsApi || BxTemplFunctions::getInstance()->isColorSchemeSwitchable();
                break;

            case 'sounds':
                $oSounds = BxDolSounds::getInstance();
                $bResult = $this->_bIsApi
                    ? ($oSounds->isOn('neo_web') || $oSounds->isOn('ios') || $oSounds->isOn('android'))
                    : $oSounds->isOn('site');
                break;

            // The operator's edit mode, on the site and in the apps, while the setting is on (the site's menu cache keeps it apart, '_ie').
            case 'edit_mode':
                $bResult = BxDolPage::isInplaceEditAllowed();
                break;

            // The apps show the badge and the Accessibility button while the site does: switching the item off in
            // Navigation hides it in both.
            case 'powered_by':
            case 'accessibility':
                $bResult = !$this->_bIsApi || !isset($a['active']) || (int)$a['active'] != 0;
                break;

            case 'switch_template':
                $iTemplates = 0;
                $aTemplates = get_templates_array(true, false);
                foreach($aTemplates as $aTemplate) {
                    $aMixes = $this->_oQuery->getParamsMixes($aTemplate['name'], 1);
                    if(!empty($aMixes) && is_array($aMixes))
                        $iTemplates += count($aMixes);
                    else 
                        $iTemplates += 1;
                }
                if($iTemplates <= 1)
                    $bResult = false;
                break;
        }

        return $bResult;
    }

    protected function _isItemShown($sName)
    {
        // Items load with the menu; a menu served from its cache hasn't loaded them.
        if(!isset($this->_aObject['menu_items']))
            $this->_aObject['menu_items'] = $this->getMenuItemsRaw();

        if(empty($this->_aObject['menu_items']) || !is_array($this->_aObject['menu_items']))
            return false;

        foreach($this->_aObject['menu_items'] as $aItem)
            if($aItem['name'] == $sName)
                return !empty($aItem['active']) && $this->_isVisible($aItem);

        return false;
    }
}

/** @} */
