<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notifications Notifications
 * @ingroup     UnaModules
 * 
 * @{
 */

require_once('BxNtfsGridSettingsAdministration.php');

class BxNtfsGridSettingsCommon extends BxNtfsGridSettingsAdministration
{
    protected $_iUserId;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_bAdministration = false;
        $this->_iUserId = 0;

        // A member sees their own settings: another member's only an admin.
        $iUserId = (int)bx_get('user_id');
        if(!empty($iUserId))
            $this->setUserId($iUserId == bx_get_logged_profile_id() || isAdmin() ? $iUserId : bx_get_logged_profile_id());
    }

    /**
     * The default value of a setting is the admins' (Studio), not a member's.
     */
    public function performActionChangeValue()
    {
        echoJson([]);
    }

    /**
     * A member turns their own settings on and off: the id may be another member's row, so the row is found by its
     * setting and updated for the grid's member (the one logged in, or the one an admin opened, see the constructor),
     * as the apps' enable_setting does.
     */
    protected function _enable ($mixedId, $isChecked)
    {
        $iProfileId = $this->_iUserId ? $this->_iUserId : (int)bx_get_logged_profile_id();
        if(!$iProfileId) {
            return false;
        }

        // Grouped: every setting of the group, for the same member.
        if($this->_bGrouped) {
            return $this->_oModule->enableSettingsLike($mixedId, $isChecked, false, $iProfileId);
        }

        $aSetting = $this->_oModule->_oDb->getSetting(['by' => 'tsu_id', 'id' => (int)$mixedId]);

        return !empty($aSetting) && is_array($aSetting) ? $this->_oModule->_oDb->activateSettingByIdUser($this->_switcherChecked2State($isChecked), $iProfileId, (int)$aSetting['id']) : false;
    }

    public function setUserId($iUserId)
    {
        $this->_iUserId = (int)$iUserId;
        $this->_aQueryAppend['user_id'] = $this->_iUserId;
    }

    protected function _getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        $this->_aOptions['source'] .= $this->_oModule->_oDb->prepareAsString(" AND `tsu`.`user_id`=?", $this->_iUserId);

        return parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
    }

    protected function _updateSettingTitle($sTitle, &$aRow)
    {
        return $this->_oModule->_oDb->updateSetting(array('title' => $sTitle), array('id' => $aRow['setting_id']));
    }
}

/** @} */
