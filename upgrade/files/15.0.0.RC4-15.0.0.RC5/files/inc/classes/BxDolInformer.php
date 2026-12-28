<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

define('BX_INFORMER_ALERT', 1);
define('BX_INFORMER_INFO', 2);
define('BX_INFORMER_ERROR', 3);

/**
 * Informer.
 *
 * It displays alerts or information messages in clearly visible area on the page to let user know important information.
 *
 * @section example Example of usage
 *
 * Adding message to informer:
 *
 * @code
 *  $oInformer = BxDolInformer::getInstance(); // get object instance
 *  if ($oInformer) // check if Informer is available for using
 *      echo $oInformer->add ('my_id', 'Some important information here', BX_INFORMER_ALERT); // add an alert message
 * @endcode
 *
 */
class BxDolInformer extends BxDolFactory implements iBxDolSingleton
{
    protected $_bEnabled = true;
    protected $_aMessages = array();

    /** Messages this page leaves out (hide): its content says the same. */
    protected static $aHidden = array();

    /** Cookie that names a message for the next page, see addNextPage. */
    const NEXT_PAGE_COOKIE = 'bx_informer_next';

    /**
     * Constructor
     */
    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses']['BxDolInformer']))
            trigger_error ('Multiple instances are not allowed for the BxDolInformer class.', E_USER_ERROR);

        parent::__construct();

        $this->_addPermanentMessages();
    }

    /**
     * Prevent cloning the instance
     */
    public function __clone()
    {
        if (isset($GLOBALS['bxDolClasses']['BxDolInformer']))
            trigger_error('Clone is not allowed for the BxDolInformer class.', E_USER_ERROR);
    }

    /**
     * Get Informer object instance
     * @return object instance or false on error
     */
    public static function getInstance($oTemplate = false)
    {
        if (isset($GLOBALS['bxDolClasses']['BxDolInformer']))
            return $GLOBALS['bxDolClasses']['BxDolInformer'];

        $o = new BxTemplInformer($oTemplate);

        return ($GLOBALS['bxDolClasses']['BxDolInformer'] = $o);
    }

    public function setEnabled($bEnabled)
    {
    	$this->_bEnabled = $bEnabled;
    }

    /**
     * Add message to informer.
     * @param $sId - message id
     * @param $sMsg - message text
     * @param $iType - message type: BX_INFORMER_ALERT, BX_INFORMER_INFO or BX_INFORMER_ERROR
     * @param $aParams - optional params:
     *      - `icon` - [string] font icon name to show instead of the default type icon, e.g. `user-plus`
     *      - `action_url` - [string] URL of the trailing action button
     *      - `action_title` - [string] title of the trailing action button, the button is shown only when both URL and title are provided
     */
    public function add ($sId, $sMsg, $iType = BX_INFORMER_INFO, $aParams = [])
    {
        if(!$this->_bEnabled)
            return;

        $this->_addJsCss();
        $this->_aMessages[$sId] = [
            'id' => $sId,
            'msg' => $sMsg,
            'type' => $iType,
            'icon' => !empty($aParams['icon']) ? $aParams['icon'] : '',
            'action_url' => !empty($aParams['action_url']) ? $aParams['action_url'] : '',
            'action_title' => !empty($aParams['action_title']) ? $aParams['action_title'] : '',
        ];
    }

    /**
     * Remove message from informer.
     * @param $sId - message id
     */
    public function remove ($sId)
    {
        unset($this->_aMessages[$sId]);
    }
    
    /**
     * Leave a message out of this page's informer because the page's content already says it: a "Create a profile
     * first" state needs no "You don't have a profile yet" bar above it. Can be called before the informer exists.
     * @param $sId - message id
     */
    public static function hide ($sId)
    {
        self::$aHidden[$sId] = true;
    }

    /**
     * Show every message again: for a process that renders more than one page, such as a test run.
     */
    public static function resetHidden ()
    {
        self::$aHidden = array();
    }

    /**
     * Show a message once, on the next page the browser opens, also when that page is a guest's: after deleting their
     * account a member is signed out and their session is gone, so a short-lived cookie carries the message id. Only the
     * ids getNextPageMessages lists are taken, the cookie never carries text.
     * @param $sId - message id from getNextPageMessages
     * @return true when the message is set for the next page
     */
    public static function addNextPage ($sId)
    {
        if(!isset(static::getNextPageMessages()[$sId]))
            return false;

        bx_setcookie(self::NEXT_PAGE_COOKIE, $sId, time() + 600, 'auto', '', 'auto', true);

        return true;
    }

    /**
     * The messages addNextPage can leave: id => [language key, type].
     */
    public static function getNextPageMessages ()
    {
        return [
            'sys-account-deleted' => ['_DELETE_SUCCESS', BX_INFORMER_INFO],
        ];
    }

    /**
     * Add the message addNextPage left for this page, and forget it.
     */
    protected function _addNextPageMessage ()
    {
        $sId = $_COOKIE[self::NEXT_PAGE_COOKIE] ?? '';
        if($sId === '')
            return;

        bx_setcookie(self::NEXT_PAGE_COOKIE, '', time() - 3600, 'auto', '', 'auto', true);
        unset($_COOKIE[self::NEXT_PAGE_COOKIE]);

        $aMessages = static::getNextPageMessages();
        if(is_string($sId) && isset($aMessages[$sId]))
            $this->add($sId, _t($aMessages[$sId][0]), $aMessages[$sId][1]);
    }

    /**
     * Get message from informer.
     * @param $sId - message id
     */
    public function get ($sId)
    {
        return $this->_aMessages[$sId];
    }

    /**
     * Add permanent messages which are displayed on every page.
     */
    protected function _addPermanentMessages ()
    {
        // add account & profile related permament messages
        if (isLogged()) {
            $oAccount = BxDolAccount::getInstance();
            if ($oAccount)
                $oAccount->addInformerPermanentMessages($this);
                
            $oProfile = BxDolProfile::getInstance();
            if ($oProfile)
                $oProfile->addInformerPermanentMessages($this);
        }

        /**
         * @hooks
         * @hookdef hook-system-informer_permament_messages 'system', 'informer_permament_messages' - hook on informer
         * - $unit_name - equals `system`
         * - $action - equals `informer_permament_messages` 
         * - $object_id - label id 
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `informer` - [object] object with informer
         * @hook @ref hook-system-informer_permament_messages
         */
        bx_alert('system', 'informer_permament_messages', 0, false, array('informer' => $this));
    }

}

/** @} */
