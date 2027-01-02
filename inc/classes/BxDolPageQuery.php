<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database queries for pages.
 * @see BxDolPage
 */
class BxDolPageQuery extends BxDolDb
{
    protected static $_aSeoLinksScopes = []; ///< open SEO links scopes, the last one is in use, @see openSeoLinksScope
    /** Links to prime in the open scope at the first one asked for (@see primeSeoLinksLater): scope => module and page => param values. */
    protected static $_aSeoLinksPending = [];

    protected $_aObject;

    public function __construct($aObject)
    {
        parent::__construct();
        $this->_aObject = $aObject;
    }

    static public function getPageObject ($sObject)
    {
        $oDb = BxDolDb::getInstance();

        $a = $oDb->fromCache('sys_pages_objects_data', 'getAllWithKey', "SELECT `o`.*, `l`.`template`, `l`.`cells_number` FROM `sys_objects_page` AS `o` INNER JOIN `sys_pages_layouts` AS `l` ON (`l`.`id` = `o`.`layout_id`)", 'object');
        if (isset($a[$sObject]))
            return $a[$sObject];

        return false;
    }

    /**
     * The section a page belongs to (BxDolPage::getSectionSettings): the submenu of a main menu item (the items of
     * `sys_site_submenu`'s set, which give a section its title and icon) whose items open the page. A page in more than
     * one goes with its own module's.
     * @param string $sUri the page's URI
     * @param string $sModule the page's module
     * @return string the section's submenu object, '' for none
     */
    static public function getPageSection($sUri, $sModule = '')
    {
        $oDb = BxDolDb::getInstance();
        $sQuery = "SELECT `ms`.`object`
            FROM `sys_menu_items` AS `i`
            INNER JOIN `sys_objects_menu` AS `ms` ON (`ms`.`set_name` = `i`.`set_name`)
            INNER JOIN `sys_menu_items` AS `im` ON (`im`.`submenu_object` = `ms`.`object`)
            INNER JOIN `sys_objects_menu` AS `mm` ON (`mm`.`set_name` = `im`.`set_name` AND `mm`.`object` = 'sys_site_submenu')
            WHERE `i`.`link` = :link
            ORDER BY `ms`.`module` = :module DESC, `ms`.`object` ASC
            LIMIT 1";

        return (string)$oDb->fromMemory('sys_pages_section_' . $sUri . '_' . $sModule, 'getOne', $sQuery, ['link' => 'page.php?i=' . $sUri, 'module' => (string)$sModule]);
    }

