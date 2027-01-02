<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Events Events
 * @ingroup     UnaModules
 *
 * @{
 */

class BxEventsPrivacyNotifications extends BxBaseModGroupsPrivacyNotifications
{
    function __construct($aOptions, $oTemplate = false)
    {
    	$this->MODULE = 'bx_events';
        parent::__construct($aOptions, $oTemplate);
    }

    // Replace only this attendee's standard reminder. Other alerts retain their original audience.
    protected function checkNotificationAudience($aNotification, $iViewerId)
    {
        if (!parent::checkNotificationAudience($aNotification, $iViewerId))
            return false;

        if ($aNotification['action'] !== 'reminder' || $aNotification['type'] !== $this->MODULE)
            return true;

        $aChoice = $this->_oModule->_oDb->getReminderChoice($aNotification['object_owner_id'], $iViewerId);
        return !isset($aChoice['hours']);
    }
}

/** @} */
