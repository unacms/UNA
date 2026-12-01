<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

define('BX_DOL_VIEW_OLD_VIEWS', 3 * 86400); ///< views older than this number of seconds will be deleted automatically

define('BX_DOL_VIEW_USAGE_BLOCK', 'block');
define('BX_DOL_VIEW_USAGE_INLINE', 'inline');
define('BX_DOL_VIEW_USAGE_DEFAULT', BX_DOL_VIEW_USAGE_BLOCK);

define('BX_DOL_VIEW_RECORD_MAX', 100); ///< views one request may record
define('BX_DOL_VIEW_SOCKET_THROTTLE', 10); ///< seconds between two `viewed` socket events of one object
define('BX_DOL_VIEW_SOCKET_MAX', 20); ///< `viewed` socket events one request may send

/**
 * Track any object views automatically
 *
 * Add record to sys_object_view table to track object views,
 * to record view just create this class instance with your object id,
 * for example:
 * @code
 *  BxDolView::getObjectInstance('my_system', 25); // 25 - is object id
 * @endcode
 *
 * Description of sys_object_view table fields:
 * @code
 *  `name` - system name, it is better to use unique module prefix here, lowercase and all spaces are underscored
 *  `table_track` - table to track views
 *  `period` - period in secs to update next views, default is 86400(1 day)
 *  `is_on` - is the system activated
 *  `trigger_table` - table where you need to update views field
 *  `trigger_field_id` - table field id to unique determine object
 *  `trigger_field_count` - table field where total view number is stored
 *  `class_name` - your custom class name, if you overrride default class
 *  `class_file` - your custom class path
 * @endcode
 *
 * Structure of the track table is the following:
 * @code
 *  CREATE TABLE `my_views_track` (
 *      `object_id` int(11) NOT NULL default '0', -- this field type must be exact as your object id type
 *      `viewer_id` int(11) NOT NULL default '0', -- viewer profile id
 *      `viewer_nip` int(11) unsigned NOT NULL default '0', -- viewer ip address to track guest views
 *      `date` int(11) NOT NULL default '0', -- timestamp of last recorded view
 *      KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
 *  );
 * @endcode
 *
 */
class BxDolView extends BxDolObject
{
    protected function __construct($sSystem, $iId, $iInit = true, $oTemplate = false)
    {
        parent::__construct($sSystem, $iId, $iInit, $oTemplate);
        if(empty($this->_sSystem))
            return;

        $this->_aSystem['per_page_default'] = 20;

        $this->_oQuery = new BxDolViewQuery($this);
    }

   /**
     * get votes object instanse
     * @param $sSys view object name
     * @param $iId associated content id, where vote is available
     * @param $iInit perform initialization
     * @return null on error, or ready to use class instance
     */
    public static function getObjectInstance($sSys, $iId, $iInit = true)
    {
        $sKey = 'BxDolView!' . $sSys . $iId;
        if(isset($GLOBALS['bxDolClasses'][$sKey]))
            return $GLOBALS['bxDolClasses'][$sKey];

        $aSystems = self::getSystems();
        if(!isset($aSystems[$sSys]))
            return null;

        $sClassName = 'BxTemplView';
        if(!empty($aSystems[$sSys]['class_name'])) {
            $sClassName = $aSystems[$sSys]['class_name'];
            if(!empty($aSystems[$sSys]['class_file']))
                require_once(BX_DIRECTORY_PATH_ROOT . $aSystems[$sSys]['class_file']);
        }

        $o = new $sClassName($sSys, $iId, $iInit);
        return ($GLOBALS['bxDolClasses'][$sKey] = $o);
    }

