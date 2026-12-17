<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Posts Posts
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry create/edit pages
 */
class BxPostsPageEntry extends BxBaseModTextPageEntry
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_posts';
        parent::__construct($aObject, $oTemplate);
    }

    protected function _isDefaultPostLayout()
    {
        if ($this->_aObject['template'] !== 'layout_topbottom_area_bar_right.html' || !empty($this->_aObject['cover_title'])) {
            return false;
        }

        // Compare the resolved settings. Older pages can store the default
        // values explicitly instead of inheriting them from their section.
        if ((int)$this->_aObject['cover'] !== self::SECTION_DEFAULTS['cover'] || !empty($this->_aObject['cover_image'])
            || $this->getPageCoverHiddenOn() || $this->getPageTitleHiddenOn()) {
            return false;
        }

        // An unset title follows the cover, including the site-wide switch.
        return !isset($this->_aObject['title_show']) || $this->_aObject['title_show'] === ''
            || $this->getPageTitleMode() === (BxDolCover::getInstance()->isEnabled() ? self::SECTION_DEFAULTS['cover'] : 0);
    }

    // Only the shipped arrangement can fold. Use the blocks already selected by
    // the page renderer, including Studio's visibility and design box choices.
    protected function processPageBlock(&$aBlock, $bApi = false)
    {
        parent::processPageBlock($aBlock, $bApi);
        if ($bApi || isLogged() || !$this->_isDefaultPostLayout())
            return;

        $sRole = $this->_getGuestPostRole($aBlock);
        if ($sRole)
            $aBlock['class'] = 'bx-post-' . $sRole;
    }

    protected function _getGuestPostRole($aBlock)
    {
        if ($aBlock['type'] !== 'service' || $aBlock['module'] !== $this->MODULE)
            return '';

        foreach (['class', 'async', 'hidden_on', 'title_hidden_on', 'bg_hidden_on', 'padding_hidden_on',
                  'title_size', 'padding_size', 'submenu', 'tabs', 'header_icon'] as $sOption)
            if (!empty($aBlock[$sOption]))
                return '';

        $aCall = BxDolService::decodeServiceCall($aBlock['content']);
        if (($aCall['module'] ?? '') !== $this->MODULE || !empty($aCall['params']) || !empty($aCall['class']))
            return '';

        // Cell, order and design box from the Posts entry layout in enable.sql.
        $aSlot = [(int)$aBlock['cell_id'], (int)$aBlock['order'], (int)$aBlock['designbox_id']];
        return match ([$aCall['method'] ?? '', $aSlot]) {
            ['entity_breadcrumb', [1, 1, 13]] => 'trail',
            ['entity_author', [2, 1, 13]] => 'byline',
            ['entity_text_block', [2, 2, 13]] => 'article',
            ['entity_context', [3, 1, 13]] => 'context',
            ['entity_info', [3, 2, 11]] => 'details',
            default => ''
        };
    }

    protected function _getPageCode()
    {
        $sCode = parent::_getPageCode();
        if (!isLogged() && $this->_isDefaultPostLayout())
            $sCode .= $this->_oModule->_oTemplate->parseHtmlByName('guest_post.html', []);
        return $sCode;
    }

    protected function _setSubmenu($aParams)
    {
    	parent::_setSubmenu(array_merge($aParams, array(
    		'title' => '',
    		'icon' => ''
    	)));
    }
}

/** @} */
