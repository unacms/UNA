<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    MassMailer Mass Mailer
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMassMailerDb extends BxBaseModGeneralDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }
    
    public function copyCampaign($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'campaign_id' => $iCampaignId,
            'date_created' => time(),
            'copy_title' => _t('_bx_massmailer_txt_copy_title')
        );
        $this->query("INSERT INTO `" . $CNF['TABLE_CAMPAIGNS'] . "` (`" . $CNF['FIELD_AUTHOR'] . "`, `" . $CNF['FIELD_TITLE'] . "`, `" . $CNF['FIELD_BODY'] . "`, `" . $CNF['FIELD_SEGMENTS'] . "`, `" . $CNF['FIELD_ADDED'] . "`, `" . $CNF['FIELD_SUBJECT'] . "`, `" . $CNF['FIELD_FROM_NAME'] . "`, `" . $CNF['FIELD_REPLY_TO'] . "`, `" . $CNF['FIELD_PER_ACCOUNT'] . "`) SELECT `" . $CNF['FIELD_AUTHOR'] . "`, CONCAT(`" . $CNF['FIELD_TITLE'] . "`, :copy_title), `" . $CNF['FIELD_BODY'] . "`, `" . $CNF['FIELD_SEGMENTS'] . "`, :date_created, `" . $CNF['FIELD_SUBJECT'] . "`, `" . $CNF['FIELD_FROM_NAME'] . "`, `" . $CNF['FIELD_REPLY_TO'] . "`, `" . $CNF['FIELD_PER_ACCOUNT'] . "` FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = :campaign_id", $aBindings);
        return $this->lastId();
    }
        
    public function sendCampaign($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'campaign_id' => $iCampaignId,
            'date_sent' => time()
        );
        $this->query("UPDATE `" . $CNF['TABLE_CAMPAIGNS'] . "` SET `" . $CNF['FIELD_DATE_SENT'] . "` = :date_sent WHERE `" . $CNF['FIELD_ID'] . "` = :campaign_id", $aBindings);
    }
    
    public function getCampaignInfoById ($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = $this->prepare ("SELECT * FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = ?", $iCampaignId);
        return $this->getRow($sQuery);
    }
    
    public function getSegmentInfoById ($iSegmentId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = $this->prepare ("SELECT * FROM `" . $CNF['TABLE_SEGMENTS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = ?", $iSegmentId);
        return $this->getRow($sQuery);
    }
    
    public function getSegments()
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = $this->prepare ("SELECT `" . $CNF['FIELD_ID'] . "`, `" . $CNF['FIELD_TITLE'] . "` FROM `" . $CNF['TABLE_SEGMENTS'] . "`");
        return $this->getPairs($sQuery, $CNF['FIELD_ID'], $CNF['FIELD_TITLE']);
    }

    /**
     * Emails in a custom segment's list, separated by commas, semicolons or white space.
     */
    public function getSegmentEmails($iSegmentId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sEmails = $this->getOne("SELECT `" . $CNF['FIELD_EMAIL_LIST'] . "` FROM `" . $CNF['TABLE_SEGMENTS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = :id", array('id' => $iSegmentId));

        $aEmails = $sEmails ? preg_split('/[\s,;]+/u', $sEmails, -1, PREG_SPLIT_NO_EMPTY) : false;
        if (!$aEmails)
            return array();

        return array_values(array_unique(preg_grep('/@/', $aEmails)));
    }

    /**
     * Account terms: only the accounts with one of these emails, none for an empty list.
     */
    public function getTermsByEmails($aEmails)
    {
        if (empty($aEmails))
            return " AND 0 ";

        return " AND `ta`.`email` IN (" . $this->implode_escape($aEmails) . ") ";
    }

    /**
     * Account terms: only the profiles of these types.
     */
    public function getTermsByProfileTypes($aTypes)
    {
        return " AND `tp`.`type` IN (" . $this->implode_escape($aTypes) . ")";
    }

    public function getAccountsByTerms($sTerms = "")
    {
        $sSql = "SELECT `ta`.`email`, `tp`.`id` AS `profile_id`, `ta`.`id` as `account_id` FROM `sys_accounts` AS `ta` " . $sTerms . "  WHERE `ta`.`receive_news` <> 0 AND `ta`.`email_confirmed` = 1";
        return $this->getAll($sSql);
    }
    
    public function getAccountsByTermsStat($iDateFrom, $iDateTo, $sTerms = "")
    {
        $aBindings = array(
           'datefrom' => $iDateFrom,
           'dateto' => $iDateTo
       );
        $sSql = "SELECT DATE(FROM_UNIXTIME(`ta`.`added`)) AS `period`, YEAR(FROM_UNIXTIME(`ta`.`added`)) AS `year`, COUNT(*) AS `count` FROM `sys_accounts` AS `ta` " . $sTerms . " WHERE `ta`.`receive_news` <> 0  AND `ta`.`email_confirmed` = 1 AND `ta`.`added` >= :datefrom AND `ta`.`added` <= :dateto GROUP BY `period`, `year` ORDER BY `year`, `period` ASC";
        return $this->getAll($sSql, $aBindings);
    }
    
    public function getAccountsByTermsStatUnsubscribe($iDateFrom, $iDateTo, $sTerms = "")
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
           'datefrom' => $iDateFrom,
           'dateto' => $iDateTo
       );
        $sSql = "SELECT DATE(FROM_UNIXTIME(`tu`.`unsubscribed`)) AS `period`, YEAR(FROM_UNIXTIME(`tu`.`unsubscribed`)) AS `year`, COUNT(*) AS `count` FROM `sys_accounts` AS `ta` INNER JOIN `" . $CNF['TABLE_UNSUBSCRIBE'] . "` AS `tu` ON `tu`.`account_id`=`ta`.`id` " . $sTerms . " WHERE `tu`.`unsubscribed` >= :datefrom AND `tu`.`unsubscribed` <= :dateto GROUP BY `period`, `year` ORDER BY `year`, `period` ASC";
        return $this->getAll($sSql, $aBindings);
    }
    
    public function getAccountsByTermsStatInitValue($iDateFrom, $sTerms)
    {
        $aBindings = array(
            'datefrom' => $iDateFrom
        );
        $sQuery = "SELECT COUNT(`ta`.`id`) AS `count` FROM `sys_accounts` AS `ta` " . $sTerms . " WHERE `ta`.`added` < :datefrom ";
        return $this->getOne($sQuery, $aBindings);
    }
    
    public function getAccountsByTermsStatInitValueUnsubscribe($iDateFrom, $sTerms)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'datefrom' => $iDateFrom
        );
        $sQuery = "SELECT COUNT(`tu`.`id`) AS `count` FROM `sys_accounts` AS `ta` INNER JOIN `" . $CNF['TABLE_UNSUBSCRIBE'] . "` AS `tu` ON `tu`.`account_id`=`ta`.`id` " . $sTerms . " WHERE `tu`.`unsubscribed` < :datefrom ";
        return $this->getOne($sQuery, $aBindings);
    }
    
    /**
     * The code of a new letter. The letter is stored for a queued letter only: a test letter is not
     * a letter of the campaign, and a recipient who got one must still get the real one.
     */
    public function addLetter($iCampaignId, $sEmail, $bAdd = true)
    {
        $iTime = time();
        // Two profiles can share an email and be queued in the same second.
        $sCode = bin2hex(random_bytes(16));
        if (!$bAdd)
            return $sCode;

        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'campaign_id' => $iCampaignId,
            'email' => $sEmail,
            'date_sent' => $iTime,
            'code' => $sCode,
        );
        $this->query("INSERT INTO `" . $CNF['TABLE_LETTERS'] . "` (`" . $CNF['FIELD_CAMPAIGN_ID'] . "`, `" . $CNF['FIELD_EMAIL'] . "`, `" . $CNF['FIELD_DATE_SENT'] . "`, `" . $CNF['FIELD_HASH'] . "`) VALUES (:campaign_id, :email, :date_sent, :code)", $aBindings);
        return $sCode;
    }
    
    public function updateDateSeenForLetter($sCode)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'code' => $sCode,
            'date_seen' => time()
        );
        $this->query("UPDATE `" . $CNF['TABLE_LETTERS'] . "` SET `" . $CNF['FIELD_DATE_SEEN'] . "` = :date_seen WHERE `" . $CNF['FIELD_HASH'] . "` = :code", $aBindings);
    }
    
    public function deleteCampaignData($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'campaign_id' => $iCampaignId
        );
        //--- The letters of the campaign which are still waiting in the email queue. The queue has no
        //--- campaign of its own: a queued letter carries the hash of its letter in the markers it is
        //--- stored with, and that is what ties it to the campaign.
        $this->query("DELETE `q` FROM `sys_queue_email` AS `q` INNER JOIN `" . $CNF['TABLE_LETTERS'] . "` AS `l` ON `q`.`params` LIKE CONCAT('%', `l`.`" . $CNF['FIELD_HASH'] . "`, '%') WHERE `l`.`" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id", $aBindings);
        $this->query("DELETE FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id", $aBindings);
        $this->query("DELETE FROM `" . $CNF['TABLE_LINKS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id", $aBindings);
        $this->query("DELETE FROM `" . $CNF['TABLE_UNSUBSCRIBE'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id", $aBindings);
    }
    
    public function getClicksByCampaignId ($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = $this->prepare ("SELECT `" . $CNF['FIELD_LINK'] . "`, `" . $CNF['FIELD_TITLE'] . "`, COUNT( `" . $CNF['FIELD_ID'] . "`) AS `click_count`, MAX( `" . $CNF['FIELD_DATE_CLICK'] . "`) AS `last_click` FROM `" . $CNF['TABLE_LINKS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = ? AND `" . $CNF['FIELD_DATE_CLICK'] . "` > 0 GROUP BY `" . $CNF['FIELD_LINK'] . "`, `" . $CNF['FIELD_TITLE'] . "` ORDER BY COUNT( `" . $CNF['FIELD_ID'] . "`)  DESC", $iCampaignId);
        return $this->getAll($sQuery);
    }
    
    public function getStatByCampaignId ($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
         $aBindings = array(
            'campaign_id' => $iCampaignId
        );
        $q = "
        SELECT COUNT(*) AS `count`, 'total' AS `title` FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id UNION
        SELECT COUNT(*), 'seen' FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id AND `" . $CNF['FIELD_DATE_SEEN'] . "` > 0 UNION
        SELECT COUNT(*), 'clicked' FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id AND `" . $CNF['FIELD_DATE_CLICK'] . "` > 0 UNION 
        SELECT COUNT(*), 'unsubscribed' FROM `" . $CNF['TABLE_UNSUBSCRIBE'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id 
        ";
        return $this->getPairs($q, 'title', 'count', $aBindings);
    }
    
    public function getLetterByCode ($sCode)
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = $this->prepare ("SELECT * FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_HASH'] . "` = ?", $sCode);
        return $this->getRow($sQuery);
    }
    
    public function getQueuedLetterCounts($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sEmail = $CNF['FIELD_EMAIL'];
        $sQuery = "SELECT `" . $sEmail . "`, COUNT(*) AS `queued` FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` = :campaign_id GROUP BY `" . $sEmail . "`";
        return $this->getPairs($sQuery, $sEmail, 'queued', ['campaign_id' => $iCampaignId]);
    }

    public function discardUnqueuedLetter($iCampaignId, $sCode)
    {
        $aConfig = $this->_oConfig->CNF;
        $aParams = ['campaign_id' => $iCampaignId, 'code' => $sCode];
        $sWhere = " WHERE `" . $aConfig['FIELD_CAMPAIGN_ID'] . "` = :campaign_id AND ";
        $this->query("DELETE FROM `" . $aConfig['TABLE_LETTERS'] . "`" . $sWhere . "`" . $aConfig['FIELD_HASH'] . "` = :code", $aParams);
        $this->query("DELETE FROM `" . $aConfig['TABLE_LINKS'] . "`" . $sWhere . "`" . $aConfig['FIELD_LETTER_HASH'] . "` = :code", $aParams);
    }

    public function isCampaignExists($iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sQuery = "SELECT COUNT(*) FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = :campaign_id";

        return (int)$this->getOne($sQuery, array('campaign_id' => $iCampaignId)) > 0;
    }

    /**
     * The name of the lock which keeps two runs of one campaign apart. Lock names belong to the
     * database server, not to a database, so the name carries this site's database; 64 characters
     * at most (MySQL), so 40 hex digits of the digest: a name, not a secret.
     */
    protected function _campaignLockName($iCampaignId)
    {
        return 'bx_massmailer_' . substr(hash('sha256', BX_DATABASE_NAME . "\0" . (int)$iCampaignId), 0, 40);
    }

    /**
     * Take the campaign's lock for this connection: the server lets it go when the connection ends,
     * however the run ended, so a run which died does not keep the campaign from being queued again.
     * @param int $iWait seconds to wait for it
     * @return bool whether this connection holds it now (also when it already did)
     */
    public function lockCampaign($iCampaignId, $iWait = 0)
    {
        return (int)$this->getOne("SELECT GET_LOCK(:name, :wait)", array('name' => $this->_campaignLockName($iCampaignId), 'wait' => (int)$iWait)) === 1;
    }

    public function unlockCampaign($iCampaignId)
    {
        return (int)$this->getOne("SELECT RELEASE_LOCK(:name)", array('name' => $this->_campaignLockName($iCampaignId))) === 1;
    }
    
    public function addLink($sLetterHash, $sLink, $sTitle, $iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        $sCode = md5($sLetterHash . $sLink . $sTitle);
        $aBindings = array(
            'letter_hash' => $sLetterHash,
            'hash' => $sCode,
            'link' => $sLink,
            'title' => $sTitle,
            'campaign_id' => $iCampaignId,
        );
        $this->query("INSERT INTO `" . $CNF['TABLE_LINKS'] . "` (`" . $CNF['FIELD_LETTER_HASH'] . "`, `" . $CNF['FIELD_HASH'] . "`, `" . $CNF['FIELD_LINK'] . "`, `" . $CNF['FIELD_TITLE'] . "`, `" . $CNF['FIELD_CAMPAIGN_ID'] . "`) VALUES (:letter_hash, :hash, :link, :title, :campaign_id)", $aBindings);
        return $sCode;
    }
    
    public function updateDateClickForLink($sCode)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'code' => $sCode,
            'date_click' => time()
        );
        $this->query("UPDATE `" . $CNF['TABLE_LINKS'] . "` SET `" . $CNF['FIELD_DATE_CLICK'] . "` = :date_click WHERE `" . $CNF['FIELD_HASH'] . "` = :code", $aBindings);
        $aData = $this->getRow("SELECT * FROM `" . $CNF['TABLE_LINKS'] . "` WHERE `" . $CNF['FIELD_HASH'] . "` = :code", array('code' => $sCode));
        if (isset($aData[$CNF['FIELD_LETTER_HASH']]) && isset($aData[$CNF['FIELD_LINK']])){
            $aBindings['code'] = $aData[$CNF['FIELD_LETTER_HASH']];
            if ($aData[$CNF['FIELD_LETTER_HASH']] != '')
                $this->query("UPDATE `" . $CNF['TABLE_LETTERS'] . "` SET `" . $CNF['FIELD_DATE_CLICK'] . "` = :date_click WHERE `" . $CNF['FIELD_HASH'] . "` = :code", $aBindings);

            return $aData[$CNF['FIELD_LINK']];
        }
        return '';
    }
    
    
    public function updateUnsubscribe($iAccountId, $iValue, $iCampaignId)
    {
        $CNF = &$this->_oConfig->CNF;
        if ($iValue != 1){
            $aBindings = array(
                'account_id' => $iAccountId,
                'campaign_id' => $iCampaignId,
                'date_unsubscribed' => time()
            );
            $this->query("INSERT INTO `" . $CNF['TABLE_UNSUBSCRIBE'] . "` (`" . $CNF['FIELD_DATE_UNSUBSCRIBED'] . "`, `" . $CNF['FIELD_ACCOUNT_ID'] . "`, `" . $CNF['FIELD_CAMPAIGN_ID'] . "`) VALUES (:date_unsubscribed, :account_id, :campaign_id)", $aBindings);
        }
        else{
            $aBindings = array(
                'account_id' => $iAccountId
            );
            $this->query("DELETE FROM `" . $CNF['TABLE_UNSUBSCRIBE'] . "` WHERE `" . $CNF['FIELD_ACCOUNT_ID'] . "` = :account_id", $aBindings);
        }
    }
    
    public function deleteOldCampagns($iDayBefore)
    {
        $CNF = &$this->_oConfig->CNF;
        $aBindings = array(
            'time_from' => (time() - $iDayBefore * 86400)
        );
        $aTmp = $this->getColumn("SELECT `" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `" . $CNF['FIELD_DATE_SENT'] . "` < :time_from AND `" . $CNF['FIELD_DATE_SENT'] . "` > 0", $aBindings);
        if (count($aTmp) > 0){
            $sIdList = $this->implode_escape($aTmp);
            $this->query("DELETE FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` IN (" . $sIdList . ")", []);
            $this->query("DELETE FROM `" . $CNF['TABLE_LINKS'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` IN (" . $sIdList . ")", []);
            $this->query("DELETE FROM `" . $CNF['TABLE_UNSUBSCRIBE'] . "` WHERE `" . $CNF['FIELD_CAMPAIGN_ID'] . "` IN (" . $sIdList . ")", []);
            $this->query("DELETE FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `" . $CNF['FIELD_ID'] . "` IN (" . $sIdList . ")", []);
        }
    }
}

/** @} */
