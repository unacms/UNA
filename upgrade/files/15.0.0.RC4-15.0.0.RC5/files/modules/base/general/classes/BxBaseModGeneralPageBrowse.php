<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGeneral Base classes for modules
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Browse entries pages.
 */
class BxBaseModGeneralPageBrowse extends BxTemplPage
{
    protected $MODULE;

    protected $_oModule;

    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);

        $this->_oModule = BxDolModule::getInstance($this->MODULE);
        
        $CNF = &$this->_oModule->_oConfig->CNF;

        // select module submenu
        if (isset($this->_oModule->_oConfig->CNF['OBJECT_MENU_SUBMENU'])){
            $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
            if($oMenuSubmenu)
                $oMenuSubmenu->setObjectSubmenu($this->_oModule->_oConfig->CNF['OBJECT_MENU_SUBMENU']);
        }

        $aMarkers = ['category_name' => ''];
        if(($mixedCategory = bx_get('category')) !== false) {
            if(!empty($CNF['OBJECT_CATEGORY']) && is_numeric($mixedCategory)) {
                $mixedCategory = bx_process_input($mixedCategory, BX_DATA_INT);

                $aMarkers = [
                    'category_id' => bx_process_output($mixedCategory, BX_DATA_INT),
                    'category_name' => bx_process_output(BxDolCategory::getObjectInstance($CNF['OBJECT_CATEGORY'])->getCategoryTitle($mixedCategory), BX_DATA_TEXT),
                ];
            }
            else
                $aMarkers['category_name'] = bx_process_output(_t($mixedCategory), BX_DATA_TEXT);
        }
        
        $this->addMarkers($aMarkers);
    }

    /** A first-page pager link names the same listing. Other pages need the offset and page size.
     * Return null for search or custom destinations, and an empty query for the first page. */
    public function getGuestBrowseCanonicalQuery()
    {
        if($this->_aObject['url'] !== 'page.php?i=' . $this->_aObject['uri'] || isset($_GET['search']) || ($_GET['type'] ?? '') !== '')
            return null;

        if(!isset($_GET['category']) && !isset($_GET['start']) && !isset($_GET['per_page']) && !isset($_GET['type']))
            return null;

        $aQuery = [];
        foreach(['category', 'start', 'per_page'] as $sKey) {
            if(!isset($_GET[$sKey]))
                continue;

            $iValue = filter_var($_GET[$sKey], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if($iValue === false)
                return null;

            if($iValue && ($sKey !== 'per_page' || isset($aQuery['start'])))
                $aQuery[$sKey] = $iValue;
        }

        return http_build_query($aQuery);
    }

}

/** @} */
