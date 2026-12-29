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

/**
 * Get notifications list and retrieve recipients for each notification. Put emails and push notifications in:
 * a) the member's email or push digest, unless the notification is important,
 * b) internal queue, if Delivery Timeout is set,
 * c) system queue otherwise.
 * Then send the digests which are due: one email or push notification per member, the usual one when only one
 * notification is left.
 */
class BxNtfsCronNotify extends BxDolCron
{
    protected $_sModule;
    protected $_oModule;

    protected $_bOwnActions;
    protected $_bEventsGroupedDb;
    protected $_bDeliveryTimeout;

    /**
     * Leave out notifications the recipient has seen on the site (a site option).
     */
    protected $_bSkipSeen;

    /**
     * The time the run works with, the current time unless set (emulation and tests).
     */
    protected $_iTime;
    protected $_aSettingsImportant;
    protected $_aEventsDeliveryActive;
    protected $_aDigestSettings;

    /**
     * Most events of a digest checked at a time, the newest first: an email shows a few of the contents anyway, the
     * older ones are only counted.
     */
    protected $_iDigestItemsMax;

    public function __construct()
    {
    	$this->_sModule = 'bx_notifications';
    	$this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct();

        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_bOwnActions = getParam($CNF['PARAM_OWN_ACTIONS']) == 'on';
        $this->_bEventsGroupedDb = $this->_oModule->_oConfig->isEventsGroupedDb();
        $this->_bDeliveryTimeout = $this->_oModule->_oConfig->getDeliveryTimeout() > 0;
        $this->_bSkipSeen = (bool)$this->_oModule->_oConfig->getDigestDefaults()['skip_seen'];

        $this->_iTime = 0;
        $this->_aSettingsImportant = null;
        $this->_aEventsDeliveryActive = [];
        $this->_aDigestSettings = [];
        $this->_iDigestItemsMax = 1000;
    }

    public function setTime($iTime)
    {
        $this->_iTime = (int)$iTime;
    }

    public function getTime()
    {
        return $this->_iTime > 0 ? $this->_iTime : time();
    }

    public function processing()
    {
        $this->_processEvents();

        $this->_processDigests();
    }

    protected function _processEvents()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if($this->_bDeliveryTimeout) {
            $iCount = (int)$this->_oModule->_oDb->queueGet(['type' => 'count']);
            if($iCount > (int)getParam($CNF['PARAM_QUEUE_ADD_THRESHOLD']))
                return;
        }

        $aEvents = $this->_oModule->_oDb->getEventsToProcess((int)getParam($CNF['PARAM_QUEUE_ADD_LIMIT']));
        foreach($aEvents as $aEvent) {
            if(!empty($aEvent['content']) && is_string($aEvent['content']))
                $aEvent['content'] = unserialize($aEvent['content']);

            $this->_processNotifications($aEvent);
        }