    public static function &getSystems()
    {
        $sKey = 'bx_dol_cache_memory_view_systems';

        if(!isset($GLOBALS[$sKey]))
            $GLOBALS[$sKey] = BxDolDb::getInstance()->fromCache('sys_objects_view', 'getAllWithKey', '
                SELECT
                    `id` as `id`,
                    `name` AS `name`,
                    `module` AS `module`,
                    `table_track` AS `table_track`,
                    `period` AS `period`,
                    `pruning` AS `pruning`,
                    `is_on` AS `is_on`,
                    `trigger_table` AS `trigger_table`,
                    `trigger_field_id` AS `trigger_field_id`,
                    `trigger_field_author` AS `trigger_field_author`,
                    `trigger_field_count` AS `trigger_field_count`,
                    `class_name` AS `class_name`,
                    `class_file` AS `class_file`
                FROM `sys_objects_view`', 'name');

        return $GLOBALS[$sKey];
    }

    public static function onAuthorDelete ($iAuthorId)
    {
        $aSystems = self::getSystems();
        foreach($aSystems as $sSystem => $aSystem)
            self::getObjectInstance($sSystem, 0)->getQueryObject()->deleteAuthorEntries($iAuthorId);

        return true;
    }

    public function actionGetViewedBy()
    {
        if (!$this->isEnabled() || !$this->isAllowedViewViewViewers())
           return '';

        return $this->_getViewedBy();
    }
    
    public function actionGetUsers()
    {
        if (!$this->isEnabled() || !$this->isAllowedViewViewViewers())
           return echoJson(array());

        $iStart = (int)bx_get('start');
        $iPerPage = (int)bx_get('per_page');
        return echoJson(array(
            'content' => $this->_getViewedBy($iStart, $iPerPage),
            'eval' => $this->getJsObjectName() . '.onGetUsers(oData)'
        ));
    }

    /**
     * Record a view of this object now. Pages and feeds don't call it while they render: what was seen is recorded
     * later, in batches, through record() (view.php?action=Record on the site, TemplViewServices::record for apps).
     */
    public function doView()
    {
        if(!$this->isEnabled())
            return false;

        return in_array($this->getId(), $this->doViews([$this->getId()]));
    }

    /**
     * Record the current viewer's views of several objects of this system (once per object per `period`), raise a
     * `view` alert for each one that counted and tell the sockets their new totals.
     * @return array ids of the objects that counted
     */
    public function doViews($aObjectIds)
    {
        if(!$this->isEnabled())
            return [];

        $iAuthorId = $this->_getAuthorId();
        $aCounted = $this->_oQuery->doViews($aObjectIds, $iAuthorId, $this->_getAuthorIp());
        if(empty($aCounted))
            return [];

        foreach($aCounted as $iObjectId) {
            /**
             * @hooks
             * @hookdef hook-view-view '{object_system}', 'view' - hook on a recorded view
             * - $unit_name - the view object's system name
             * - $action - equals `view`
             * - $object_id - viewed object id
             * - $sender_id - viewer's profile id, 0 for a guest
             * @hook @ref hook-view-view
             */
            $oZ = new BxDolAlerts($this->_sSystem, 'view', $iObjectId, $iAuthorId);
            $oZ->alert();
        }

        $this->_sendSocketEvents($aCounted);

        return $aCounted;
    }

    public function getSocketName()
    {
        return $this->_sSystem . '_views';
    }

    /**
     * The key a client sends back with an object it showed this viewer (record()). Only what was rendered for this
     * viewer has one, so the record endpoint needs no access checks of its own.
     */
    public static function getRecordKey($sSystem, $iObjectId, $iViewerId = false)
    {
        if($iViewerId === false)
            $iViewerId = (int)bx_get_logged_profile_id();

        return substr(hash_hmac('sha256', 'view|' . $sSystem . '|' . (int)$iObjectId . '|' . (int)$iViewerId, BX_DOL_SECRET), 0, 20);
    }

    /**
     * What a client needs to record a view of an object: its system, id and key. False when the object counts no views.
     */
    public static function getRecordData($sSystem, $iObjectId)
    {
        $iObjectId = (int)$iObjectId;
        if(!$sSystem || !$iObjectId)
            return false;

        $aSystems = self::getSystems();
        if(empty($aSystems[$sSystem]) || empty($aSystems[$sSystem]['is_on']))
            return false;

        return ['system' => $sSystem, 'object_id' => $iObjectId, 'key' => self::getRecordKey($sSystem, $iObjectId)];
    }

    /**
     * Record the views a client reports: items of `s` (system), `o` (object id) and `k` (getRecordKey), up to
     * BX_DOL_VIEW_RECORD_MAX of them. An item without a valid key for this viewer is skipped.
     * @return array the items that counted, as `system`, `object_id`, `count` (the new total), `countf` (its text)
     *         and `ts` (the server time, which orders it against socket events and reloads)
     */
    public static function record($aItems)
    {
        if(empty($aItems) || !is_array($aItems))
            return [];

        $aSystems = self::getSystems();
        $iViewerId = (int)bx_get_logged_profile_id();

        $aBySystem = [];
        foreach(array_slice($aItems, 0, BX_DOL_VIEW_RECORD_MAX) as $aItem) {
            if(!is_array($aItem) || !isset($aItem['s'], $aItem['o'], $aItem['k']) || !is_string($aItem['s']) || !is_string($aItem['k']))
                continue;

            $sSystem = $aItem['s'];
            $iObjectId = (int)$aItem['o'];
            if(!$iObjectId || !isset($aSystems[$sSystem]) || !hash_equals(self::getRecordKey($sSystem, $iObjectId, $iViewerId), $aItem['k']))
                continue;

            $aBySystem[$sSystem][$iObjectId] = $iObjectId;
        }

        $aResult = [];
        foreach($aBySystem as $sSystem => $aObjectIds) {
            $oView = self::getObjectInstance($sSystem, 0, false);
            if(!$oView || !$oView->isEnabled())
                continue;

            $aCounted = $oView->doViews(array_values($aObjectIds));
            if(empty($aCounted))
                continue;

            $aCounts = $oView->getQueryObject()->getObjectCounts($aCounted);
            $fTs = microtime(true);
            foreach($aCounted as $iObjectId) {
                $iCount = (int)($aCounts[$iObjectId] ?? 0);
                $aResult[] = ['system' => $sSystem, 'object_id' => $iObjectId, 'count' => $iCount, 'countf' => _tn('_view_counter', $iCount), 'ts' => $fTs];
            }
        }

        return $aResult;
    }

    /**
     * The new totals of the objects that counted, as a `viewed` event on each one's socket (system_views_<id>), at
     * most one per object every BX_DOL_VIEW_SOCKET_THROTTLE seconds and BX_DOL_VIEW_SOCKET_MAX per request.
     * The channels are public: the event carries the count, never the viewer.
     */
    protected function _sendSocketEvents($aObjectIds)
    {
        $oSockets = BxDolSockets::getInstance();
        if(!$oSockets || !$oSockets->isEnabled())
            return;

        // The db cache's own keys, so clearing UNA's caches clears these too.
        $oDb = BxDolDb::getInstance();
        $oCache = $oDb->getDbCacheObject();

        $aSend = [];
        foreach($aObjectIds as $iObjectId) {
            if(count($aSend) >= BX_DOL_VIEW_SOCKET_MAX)
                break;

            $sKey = $oDb->genDbCacheKey('view_socket_' . $this->_sSystem . '_' . $iObjectId);
            if($oCache->getData($sKey, BX_DOL_VIEW_SOCKET_THROTTLE) !== null)
                continue;

            $oCache->setData($sKey, time(), BX_DOL_VIEW_SOCKET_THROTTLE);
            $aSend[] = $iObjectId;
        }

        if(empty($aSend))
            return;

        $aCounts = $this->_oQuery->getObjectCounts($aSend);
        foreach($aSend as $iObjectId) {
            $iCount = (int)($aCounts[$iObjectId] ?? 0);
            $oSockets->sendEvent($this->getSocketName(), $iObjectId, 'viewed', json_encode([
                'count' => $iCount,
                'countf' => _tn('_view_counter', $iCount),
                'ts' => microtime(true)
            ]));
        }
    }

    /**
     * The items a client posted to record (`items`, a JSON array or an array).
     */
    public static function getRecordItemsFromRequest()
    {
        $mixedItems = bx_get('items');
        if(is_string($mixedItems))
            $mixedItems = json_decode($mixedItems, true);

        return is_array($mixedItems) ? $mixedItems : [];
    }

	/**
     * Permissions functions
     * 
     * Note. The 'view' action is performed automatically and therefore the manual action is not allowed.
     */
    public function isAllowedView($isPerformAction = false)
    {
        return false;
    }

    public function isAllowedViewView($isPerformAction = false)
    {
        if(isAdmin())
            return true;

        return $this->checkAction('view_view', $isPerformAction);
    }

    /**
     * Who viewed is for admins, the levels that have `view_view_viewers` (moderators, administrators and premium
     * members on a new site) and, where a level has `view_view_viewers_own`, the object's author.
     */
    public function isAllowedViewViewViewers($isPerformAction = false)
    {
        if(isAdmin())
            return true;

        if(!$this->_getAuthorId())
            return false;

        if($this->checkAction('view_view_viewers', $isPerformAction))
            return true;

        if(!empty($this->_aSystem['module']) && BxDolRequest::serviceExists($this->_aSystem['module'], 'act_as_profile') && BxDolService::call($this->_aSystem['module'], 'act_as_profile') === true)
            $iObjectAuthorId = BxDolProfile::getInstanceByContentAndType($this->_iId, $this->_aSystem['module'])->id();
        else
            $iObjectAuthorId = $this->_oQuery->getObjectAuthorId($this->_iId);

        return $iObjectAuthorId != 0 && $iObjectAuthorId == $this->_getAuthorId() && $this->checkAction('view_view_viewers_own', $isPerformAction);
    }

    /**
     * Internal functions
     */
    protected function _getIconDo()
    {
    	return 'eye';
    }

    protected function _getTitleDo()
    {
    	return '_view_do_view';
    }
}

/** @} */
