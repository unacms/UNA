<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 * 
 * @{
 */

class BxPersonsGridAdministration extends BxBaseModProfileGridAdministration
{
    public function __construct ($aOptions, $oTemplate = false)
    {
    	$this->MODULE = 'bx_persons';

        parent::__construct ($aOptions, $oTemplate);
    }

    protected function _modifyDataSqlWhereClause($sQuery, $sFilter, &$sOrderByFilter)
    {
        // Use the normal, clearable search field so sorting and grid reloads retain the target.
        if(preg_match('/^profile:([0-9]+)$/D', $sFilter, $aMatch))
            return $sQuery . $this->_oModule->_oDb->getAdministrationProfileCondition((int)$aMatch[1]);

        return parent::_modifyDataSqlWhereClause($sQuery, $sFilter, $sOrderByFilter);
    }
}

/** @} */