        if($this->_bEventsGroupedDb && ($aProfiles = $this->_oModule->_oDb->aggregatorGetProfiles()) && is_array($aProfiles))
            foreach($aProfiles as $iProfile) {
                $aEventsIds = [];
                foreach([BX_BASE_MOD_NTFS_DTYPE_EMAIL, BX_BASE_MOD_NTFS_DTYPE_PUSH] as $sDeliveryType) {
                    $sMethodGet = 'getNotification' . bx_gen_method_name($sDeliveryType);

                    $aEvents = $this->_oModule->_oDb->aggregatorGetEvents($iProfile, $sDeliveryType);
                    foreach($aEvents as $aEvent) {
                        if(($sGroupedByMac = $aEvent['grouped_by_mac'] ?? false))
                            $aEventsIds = array_merge($aEventsIds,  explode(',', $sGroupedByMac));

                        $sEvent = $this->_oModule->_oTemplate->getPost($aEvent, ['perform_privacy_check_for' => $iProfile, 'show_real_profile' => false]);
                        if(empty($sEvent) || empty($aEvent['content_parsed']))
                            continue;

                        $mixedNotification = false;
                        if(($mixedNotification = $this->_oModule->_oTemplate->$sMethodGet($iProfile, $aEvent)) === false)
                            continue;

                        $this->_sendNotification($iProfile, $aEvent['id'], $sDeliveryType, $mixedNotification);
                    }
                }

                $this->_oModule->_oDb->aggregatorDelete($iProfile, array_unique($aEventsIds));
            }
    }

    protected function _processNotifications(&$aEvent)
    {
        $aHandler = $this->_oModule->_oConfig->getHandlers($aEvent['type'] . '_' . $aEvent['action']);
        if(empty($aHandler) || !is_array($aHandler))
            return;

        $aDeliveryTypes = [];

        $iId = (int)$aEvent['id'];
        $iSilentMode = $this->_oModule->getSilentMode($aEvent['content']);
        switch($iSilentMode) {
            case BX_BASE_MOD_NTFS_SLTMODE_ABSOLUTE:
            case BX_NTFS_SLTMODE_ABSOLUTE:
            case BX_NTFS_SLTMODE_SITE:
                return;

            case BX_NTFS_SLTMODE_SITE_EMAIL:
                $aDeliveryTypes[] = BX_BASE_MOD_NTFS_DTYPE_EMAIL;
                break;

            case BX_NTFS_SLTMODE_SITE_PUSH:
                $aDeliveryTypes[] = BX_BASE_MOD_NTFS_DTYPE_PUSH;
                break;

            default:
                $aDeliveryTypes = [BX_BASE_MOD_NTFS_DTYPE_EMAIL, BX_BASE_MOD_NTFS_DTYPE_PUSH];
        }

        $aSendUsing = [];
        foreach($aDeliveryTypes as $sDeliveryType) {
            $aHidden = $this->_oModule->_oConfig->getHandlersHidden($sDeliveryType);
            if(in_array($aHandler['id'], $aHidden))
                continue;

            $sMethod = 'Notification' . bx_gen_method_name($sDeliveryType);
            $sMethodGet = 'get' . $sMethod;
            if(!$this->_oModule->_oTemplate->isMethodExists($sMethodGet) || !method_exists($this->_oModule, 'send' . $sMethod))
                continue;

            $aSendUsing[$sDeliveryType] = $sMethodGet;
        }

        if(empty($aSendUsing) || !is_array($aSendUsing))
            return;

        $iOwner = (int)$aEvent['owner_id'];
        $aRecipients = [];

        //--- Get recipients: Subscribers.
        $oConnection = BxDolConnection::getObjectInstance($this->_oModule->_oConfig->getObject('conn_subscriptions'));
        $aSubscribers = $oConnection->getConnectedInitiators($iOwner);
        if(!empty($aSubscribers) && is_array($aSubscribers)) {
            $oOwner = BxDolProfile::getInstance($iOwner);
            if(!empty($oOwner)) {
                $sSettingType = bx_srv($oOwner->getModule(), 'act_as_profile') ? BX_NTFS_STYPE_FOLLOW_MEMBER : BX_NTFS_STYPE_FOLLOW_CONTEXT;

                foreach($aSubscribers as $iSubscriber) 
                    $this->_addRecipient($iSubscriber, $sSettingType, $aRecipients);
            }
        }

        //--- Get recipients: Content owner.
        $iObjectOwner = (int)$aEvent['object_owner_id'];
        if($iOwner != $iObjectOwner)
            $this->_addRecipient($iObjectOwner, BX_NTFS_STYPE_PERSONAL, $aRecipients);

        // Modules may add personal push recipients or suppress duplicate pushes.
        // Email retains the original recipients and setting types.
        $aEmailRecipients = $aRecipients;
        $aPushRecipients = [];
        if (isset($aSendUsing[BX_BASE_MOD_NTFS_DTYPE_PUSH])) {
            bx_alert($this->_oModule->_oConfig->getName(), 'push_recipients', $iId, 0, [
                'event' => $aEvent, 'personal' => &$aPushRecipients,
            ]);
            foreach ($aPushRecipients as $iProfile => $bDeliver)
                if ($bDeliver)
                    $aRecipients[$iProfile] = [BX_NTFS_STYPE_PERSONAL];
        }

        //--- Check recipients and send notifications.
        list($aModulesProfiles) = $this->_oModule->_oConfig->getProfileBasedModules();
        $aRecipientsId = $this->_oModule->_oDb->filterProfileIdsByModule(array_keys($aRecipients), $aModulesProfiles);
        $aRecipients = array_intersect_key($aRecipients, array_flip($aRecipientsId));

        $oPrivacyInt = BxDolPrivacy::getObjectInstance($this->_oModule->_oConfig->getObject('privacy_view'));
        $oPrivacyExt = $this->_oModule->_oConfig->getPrivacyObject($aEvent['type'] . '_' . $aEvent['action']);
        foreach($aRecipients as $iRecipient => $aSettingTypes) {
            if($this->_bSkipSeen && $this->_oModule->_oDb->getLastRead($iRecipient) >= $iId)
                continue;

            if(!$this->_bOwnActions && $aEvent['author_id'] == $iRecipient)
                continue;

            if($oPrivacyExt !== false && !$oPrivacyExt->check($aEvent['id'], $iRecipient)) 
                continue;

            if($oPrivacyInt !== false && !$oPrivacyInt->check($aEvent['id'], $iRecipient))
                continue;

            /**
             * Check if the Recipient can view the notification.
             */
            $sEvent = $this->_oModule->_oTemplate->getPost($aEvent, ['perform_privacy_check_for' => $iRecipient, 'show_real_profile' => false]);
            if(empty($sEvent) || empty($aEvent['content_parsed']))
                continue;

            foreach($aSendUsing as $sDeliveryType => $sDeliveryTypeGet) {
                /**
                 * The setting types by which the recipient gets the notification: on in Studio and not turned off by them.
                 * The notification is sent once, however many of them there are: as 'personal', not also by subscription.
                 */
                $aTypesActive = [];
                $aDeliverySettings = $aSettingTypes;
                if ($sDeliveryType == BX_BASE_MOD_NTFS_DTYPE_EMAIL)
                    $aDeliverySettings = $aEmailRecipients[$iRecipient] ?? [];
                elseif (isset($aPushRecipients[$iRecipient]) && !$aPushRecipients[$iRecipient])
                    continue;

                foreach($aDeliverySettings as $sSettingType) {
                    $aSetting = $this->_oModule->_oDb->getSetting(['by' => 'tsu_allowed', 'handler_id' => $aHandler['id'], 'delivery' => $sDeliveryType, 'type' => $sSettingType, 'user_id' => $iRecipient]);
                    if(empty($aSetting) || !is_array($aSetting))
                        continue;

                    if((int)$aSetting['active_adm'] == 0 || (int)$aSetting['active_pnl'] == 0)
                        continue;

                    $aTypesActive[] = $sSettingType;
                }

                if(empty($aTypesActive))
                    continue;

                /**
                 * An email or a push notification goes to the member's digest, unless one of those settings is important.
                 */
                if(in_array($sDeliveryType, $this->_oModule->_oConfig->getDigestDeliveries()) && !$this->_isSettingImportant($aHandler['id'], $aTypesActive)) {
                    $this->_addDigestItem($iRecipient, (int)$aEvent['id'], $sDeliveryType);
                    continue;
                }

                if($this->_bEventsGroupedDb) {
                    $this->_oModule->_oDb->aggregatorAdd([
                        'profile_id' => $iRecipient,
                        'event_id' => $aEvent['id'],
                        'delivery' => $sDeliveryType
                    ]);
                    continue;
                }

                if(($mixedNotification = $this->_oModule->_oTemplate->$sDeliveryTypeGet($iRecipient, $aEvent)) === false)
                    continue;

                $this->_sendNotification($iRecipient, $aEvent['id'], $sDeliveryType, $mixedNotification);
            }
        }
    }

    protected function _addRecipient($iUser, $sSettingType, &$aRecipients)
    {
        if(!isset($aRecipients[$iUser]))
            $aRecipients[$iUser] = [];

        $aRecipients[$iUser][] = $sSettingType;
    }

    /**
     * Whether a handler's notification is important for one of the setting types: its email and push notification
     * are sent at once. Studio marks it on the email settings.
     */
    protected function _isSettingImportant($iHandlerId, $aSettingTypes)
    {
        if($this->_aSettingsImportant === null) {
            $this->_aSettingsImportant = [];
            foreach($this->_oModule->_oDb->getSettingsImportant() as $aSetting)
                $this->_aSettingsImportant[(int)$aSetting['handler_id'] . '_' . $aSetting['type']] = true;
        }

        foreach($aSettingTypes as $sSettingType)
            if(isset($this->_aSettingsImportant[(int)$iHandlerId . '_' . $sSettingType]))
                return true;

        return false;
    }

    /**
     * The Studio switch of an event's email or push notification, asked once per run: the same event is in many
     * members' digests.
     */
    protected function _isEventDeliveryActive($iEventId, $sDelivery)
    {
        $sKey = $sDelivery . '_' . $iEventId;
        if(count($this->_aEventsDeliveryActive) >= 2 * $this->_iDigestItemsMax)
            $this->_aEventsDeliveryActive = [];
        if(!isset($this->_aEventsDeliveryActive[$sKey]))
            $this->_aEventsDeliveryActive[$sKey] = (bool)$this->_oModule->_oDb->isEventDeliveryActive($iEventId, $sDelivery);

        return $this->_aEventsDeliveryActive[$sKey];
    }

    protected function _getDigestSettings($iProfile, $sDelivery)
    {
        $sKey = $sDelivery . '_' . $iProfile;
        if(!isset($this->_aDigestSettings[$sKey]))
            $this->_aDigestSettings[$sKey] = $this->_oModule->_oConfig->getDigestSettings($this->_oModule->_oDb->digestGetSettings($iProfile, $sDelivery), $sDelivery);

        return $this->_aDigestSettings[$sKey];
    }

    /**
     * Put an email or a push notification in the member's digest, to be sent when their frequency allows.
     */
    protected function _addDigestItem($iProfile, $iEventId, $sDelivery = BX_BASE_MOD_NTFS_DTYPE_EMAIL)
    {
        $mixedSendAt = $this->_oModule->_oConfig->getDigestSendAt($this->_getDigestSettings($iProfile, $sDelivery), $this->getTime());
        if($mixedSendAt === false)
            return false;

        return $this->_oModule->_oDb->digestAdd($iProfile, $iEventId, $mixedSendAt, $sDelivery);
    }

    protected function _processDigests()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        // as for new notifications: 0 is no limit
        $iLimit = (int)getParam($CNF['PARAM_QUEUE_ADD_LIMIT']);

        $iTime = $this->getTime();
        foreach($this->_oModule->_oConfig->getDigestDeliveries() as $sDelivery) {
            $aProfiles = $this->_oModule->_oDb->digestGetProfilesDue($iTime, $iLimit, $sDelivery);
            if(empty($aProfiles) || !is_array($aProfiles))
                continue;

            foreach($aProfiles as $iProfile)
                $this->sendDigest((int)$iProfile, $iTime, $sDelivery);
        }
    }

    /**
     * Send the member everything their email or push digest holds: one email or push notification, or the usual one
     * when only one notification is left. Notifications seen on the site (when the site skips them), turned off in
     * Studio, deleted or hidden by privacy are dropped. Nothing is sent when none is left.
     *
     * @return true when an email or a push notification was sent
     */
    public function sendDigest($iProfile, $iTime = 0, $sDelivery = BX_BASE_MOD_NTFS_DTYPE_EMAIL)
    {
        if(!$iTime)
            $iTime = $this->getTime();

        $oDb = $this->_oModule->_oDb;

        if(!$oDb->digestLock($iProfile, $sDelivery))
            return false;

        try {
            $iSnapshot = $oDb->digestSnapshot($iProfile, $sDelivery, $iTime);
            if(!$iSnapshot)
                return false;

            unset($this->_aDigestSettings[$sDelivery . '_' . $iProfile]);
            $aSettings = $this->_getDigestSettings($iProfile, $sDelivery);
            $iLastRead = $aSettings['skip_seen'] ? $oDb->getLastRead($iProfile) : 0;
            $iBefore = PHP_INT_MAX;
            $aEvents = [];
            while($aSettings['frequency'] != BX_NTFS_DIGEST_NEVER) {
                $aBatch = $oDb->digestReadBatch($iProfile, $sDelivery, $iSnapshot, $iLastRead, $iBefore, $this->_iDigestItemsMax);
                if(!$aBatch)
                    break;
                $iBefore = end($aBatch);
                $aEvents = $this->_getDigestEvents($iProfile, $aBatch, $sDelivery);
                if($aEvents || count($aBatch) < $this->_iDigestItemsMax)
                    break;
            }

            if(!$aEvents) {
                // Everything was seen, removed, hidden or switched off.
                $oDb->digestFinish($iProfile, $sDelivery, $iSnapshot);
                return false;
            }

            $iOlder = count($aBatch) < $this->_iDigestItemsMax ? 0 :
                $oDb->digestReadBatch($iProfile, $sDelivery, $iSnapshot, $iLastRead, $iBefore, 0);
            $sFailure = 'transport rejected delivery';
            try {
                $bSent = $this->_deliverDigest($iProfile, $sDelivery, $aEvents, $iOlder);
            }
            catch(Throwable $oError) {
                // A transport error for one recipient must not stop the rest of the queue.
                // Provider messages may contain credentials or notification content.
                $sFailure = get_class($oError) . ' (' . (int)$oError->getCode() . ')';
                $bSent = false;
            }

            if($bSent === null) {
                $oDb->digestFinish($iProfile, $sDelivery, $iSnapshot);
                return false;
            }

            if(!$bSent) {
                bx_log('bx_notifications', sprintf('Digest %s failed for profile %d (%s).', $sDelivery, $iProfile, $sFailure), BX_LOG_ERR);
                $oDb->digestRetry($iProfile, $sDelivery, $iSnapshot, $iTime);
                return false;
            }

            if(!$oDb->digestFinish($iProfile, $sDelivery, $iSnapshot) || !$oDb->digestSetLastSent($iProfile, $iTime, $sDelivery))
                return false;

            $this->_aDigestSettings[$sDelivery . '_' . $iProfile]['last_sent'] = $iTime;
            return true;
        }
        finally {
            $oDb->digestLock($iProfile, $sDelivery, true);
        }
    }

    // null means the recipient or payload is ineligible. Only transport failures warrant a retry.
    protected function _deliverDigest($iProfile, $sDelivery, $aEvents, $iItemsOlder)
    {
        if($sDelivery == BX_BASE_MOD_NTFS_DTYPE_EMAIL) {
            $aAccount = BxDolProfileQuery::getInstance()->getAccountInfoByProfileId($iProfile);
            if(empty($aAccount['email_confirmed']) || empty($aAccount['receive_updates']) ||
                empty($aAccount['email']) || preg_match('/\(2\)$/', $aAccount['email']))
                return null;
        }
        elseif($sDelivery == BX_BASE_MOD_NTFS_DTYPE_PUSH && !BxDolPush::getObjectInstance())
            return null;

        $sMethod = 'Notification' . bx_gen_method_name($sDelivery);
        if(count($aEvents) == 1 && !$iItemsOlder) {
            $aEvent = reset($aEvents);
            $mixedNotification = $this->_oModule->_oTemplate->{'get' . $sMethod}($iProfile, $aEvent);
        }
        else
            $mixedNotification = $this->_oModule->_oTemplate->{'get' . $sMethod . 'Digest'}($iProfile, $aEvents, count($aEvents) + $iItemsOlder);

        if($mixedNotification === false)
            return null;

        return $this->_oModule->{'send' . $sMethod}($iProfile, $mixedNotification) !== false;
    }

    /**
     * The events of a digest which can be shown to the member, oldest first, passed through getPost.
     */
    protected function _getDigestEvents($iProfile, $aEventIds, $sDelivery)
    {
        $aEvents = [];
        foreach($this->_oModule->_oDb->digestGetEvents($aEventIds) as $aEvent) {
            if(!$this->_isEventDeliveryActive((int)$aEvent['id'], $sDelivery))
                continue;

            if(!empty($aEvent['content']) && is_string($aEvent['content']))
                $aEvent['content'] = unserialize($aEvent['content']);

            // the digest names the content in full: getPost crops its title to the length of a notification's line
            $sCaption = is_array($aEvent['content']) ? ($aEvent['content']['entry_caption'] ?? '') : '';

            $sEvent = $this->_oModule->_oTemplate->getPost($aEvent, ['perform_privacy_check_for' => $iProfile, 'show_real_profile' => false]);
            if(empty($sEvent) || empty($aEvent['content_parsed']))
                continue;

            $aEvent['digest_caption'] = $sCaption;
            $aEvents[] = $aEvent;
        }

        return $aEvents;
    }

    private function _sendNotification($iRecipient, $iEventId, $sDeliveryType, $aNotification)
    {
        /**
         * 'return true' (break) is essential to avoid duplicate sending to the same recipient.
         * Don't send directly if message was successfully queued.
         */
        if($this->_bDeliveryTimeout && $this->_oModule->_oDb->queueAdd([
            'profile_id' => $iRecipient, 
            'event_id' => $iEventId, 
            'delivery' => $sDeliveryType,
            'content' => serialize($aNotification),
            'date' => time()
        ]) !== false)
            return true;

        /**
         * 'return true' (break) is essential to avoid duplicate sending to the same recipient.
         * If a message was sent as 'personal', don't send it by subscription ('follow_member', 'follow_context').
         */
        if($this->_oModule->{'sendNotification' . bx_gen_method_name($sDeliveryType)}($iRecipient, $aNotification) !== false)
            return true;

        return false;
    }
}

/** @} */
