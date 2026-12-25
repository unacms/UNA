<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Marker.io Marker.io
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMarkerIoModule extends BxDolModule
{
    protected $_iProfileId;

    public function __construct($aModule)
    {
        parent::__construct($aModule);

        $this->_iProfileId = bx_get_logged_profile_id();

        $this->_oConfig->init($this->_oDb);
    }

    /**
     * SERVICE METHODS
     */
    public function serviceIncludeCode()
    {
        if(BxDolTemplate::getInstance()->getPageNameIndex() != 0) 
            return '';

        if($this->checkAllowedUse() !== CHECK_ACTION_RESULT_ALLOWED)
            return '';

        $sCode = $this->_oTemplate->getIncludeCode();
        if($sCode)
            $this->checkAllowedUse(true);

        return $sCode;
    }

    /**
     * @return CHECK_ACTION_RESULT_ALLOWED if access is granted or error message if access is forbidden. So make sure to make strict(===) checking.
     */
    public function checkAllowedUse ($isPerformAction = false)
    {
        $aCheck = checkActionModule($this->_iProfileId, 'use', $this->getName(), $isPerformAction);
        if($aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return $aCheck[CHECK_ACTION_MESSAGE];

        return CHECK_ACTION_RESULT_ALLOWED;
    }
}

/** @} */
