<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolGridSubscriptions extends BxDolGridConnectionOut
{
    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_sConnectionObject = 'sys_profiles_subscriptions';
    }

    public function init()
    {
        parent::init();
        if ($this->_bInit && $this->_bOwner && ($sJoin = $this->_oConnection->getOwnFollowsJoin($this->_iProfileId))) {
            $this->addMarkers(['join_connections' => $sJoin]);
        }
    }


    public function performActionSubscribe()
    {
        return parent::performActionAdd();
    }

    protected function _getActionDelete($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = [])
    {
        if ($this->_bOwner && $this->_oConnection->isFollowingPrivately($aRow['id'])) {
            return '';
        }
        return parent::_getActionDelete($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }


    protected function _getActionSubscribe ($sType, $sKey, $a, $isSmall = false, $isDisabled = false, $aRow = array())
    {
        if ($this->_bOwner && $this->_oConnection->isFollowingPrivately($aRow['id'])) {
            return $this->_oConnection->getElement($aRow['id'], false, ['show_do_label' => true, 'show_do_as_button_small' => true]);
        }

        return $this->_getActionAdd ($sType, $sKey, $a, $isSmall, $isDisabled, $aRow);
    }
}

/** @} */