    /**
     * Every section with the pages in it, for Studio and the migration that made sections.
     * @return array section's submenu object => ['module' => the submenu's module, 'title' => the main menu item's title
     *         (a language key), 'home' => URI of the page the main
     *         menu item opens, 'pages' => [page object => URI]]
     */
    static public function getSectionsWithPages()
    {
        $aRows = BxDolDb::getInstance()->getAll("SELECT `ms`.`object` AS `section`, `ms`.`module` AS `module`, `im`.`link` AS `home`, `im`.`title` AS `title`, `p`.`object` AS `page`, `p`.`uri` AS `uri`, `p`.`module` AS `page_module`
            FROM `sys_menu_items` AS `im`
            INNER JOIN `sys_objects_menu` AS `mm` ON (`mm`.`set_name` = `im`.`set_name` AND `mm`.`object` = 'sys_site_submenu')
            INNER JOIN `sys_objects_menu` AS `ms` ON (`ms`.`object` = `im`.`submenu_object`)
            INNER JOIN `sys_menu_items` AS `i` ON (`i`.`set_name` = `ms`.`set_name`)
            INNER JOIN `sys_objects_page` AS `p` ON (`i`.`link` = CONCAT('page.php?i=', `p`.`uri`))
            ORDER BY `ms`.`object`, `i`.`order`, `p`.`object`");

        $aResult = [];
        foreach($aRows as $aRow) {
            // A page in more than one section goes with its own module's (getPageSection).
            if(self::getPageSection($aRow['uri'], $aRow['page_module']) !== $aRow['section'])
                continue;

            if(!isset($aResult[$aRow['section']]))
                $aResult[$aRow['section']] = [
                    'module' => $aRow['module'],
                    'title' => $aRow['title'],
                    'home' => bx_mb_strpos($aRow['home'], 'page.php?i=') === 0 ? get_mb_substr($aRow['home'], get_mb_len('page.php?i='), get_mb_len($aRow['home'])) : '',
                    'pages' => [],
                ];

            $aResult[$aRow['section']]['pages'][$aRow['page']] = $aRow['uri'];
        }

        return $aResult;
    }

    /**
     * Pages' own section settings as stored (NULL: as the section), uncached.
     * @param array $aObjects page objects
     * @return array page object => id, cover, cover_image, cover_hidden_on, title_show, title_hidden_on
     */
    static public function getPagesSectionSettings($aObjects)
    {
        if(empty($aObjects))
            return [];

        $oDb = BxDolDb::getInstance();
        return $oDb->getAllWithKey("SELECT `object`, `id`, `cover`, `cover_image`, `cover_hidden_on`, `title_show`, `title_hidden_on` FROM `sys_objects_page` WHERE `object` IN (" . $oDb->implode_escape($aObjects) . ")", 'object');
    }

    /**
     * A section's own settings (sys_pages_sections), as a page's: cover, cover_image, cover_hidden_on, title_show,
     * title_hidden_on.
     * @param string $sSection the section's submenu object
     * @return array the row, [] where the section has none (it has the defaults then)
     */
    static public function getSection($sSection)
    {
        $oDb = BxDolDb::getInstance();
        try {
            $a = $oDb->fromMemory('sys_pages_sections', 'getAllWithKey', "SELECT * FROM `sys_pages_sections`", 'object');
        }
        catch(PDOException $oException) {
            // Files updated before the migration that adds the table (2026112497_page_sections) ran: the defaults.
            return [];
        }

        return isset($a[$sSection]) ? $a[$sSection] : [];
    }

    /**
     * Store a section's settings, adding its row where it has none.
     * @param string $sSection the section's submenu object
     * @param string $sModule the section's module
     * @param array $aValues field => value: cover, cover_image, cover_hidden_on, title_show, title_hidden_on (null for
     *        the title's ones: as the cover), search (the section's Search, 1 or 0)
     * @return bool
     */
    static public function setSection($sSection, $sModule, $aValues)
    {
        $oDb = BxDolDb::getInstance();

        $aBind = ['object' => $sSection, 'module' => $sModule];
        $aSet = [];
        foreach(['cover', 'cover_image', 'cover_hidden_on', 'title_show', 'title_hidden_on', 'search'] as $sField) {
            if(!array_key_exists($sField, $aValues))
                continue;

            $aSet[] = $aValues[$sField] === null ? "`" . $sField . "` = NULL" : "`" . $sField . "` = :" . $sField;
            if($aValues[$sField] !== null)
                $aBind[$sField] = $aValues[$sField];
        }

        $sSet = $aSet ? ', ' . implode(', ', $aSet) : '';
        $bResult = $oDb->query("INSERT INTO `sys_pages_sections` SET `object` = :object, `module` = :module" . $sSet . " ON DUPLICATE KEY UPDATE `module` = :module" . $sSet, $aBind) !== false;

        $oDb->cleanMemory('sys_pages_sections');
        return $bResult;
    }

    /**
     * Set a page's section settings back to its section's (NULL): the cover's (cover, cover_image, cover_hidden_on) or
     * the title's (title_show, title_hidden_on).
     * @param int $iPageId the page's id
     * @param array $aFields fields of those
     * @return bool
     */
    static public function setPageFieldsToSection($iPageId, $aFields)
    {
        $aFields = array_intersect($aFields, ['cover', 'cover_image', 'cover_hidden_on', 'title_show', 'title_hidden_on']);
        if(empty($aFields))
            return true;

        $aSet = [];
        foreach($aFields as $sField)
            $aSet[] = "`" . $sField . "` = NULL";

        $oDb = BxDolDb::getInstance();
        $bResult = $oDb->query("UPDATE `sys_objects_page` SET " . implode(', ', $aSet) . " WHERE `id` = :id", ['id' => (int)$iPageId]) !== false;

        $oDb->cleanCache('sys_pages_objects_data');
        return $bResult;
    }

    static public function getPageObjectNameByURI($sURI, $sModule = false, $bSearchRedirects = false)
    {
        $oDb = BxDolDb::getInstance();
        $sObject = false;
        if ($sModule) {
            $sObject = $oDb->getOne("SELECT `object` FROM `sys_objects_page` WHERE `uri` = :uri AND `module` = :module", ['uri' => $sURI, 'module' => $sModule]);
        } 
        else {
            $aUri2Object = $oDb->fromCache('sys_pages_uri_object_map', 'getPairs', "SELECT `uri`, `object` FROM `sys_objects_page`", 'uri', 'object');
            if (isset($aUri2Object[$sURI]))
                $sObject = $aUri2Object[$sURI];
        }

        if ($bSearchRedirects && !$sObject) {
            if ($sModule) {
                $sQuery = "SELECT `p`.`object` FROM `sys_objects_page` AS `p` INNER JOIN `sys_seo_uri_rewrites` AS `r` ON (`p`.`uri` = `r`.`uri_orig`) WHERE `r`.`uri_rewrite` = :uri AND `module` = :module";
                $sObject = $oDb->getOne($sQuery, ['uri' => $sURI, 'module' => $sModule]);
            }
            else {
                $aUriRewrite2Object = $oDb->fromCache('sys_pages_urirewrite_object_map', 'getPairs', "SELECT `r`.`uri_rewrite`, `p`.`object` FROM `sys_objects_page` AS `p` INNER JOIN `sys_seo_uri_rewrites` AS `r` ON (`p`.`uri` = `r`.`uri_orig`)", 'uri_rewrite', 'object');
                if (isset($aUriRewrite2Object[$sURI]))
                    $sObject = $aUriRewrite2Object[$sURI];
            }            
        }

        return $sObject;
    }
    
    static public function getContentInfoObjectNameByURI($sURI)
    {
        $oDb = BxDolDb::getInstance();
        $a = array('uri' => $sURI);
        $sQuery = "SELECT `module`, `content_info` FROM `sys_objects_page` WHERE `uri` = :uri";
        $aRow = $oDb->getRow($sQuery, $a);
        if ($aRow['content_info'] != '') 
            return $aRow['content_info'];
        
        return $aRow['module'];
    }

	static public function getPageTriggers($sTriggerName)
    {
        $oDb = BxDolDb::getInstance();
        $sQuery = $oDb->prepare("SELECT * FROM `sys_pages_blocks` WHERE `object` = ? ORDER BY `id` ASC", $sTriggerName);
        return $oDb->getAll($sQuery);
    }

    static public function addPageBlockToPage($aPageBlock)
    {
        $oDb = BxDolDb::getInstance();

        if (empty($aPageBlock['object']))
            return false;

        // check if block already exists, 
        // so the block position will not reset when it's unnecessary
        $sQuery = $oDb->prepare("SELECT `id` FROM `sys_pages_blocks` WHERE `object` = ? AND `type` = ? AND `title` = ?", $aPageBlock['object'], $aPageBlock['type'], $aPageBlock['title']);
        if ($oDb->getOne($sQuery))
            return true;
        
        // get order
        if (empty($aPageBlock['order'])) {
        	$iCellId = !empty($aPageBlock['cell_id']) ? (int)$aPageBlock['cell_id'] : 1;
            $sQuery = $oDb->prepare("SELECT `order` FROM `sys_pages_blocks` WHERE `object` = ? AND `cell_id` = ? AND `active` = 1 ORDER BY `order` DESC LIMIT 1", $aPageBlock['object'], $iCellId);
            $aPageBlock['order'] = (int)$oDb->getOne($sQuery) + 1;
        }

        // add new block
        unset($aPageBlock['id']);
        return $oDb->query("INSERT INTO `sys_pages_blocks` SET " . $oDb->arrayToSQL($aPageBlock));
    }

    static public function getPageType($iId)
    {
        $aPageTypes = BxDolDb::getInstance()->fromCache('pages_types', 'getAllWithKey', "SELECT * FROM `sys_pages_types`", 'id');
        if(isset($aPageTypes[$iId]))
            return $aPageTypes[$iId];
        return false;
    }

    static public function getPageTypes()
    {
        return BxDolDb::getInstance()->getAll("SELECT * FROM `sys_pages_types` WHERE 1");
    }

    /**
     * Content (serialized service call) of every service block that calls the given method.
     */
    static public function getServiceBlocksContent($sMethod)
    {
        $oDb = BxDolDb::getInstance();
        return $oDb->getColumn("SELECT `content` FROM `sys_pages_blocks` WHERE `type` = 'service' AND `content` LIKE " . $oDb->escape('%' . $sMethod . '%'));
    }

    /**
     * The active service blocks of a method with the URI of their page, only those in a cell the page's layout draws:
     * cell 0 holds the blocks taken off the page.
     * @return array of ['uri' => page URI, 'content' => serialized service call]
     */
    static public function getServiceBlocksWithPage($sMethod)
    {
        $oDb = BxDolDb::getInstance();
        return $oDb->getAll("SELECT `tp`.`uri`, `tb`.`content` FROM `sys_pages_blocks` AS `tb` INNER JOIN `sys_objects_page` AS `tp` ON `tp`.`object` = `tb`.`object` INNER JOIN `sys_pages_layouts` AS `tl` ON `tl`.`id` = `tp`.`layout_id` WHERE `tb`.`type` = 'service' AND `tb`.`active` = 1 AND `tb`.`cell_id` > 0 AND `tb`.`cell_id` <= `tl`.`cells_number` AND `tb`.`content` LIKE " . $oDb->escape('%' . $sMethod . '%') . " ORDER BY `tb`.`id`");
    }

    public function getPageLayoutColumns($iLayoutId, $sKey = 'index')
    {
        return $this->getAllWithKey('SELECT * FROM `sys_pages_layout_columns` WHERE `layout_id`=:layout_id', $sKey, [
            'layout_id' => $iLayoutId
        ]);
    }

    /**
     * The columns of every layout, by layout id and then by index (sys_pages_layout_columns: `name`
     * top, left, center, right or bottom, and `width`), from the database cache: layouts come with
     * installs only.
     */
    static public function getLayoutColumnsAll()
    {
        $aRows = BxDolDb::getInstance()->fromCache('sys_pages_layout_columns_all', 'getAll', "SELECT `layout_id`, `index`, `name`, `width` FROM `sys_pages_layout_columns` ORDER BY `layout_id`, `index`");

        $aLayouts = [];
        foreach (is_array($aRows) ? $aRows : [] as $aRow)
            $aLayouts[(int)$aRow['layout_id']][(int)$aRow['index']] = $aRow;
        return $aLayouts;
    }

    /**
     * The design box of every service block of a page, on or off (also the ones taken off the page, in cell 0): what
     * the guest splash needs to size its sign-in and join boxes as the home page's blocks (BxDolSplash::getAuthBlock).
     * The blocks on the page come first, in its order.
     */
    static public function getPageServiceBlocksDesign($sObject)
    {
        return BxDolDb::getInstance()->getAll("SELECT `id`, `designbox_id`, `padding_size`, `title_size`, `padding_hidden_on`, `title_hidden_on`, `bg_hidden_on`, `content` FROM `sys_pages_blocks` WHERE `object` = :object AND `type` = 'service' ORDER BY (`cell_id` = 0), `cell_id`, `order`, `id`", [
            'object' => $sObject,
        ]);
    }

    /**
     * The blocks of a page the apps show (`active_api`), in its cells (cell_id 1 and up, cell 0
     * holds the blocks taken off the page) and their order, in one query.
     */
    static public function getPageBlocksApi($sObject)
    {
        return BxDolDb::getInstance()->getAll("SELECT `id`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `hidden_on`, `title_hidden_on`, `bg_hidden_on`, `padding_hidden_on` FROM `sys_pages_blocks` WHERE `object` = :object AND `cell_id` > 0 AND `active_api` = 1 ORDER BY `cell_id`, `order`, `id`", [
            'object' => $sObject,
        ]);
    }

    /**
     * One block shown in the apps (`active_api`), with its page's visibility, for API v2's
     * text blocks (BxBaseApiV2Layout::blockText); false for none.
     */
    static public function getPageBlockApi($iBlockId)
    {
        return BxDolDb::getInstance()->getRow("SELECT `b`.`id`, `b`.`object`, `b`.`module`, `b`.`title`, `b`.`visible_for_levels`, `b`.`type`, `b`.`content`, `b`.`hidden_on`, `p`.`visible_for_levels` AS `page_visible_for_levels` FROM `sys_pages_blocks` AS `b` INNER JOIN `sys_objects_page` AS `p` ON `p`.`object` = `b`.`object` WHERE `b`.`id` = :id AND `b`.`cell_id` > 0 AND `b`.`active_api` = 1", [
            'id' => (int)$iBlockId,
        ]);
    }

    /**
     * The page's blocks by cell, the ones active on the site or (`$bIsApi`) in the apps.
     * @param bool $bIsApi the apps' blocks (`active_api`)
     * @param bool $bWithServicesOff also the service blocks that are off in the apps, for a caller that picks some of them
     *             (the splash's sign-in blocks, see BxDolSplash::AUTH_BLOCKS)
     */
    public function getPageBlocks($bIsApi = false, $bWithServicesOff = false)
    {
        if(!$bIsApi) {
            $sActiveClause = "`active` = 1";
        }
        else {
            $sActiveClause = $bWithServicesOff ? "(`active_api` = 1 OR `type` = 'service')" : "`active_api` = 1";
        }
        $aLayoutColumns = $bIsApi ? $this->getPageLayoutColumns($this->_aObject['layout_id']) : [];
        
        $aRet = [];
        for($i = 1; $i <= $this->_aObject['cells_number']; ++$i)
            $aRet['cell_' . ($bIsApi && isset($aLayoutColumns[$i]) ? $aLayoutColumns[$i]['name'] : $i)] = $this->getAll("SELECT * FROM `sys_pages_blocks` WHERE `object` = :object AND `cell_id` = :cell_id AND " . $sActiveClause . " ORDER BY `order` ASC", [
                'object' => $this->_aObject['object'],
                'cell_id' => $i
            ]);

        return $aRet;
    }

    /**
     * The page's text blocks (`lang`, `html`) shown on the site, or in the apps, in the order of the page.
     */
    public function getPageTextBlocks($bIsApi = false)
    {
        return $this->getAll("SELECT `id`, `type`, `content`, `visible_for_levels` FROM `sys_pages_blocks` WHERE `object` = :object AND `cell_id` BETWEEN 1 AND :cells AND `type` IN ('lang', 'html') AND " . ($bIsApi ? "`active_api` = 1" : "`active` = 1") . " ORDER BY `cell_id` ASC, `order` ASC", [
            'object' => $this->_aObject['object'],
            'cells' => (int)$this->_aObject['cells_number'],
        ]);
    }

    /** One indexed read for the page. An absent preference means expanded. */
    public function getCollapsibleBlocks($iProfileId, $iLevelBit)
    {
        return $this->getPairs("SELECT b.`id`, IF(c.`block_id` IS NULL, 0, 1) AS `collapsed`
            FROM `sys_pages_blocks` b
            LEFT JOIN `sys_pages_blocks_collapsed` c ON c.`block_id` = b.`id` AND c.`profile_id` = :profile
            WHERE b.`object` = :object AND b.`active` = 1 AND b.`cell_id` BETWEEN 1 AND :cells
                AND (b.`collapse_for_levels` & b.`visible_for_levels` & :level) <> 0", 'id', 'collapsed', [
            'profile' => (int)$iProfileId,
            'object' => $this->_aObject['object'],
            'cells' => (int)$this->_aObject['cells_number'],
            'level' => (int)$iLevelBit
        ]);
    }

