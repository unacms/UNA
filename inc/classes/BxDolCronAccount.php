<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolCronAccount extends BxDolCron
{
    protected $_aParseParams;

    public function __construct()
    {
        parent::__construct();

        $this->_aParseParams = array(
            'site_title' => getParam('site_title')
        );
    }

    public function processing()
    {
        set_time_limit(0);
        ignore_user_abort();

        /* password expired soon email */
        bx_import('BxTemplAcl');

        $oAclDb = BxDolAclQuery::getInstance();

        $aEmails = [];
        $aMemberships = [];
        $oAclDb->getLevels(['type' => 'password_expired_notify'], $aMemberships, false);

        foreach($aMemberships as $aMembership) {
            $aProfiles = $oAclDb->getProfilesByMembership([$aMembership['id']], [
                'password_expired' => $aMembership['password_expired'], 
                'password_expired_notify' => $aMembership['password_expired_notify']
            ]);

            foreach($aProfiles as $aProfile) {
                if(in_array($aProfile['email'], $aEmails))
                    continue;

                $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate('t_AccountPasswordExpired', [
                    'expired_date' => date('d.m.Y', $aProfile['password_expired'])
                ]);

                sendMail($aProfile['email'], $aTemplate['Subject'], $aTemplate['Body'], $aProfile['id']);
                $aEmails[] = $aProfile['email'];                
            }
        }

        $this->processAccountNotifications((int)date('N'));
    }

    protected function processAccountNotifications($iWeekday)
    {
        if (getParam('enable_notification_account') === 'on') {
            $this->processNewlyJoined();
            if (!empty($this->_aParseParams['account_count']) && !empty($this->_aParseParams['account_output']))
                $this->notifyStaff(BxDolEmailTemplates::getInstance()->parseTemplate('t_Account', $this->_aParseParams));
        }

        $sFrequency = getParam('sys_account_pending_reminder');
        if ($sFrequency !== 'daily' && !($sFrequency === 'weekly' && $iWeekday === 1))
            return;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_accounts'))
            return;

        $aItems = [];
        foreach (BxDolAccountQuery::getInstance()->getPendingAccountIds() as $iId) {
            // Respect the account confirmation hook before listing a candidate.
            $oAccount = BxDolAccount::getInstance($iId);
            if (!$oAccount || !$oAccount->isConfirmed())
                continue;

            $aItems[] = ['id' => (int)$iId, 'name' => htmlspecialchars($oAccount->getInfo()['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')];
        }
        if (!$aItems)
            return;

        $sUrl = BxDolModule::getInstance('bx_accounts')->_oConfig->CNF['URL_MANAGE_ADMINISTRATION'];
        $this->notifyStaff(BxDolEmailTemplates::getInstance()->parseTemplate('t_PendingAccounts', [
            'pending_accounts' => BxDolTemplate::getInstance()->parseHtmlByName('et_pending_accounts.html', ['bx_repeat:items' => $aItems]),
            'pending_url' => bx_html_attribute(bx_append_url_params(bx_absolute_url(BxDolPermalinks::getInstance()->permalink($sUrl)), ['filter1' => BX_PROFILE_STATUS_PENDING])),
        ]), true);
    }

    protected function notifyStaff($aTemplate, $bPending = false)
    {
        if (empty($aTemplate))
            return;

        $aPage = $bPending ? BxDolPageQuery::getPageObject('bx_accounts_administration') : [];
        if ($bPending && empty($aPage['visible_for_levels']))
            return;

        $aSent = [];
        $aProfiles = BxDolAclQuery::getInstance()->getProfilesByMembership([MEMBERSHIP_ID_MODERATOR, MEMBERSHIP_ID_ADMINISTRATOR]);
        foreach ($aProfiles as $aProfile) {
            $oProfile = BxDolProfile::getInstance($aProfile['id']);
            if (!$oProfile)
                continue;
            if ($bPending && (!$oProfile->isActive() || !BxDolAcl::getInstance()->isMemberLevelInSet($aPage['visible_for_levels'], $oProfile->id())))
                continue;

            $oAccount = $oProfile->getAccountObject();
            if (!$oAccount || !$oAccount->isConfirmed())
                continue;

            // Staff notifications use the account's updates preference, not its newsletter subscription.
            $aAccount = $oAccount->getInfo();
            if ((int)$aAccount['receive_updates'] !== 1 || isset($aSent[$aAccount['email']]))
                continue;

            if (sendMail($aAccount['email'], $aTemplate['Subject'], $aTemplate['Body'], $aProfile['id']))
                $aSent[$aAccount['email']] = true;
        }
    }

    protected function processNewlyJoined()
    {
        unset($this->_aParseParams['account_count'], $this->_aParseParams['account_output']);
        $aAccounts = BxDolAccountQuery::getInstance()->getAccounts(array('type' => 'by_join_date', 'date' => time() - 86400));
        if(empty($aAccounts) || !is_array($aAccounts))
            return;

        $iAccounts = 0;
        $aTmplVarsItems = array();
        foreach($aAccounts as $aAccount) {
            // only confirmed accounts, unconfirmed ones are mostly spam
            $oAccount = BxDolAccount::getInstance($aAccount['id']);
            if(!$oAccount || !$oAccount->isConfirmed())
                continue;

            $oProfile = BxDolProfile::getInstance($aAccount['profile_id']);
            if(!$oProfile)
                continue;

            $sUrl = $oProfile->getUrl();
            $bUrl = $oProfile->getModule() != 'system';

            $sTitle = $oProfile->getDisplayName();

            $sThumbUrl = $oProfile->getThumb();
            $bThumbUrl = $oProfile->hasImage();

            $aTmplVarsItems[] = array(
                'bx_if:show_thumb_image' => array(
                    'condition' => $bThumbUrl,
                    'content' => array(
                        'thumb_url' => $sThumbUrl
                    )
                ),
                // the letter avatar of the notification emails: email clients block the SVG no-picture image
                'bx_if:show_thumb_letter' => array(
                    'condition' => !$bThumbUrl,
                    'content' => array(
                        'thumb_letter' => BxTemplFunctions::getInstance()->getEmailLetterAvatar($oProfile)
                    )
                ),
                'bx_if:show_title_link' => array(
                    'condition' => $bUrl,
                    'content' => array(
                        'content_url' => $sUrl,
                        'content_title' => $sTitle
                    )
                ),
                'bx_if:show_title_text' => array(
                    'condition' => !$bUrl,
                    'content' => array(
                        'content_title' => $sTitle
                    )
                ),
                'email' => htmlspecialchars($aAccount['email']),
                'email_attr' => bx_html_attribute($aAccount['email'])
            );

            $iAccounts += 1;
        }

        if(empty($aTmplVarsItems))
            return;

        $this->_aParseParams['account_count'] = $iAccounts;
        $this->_aParseParams['account_output'] = BxDolTemplate::getInstance()->parseHtmlByName('et_account.html', array(
            'bx_repeat:items' => $aTmplVarsItems
        ));
    }
}

/** @} */
