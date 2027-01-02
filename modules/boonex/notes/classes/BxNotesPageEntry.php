<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry create/edit pages
 */
class BxNotesPageEntry extends BxBaseModTextPageEntry
{
    protected $_aGuestPostCells = null;

    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_notes';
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
        if ($sRole) {
            $aBlock['class'] = 'bx-post-' . $sRole;
            $aBlock['guest_post_role'] = $sRole;
        }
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

        // Cell, order and design box from the Notes entry layout in enable.sql.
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

    // Record only blocks the viewer actually gets, including cache hits.
    protected function _getBlockCodeWithCache(&$aBlock, $iAsync = 0)
    {
        $sCode = parent::_getBlockCodeWithCache($aBlock, $iAsync);
        if ($this->_aGuestPostCells !== null && $sCode) {
            $sRole = $aBlock['guest_post_role'] ?? '';
            if ($sRole === 'article' && bx_mb_strpos($sCode, 'bx-base-text-title-bages') === false)
                $sRole = '';
            $this->_aGuestPostCells[(int)$aBlock['cell_id']][] = $sRole;
        }

        return $sCode;
    }

    protected function _canPrepareGuestPost($aCells)
    {
        $aSide = $aCells[3] ?? [];
        return ($aCells[1] ?? []) === ['trail']
            && array_slice($aCells[2] ?? [], 0, 2) === ['byline', 'article']
            && (($aSide[0] ?? '') === 'details' || array_slice($aSide, 0, 2) === ['context', 'details']);
    }

    protected function _getPageCode()
    {
        if (isLogged() || !$this->_isDefaultPostLayout())
            return parent::_getPageCode();

        $this->_aGuestPostCells = [];
        $sCode = parent::_getPageCode();
        if ($this->_canPrepareGuestPost($this->_aGuestPostCells))
            $sCode = $this->_oModule->_oTemplate->parseHtmlByName('guest_post_start.html', []) . $sCode;
        $this->_aGuestPostCells = null;
        return $sCode . $this->_oModule->_oTemplate->parseHtmlByName('guest_post.html', []);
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