    public function setBlockCollapsed($iProfileId, $iBlockId, $bCollapsed)
    {
        $sSql = $bCollapsed
            ? "INSERT INTO `sys_pages_blocks_collapsed` (`profile_id`, `block_id`) VALUES (:profile, :block) ON DUPLICATE KEY UPDATE `block_id` = VALUES(`block_id`)"
            : "DELETE FROM `sys_pages_blocks_collapsed` WHERE `profile_id` = :profile AND `block_id` = :block";

        return $this->query($sSql, ['profile' => (int)$iProfileId, 'block' => (int)$iBlockId]) !== false;
    }

    public function getPageBlock($iBlockId)
    {
        $sQuery = $this->prepare("SELECT * FROM `sys_pages_blocks` WHERE `object` = ? AND `id` = ?", $this->_aObject['object'], $iBlockId);
        return $this->getRow($sQuery);
    }

    public function getBlockById($iBlockId)
    {
        return $this->getRow("SELECT * FROM `sys_pages_blocks` WHERE `id` = :id", ['id' => (int)$iBlockId]);
    }

    public function getEditorImageRefs($iImageId)
    {
        return $this->getAll("SELECT `block_id`, `content_id`, `content_module`, `data` FROM `sys_pages_blocks_data` WHERE `data` LIKE :needle", [
            'needle' => '%"content":' . (int)$iImageId . '%',
        ]);
    }

