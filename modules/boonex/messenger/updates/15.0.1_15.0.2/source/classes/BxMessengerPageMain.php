<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Messenger Messenger
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Preview's messenger page.
 */
class BxMessengerPageMain extends BxBaseModGeneralPageBrowse
{
	public function __construct($aObject, $oTemplate = false)
	{
		$this->MODULE = 'bx_messenger';
		parent::__construct($aObject, $oTemplate);
	}
	
	public function getCode(){
		if (!isLogged())
			bx_login_form(false, false, BxDolPermalinks::getInstance()->permalink($this->_oModule->_oConfig->CNF['URL_HOME']));
		
		$this->_oModule->_oTemplate-> loadCssJS();
		return parent::getCode();
	}
	
    public function getPageAPI($aBlocks = [])
    {
        // Keep the site's locked-page response and all signed-in behavior.
        if (isLogged() || self::isLockedFromUnauthenticated($this->_aObject['uri'])) {
            return parent::getPageAPI($aBlocks);
        }

        $oLinks = BxDolPermalinks::getInstance();
        $sLogin = bx_absolute_url($oLinks->permalink('page.php?i=login'));
        $sInbox = bx_absolute_url($oLinks->permalink($this->_oModule->_oConfig->CNF['URL_HOME']));
        return ['redirect' => bx_append_url_params(bx_api_get_relative_url($sLogin), [
            'relocate' => bx_api_get_relative_url($sInbox)
        ])];
    }

	public function _isAvailablePage($a){
       if (isLogged())
           return true;
       
       return false;
   } 
}

/** @} */