    /**
     * Data of a block: of the entry its page shows, or the block's own when the page shows none. The block's own data
     * is never taken from an entry's: that belongs to the one who may edit the entry.
     */
    public function getPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '')
    {
        // The block's own data has no module now, but could be saved with the page's one before.
        if((int)$iContentId <= 0 || empty($sContentModule))
            return $this->getOne("SELECT `data` FROM `sys_pages_blocks_data` WHERE `block_id` = :block_id AND `content_id` = 0 ORDER BY `content_module` LIMIT 1", [
                'block_id' => (int)$iBlockId
            ]);

        return $this->getOne("SELECT `data` FROM `sys_pages_blocks_data` WHERE `block_id` = :block_id AND `content_id` = :content_id AND `content_module` = :content_module", [
            'block_id' => (int)$iBlockId,
            'content_id' => (int)$iContentId,
            'content_module' => $sContentModule
        ]);
    }

    public function setPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '', $mixedData = '')
    {
        if((int)$iContentId <= 0 || empty($sContentModule)) {
            $iContentId = 0;
            $sContentModule = '';
        }

        return $this->query("INSERT INTO `sys_pages_blocks_data` (`block_id`, `content_id`, `content_module`, `data`) VALUES (:block_id, :content_id, :content_module, :data) ON DUPLICATE KEY UPDATE `data` = :data", [
            'block_id' => $iBlockId,
            'content_id' => $iContentId,
            'content_module' => $sContentModule,
            'data' => is_array($mixedData) ? json_encode($mixedData) : $mixedData
        ]);
    }

    public function getPageBlockContent($iId)
    {
        $sQuery = $this->prepare("SELECT `content` FROM `sys_pages_blocks` WHERE `id` = ?", $iId);
        return $this->getOne($sQuery);
    }

    public function setPageBlockContent($iId, $sContent)
    {
        return $this->query("UPDATE `sys_pages_blocks` SET `content`=:content WHERE `id`=:id", [
            'id' => $iId,
            'content' => $sContent
        ]) !== false;
    }

    /**
     * A block's content and its search text (`text`), as Studio saves an HTML or raw block.
     */
    public function setPageBlockContentWithText($iId, $sContent, $sText)
    {
        return $this->query("UPDATE `sys_pages_blocks` SET `content` = :content, `text` = :text, `text_updated` = :updated WHERE `id` = :id", [
            'id' => (int)$iId,
            'content' => $sContent,
            'text' => $sText,
            'updated' => time(),
        ]) !== false;
    }

    /**
     * A page's title or custom title (`cover_title`), a language key.
     */
    public function setPageTitle($iId, $sField, $sTitle)
    {
        if(!in_array($sField, ['title', 'cover_title'], true))
            return false;

        $bResult = $this->query("UPDATE `sys_objects_page` SET `" . $sField . "` = :title WHERE `id` = :id", [
            'id' => (int)$iId,
            'title' => $sTitle,
        ]) !== false;

        // The pages are read from the cache (getPageObject).
        $this->cleanCache('sys_pages_objects_data');

        return $bResult;
    }

    /**
     * A block's title, a language key.
     */
    public function setPageBlockTitle($iId, $sTitle)
    {
        return $this->query("UPDATE `sys_pages_blocks` SET `title` = :title WHERE `id` = :id", [
            'id' => (int)$iId,
            'title' => $sTitle,
        ]) !== false;
    }

    /**
     * The page's blocks in its cells (not the inactive ones, cell 0), in their order: id => [cell_id, order].
     * @param string $sObject page object
     * @return array
     */
    public function getPageBlocksPlaces($sObject)
    {
        $aResult = [];
        $aRows = $this->getAll("SELECT `id`, `cell_id`, `order` FROM `sys_pages_blocks` WHERE `object` = :object AND `cell_id` > 0 ORDER BY `cell_id` ASC, `order` ASC, `id` ASC", [
            'object' => $sObject,
        ]);
        foreach($aRows as $aRow) {
            $aResult[(int)$aRow['id']] = ['cell_id' => (int)$aRow['cell_id'], 'order' => (int)$aRow['order']];
        }

        return $aResult;
    }

    /**
     * A block's cell and its place in it.
     */
    public function setPageBlockPlace($iId, $iCellId, $iOrder)
    {
        return $this->query("UPDATE `sys_pages_blocks` SET `cell_id` = :cell, `order` = :order WHERE `id` = :id", [
            'id' => (int)$iId,
            'cell' => (int)$iCellId,
            'order' => (int)$iOrder,
        ]) !== false;
    }

    /**
     * How many captions use a language key: titles of pages, blocks and menu items, text blocks, and captions and
     * descriptions of form fields. Strings that code reads by their key are not counted.
     */
    public function getLanguageKeyUses($sKey)
    {
        return (int)$this->getOne("SELECT
            (SELECT COUNT(*) FROM `sys_objects_page` WHERE `title` = :key1)
            + (SELECT COUNT(*) FROM `sys_pages_blocks` WHERE `title` = :key2)
            + (SELECT COUNT(*) FROM `sys_pages_blocks` WHERE `type` = 'lang' AND `content` = :key3)
            + (SELECT COUNT(*) FROM `sys_menu_items` WHERE `title` = :key4)
            + (SELECT COUNT(*) FROM `sys_menu_items` WHERE `info` = :key7)
            + (SELECT COUNT(*) FROM `sys_form_inputs` WHERE `caption` = :key5)
            + (SELECT COUNT(*) FROM `sys_form_inputs` WHERE `info` = :key6)", [
            'key1' => $sKey, 'key2' => $sKey, 'key3' => $sKey, 'key4' => $sKey, 'key5' => $sKey, 'key6' => $sKey, 'key7' => $sKey,
        ]);
    }

    /**
     * The page's blocks of these types that are on, on the site or (`$bIsApi`) in the apps: id => type.
     */
    public function getPageBlocksTypesByTypes($aTypes, $bIsApi = false)
    {
        if(empty($aTypes))
            return [];

        return $this->getPairs("SELECT `id`, `type` FROM `sys_pages_blocks` WHERE `object` = :object AND `cell_id` BETWEEN 1 AND :cells AND `type` IN (" . $this->implode_escape($aTypes) . ") AND " . ($bIsApi ? "`active_api` = 1" : "`active` = 1"), 'id', 'type', [
            'object' => $this->_aObject['object'],
            'cells' => (int)$this->_aObject['cells_number'],
        ]);
    }

    public function getPageBlockContentPlaceholder($iId)
    {
        $sQuery = $this->prepare("SELECT `id`, `module`, `template` FROM `sys_pages_content_placeholders` WHERE `id` = ?", $iId);
        return $this->getRow($sQuery);
    }

    static public function getSeoUriRewrites()
    {
        $oDb = BxDolDb::getInstance();
        return $oDb->fromCache('sys_seo_uri_rewrites', 'getPairs', 'SELECT `uri_orig`, `uri_rewrite` FROM `sys_seo_uri_rewrites`', 'uri_orig', 'uri_rewrite');
    }

    static public function getSeoLink($sModule, $sPageUri, $aCond = [])
    {
        $oDb = BxDolDb::getInstance();
        $sWhere = " 1 "; 
        
        foreach ($aCond as $k => $v) {
            if (($k === 'param_name' || $k === 'param_value') && get_mb_len($v) > 32) {
                $v = get_mb_substr($v, 0, 32);
                $aCond[$k] = $v;
            }
        }

        // a link primed in the open scope (@see primeSeoLinks, primeSeoLinksLater)
        if (self::$_aSeoLinksScopes && array_keys($aCond) === ['param_value']) {
            if (!empty(self::$_aSeoLinksPending[count(self::$_aSeoLinksScopes) - 1]))
                self::_primeSeoLinksPending();
            $sKey = self::_seoLinkKey($sModule, $sPageUri, $aCond['param_value']);
            $iScope = count(self::$_aSeoLinksScopes) - 1;
            if (isset(self::$_aSeoLinksScopes[$iScope][$sKey]))
                return self::$_aSeoLinksScopes[$iScope][$sKey];
        }

        if ($aCond)
            $sWhere = $oDb->arrayToSQL($aCond, " AND ");
        return $oDb->getRow("SELECT `uri`, `param_name`, `param_value` FROM `sys_seo_links` WHERE " . $sWhere . " AND `module` = :module AND `page_uri` = :page_uri", [
            'module' => $sModule,
            'page_uri' => $sPageUri,
        ]);
    }

    /**
     * While a scope is open, the SEO links of the pages of many entries are read in one query
     * (@see primeSeoLinks) and getSeoLink of one of them by its param value reads none. For an
     * API page that links many entries and their authors. Only links that exist are kept: one
     * that is missing is read (and made) as before, and a change to the links forgets them.
     * @return the scope to give to @see closeSeoLinksScope
     */
    public static function openSeoLinksScope()
    {
        self::$_aSeoLinksScopes[] = [];

        return count(self::$_aSeoLinksScopes);
    }

    /**
     * Close the scope and any scope opened inside it that was left open.
     */
    public static function closeSeoLinksScope($iScope)
    {
        array_splice(self::$_aSeoLinksScopes, max(0, (int)$iScope - 1));
        foreach (array_keys(self::$_aSeoLinksPending) as $i)
            if ($i >= count(self::$_aSeoLinksScopes))
                unset(self::$_aSeoLinksPending[$i]);
    }

    /**
     * In the open scope: the SEO links of a module's page for these param values (entry ids) in
     * one query. Does nothing outside of a scope.
     */
    public static function primeSeoLinks($sModule, $sPageUri, $aParamValues)
    {
        if (!self::$_aSeoLinksScopes || $sModule === '' || $sPageUri === '')
            return;

        $iScope = count(self::$_aSeoLinksScopes) - 1;
        $aValues = [];
        foreach ((array)$aParamValues as $v) {
            $v = get_mb_substr((string)$v, 0, 32);
            if ($v !== '' && !isset(self::$_aSeoLinksScopes[$iScope][self::_seoLinkKey($sModule, $sPageUri, $v)]))
                $aValues[$v] = $v;
        }
        if (!$aValues)
            return;

        $oDb = BxDolDb::getInstance();
        $aRows = $oDb->getAll("SELECT `uri`, `param_name`, `param_value` FROM `sys_seo_links` WHERE `module` = :module AND `page_uri` = :page_uri AND `param_value` IN (" . $oDb->implode_escape(array_values($aValues)) . ")", [
            'module' => $sModule,
            'page_uri' => $sPageUri,
        ]);
        foreach ($aRows as $aRow)
            self::$_aSeoLinksScopes[$iScope][self::_seoLinkKey($sModule, $sPageUri, $aRow['param_value'])] = $aRow;
    }

    /**
     * In the open scope: the SEO links of these modules' pages to be primed as primeSeoLinks does,
     * all in one query when the first link is asked for (a page of many modules' entries asks
     * for links of a few of each).
     */
    public static function primeSeoLinksLater($sModule, $sPageUri, $aParamValues)
    {
        if (!self::$_aSeoLinksScopes || $sModule === '' || $sPageUri === '')
            return;

        $iScope = count(self::$_aSeoLinksScopes) - 1;
        foreach ((array)$aParamValues as $v) {
            $v = get_mb_substr((string)$v, 0, 32);
            if ($v !== '' && !isset(self::$_aSeoLinksScopes[$iScope][self::_seoLinkKey($sModule, $sPageUri, $v)]))
                self::$_aSeoLinksPending[$iScope][$sModule . "\n" . $sPageUri][$v] = $v;
        }
    }

    protected static function _primeSeoLinksPending()
    {
        $iScope = count(self::$_aSeoLinksScopes) - 1;
        $aPending = self::$_aSeoLinksPending[$iScope] ?? [];
        unset(self::$_aSeoLinksPending[$iScope]);
        if (!$aPending)
            return;

        $oDb = BxDolDb::getInstance();
        $aWhere = [];
        foreach ($aPending as $sGroup => $aValues) {
            list($sModule, $sPageUri) = explode("\n", $sGroup, 2);
            $aWhere[] = $oDb->prepareAsString("(`module` = ? AND `page_uri` = ?", $sModule, $sPageUri) . " AND `param_value` IN (" . $oDb->implode_escape(array_values($aValues)) . "))";
        }
        foreach ($oDb->getAll("SELECT `uri`, `param_name`, `param_value`, `module` AS `bx_module`, `page_uri` AS `bx_page_uri` FROM `sys_seo_links` WHERE " . implode(" OR ", $aWhere)) as $aRow) {
            $sKey = self::_seoLinkKey($aRow['bx_module'], $aRow['bx_page_uri'], $aRow['param_value']);
            unset($aRow['bx_module'], $aRow['bx_page_uri']);
            self::$_aSeoLinksScopes[$iScope][$sKey] = $aRow;
        }
    }

    protected static function _seoLinkKey($sModule, $sPageUri, $sParamValue)
    {
        return $sModule . "\n" . $sPageUri . "\n" . $sParamValue;
    }

    protected static function _forgetSeoLinks()
    {
        foreach (array_keys(self::$_aSeoLinksScopes) as $iScope)
            self::$_aSeoLinksScopes[$iScope] = [];
        self::$_aSeoLinksPending = [];
    }

    static public function insertSeoLink($sModule, $sPageUri, $sSeoParamName, $sSeoParamValue, $sUri)
    {
        self::_forgetSeoLinks();
        // A concurrent request may create the same link between the caller's read and this insert.
        // One of the two then loses on a unique key, and the row that is already there is the one to
        // keep, so losing that race must not fail the request. `id` = `id` makes the write a no-op.
        return BxDolDb::getInstance()->query("INSERT INTO `sys_seo_links` SET `module` = :module, `page_uri` = :page_uri, `param_name` = :param_name, `param_value` = :param_value, `uri` = :uri, `added` = :ts ON DUPLICATE KEY UPDATE `id` = `id`", [
            'module' => $sModule,
            'page_uri' => $sPageUri,
            'param_name' => $sSeoParamName,
            'param_value' => $sSeoParamValue,
            'uri' => $sUri,
            'ts' => time(),
        ]);
    }

    static public function deleteSeoLink($sModule, $sContentInfoObject, $sId)
    {
        self::_forgetSeoLinks();
        return BxDolDb::getInstance()->query("DELETE FROM `sys_seo_links` WHERE `module` = :module AND `page_uri` IN (SELECT `uri` FROM `sys_objects_page` WHERE `module` = :content_info OR `content_info` = :content_info) AND `param_value` = :param_value", [
            'module' => $sModule,
            'content_info' => $sContentInfoObject,
            'param_value' => $sId,
        ]);
    }

    static public function deleteSeoLinkByParam($sParamName, $sId)
    {
        self::_forgetSeoLinks();
        return BxDolDb::getInstance()->query("DELETE FROM `sys_seo_links` WHERE `param_name` = :param_name AND `param_value` = :param_value", [
            'param_name' => $sParamName,
            'param_value' => $sId,
        ]);
    }

    static public function deleteSeoLinkByModule($sModule)
    {
        self::_forgetSeoLinks();
        return BxDolDb::getInstance()->query("DELETE FROM `sys_seo_links` WHERE `module` = :module", [
            'module' => $sModule,
        ]);
    }
}

/** @} */
