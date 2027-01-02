<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    FacebookConnect Facebook Connect
 * @ingroup     UnaModules
 *
 * @{
 */

class BxFaceBookConnectDb extends BxBaseModConnectDb
{
    /**
     * Constructor.
     */
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    /**
     * Process big number
     *
     * @param $mValue mixed
     * @return integer
     */
    function _processBigNumber($mValue)
    {
        return preg_replace('/[^0-9]/', '', $mValue);
    }

    /**
     * Check fb profile id
     *
     * @param $iFbUid integer
     * @return integer
     */
    function getProfileId($iFbUid)
    {
        $iFbUidCopy = (int) $iFbUid;
        $iFbUid = $this -> _processBigNumber($iFbUid);


        //-- handle 64 bit number on 32bit system ( will need remove it in a feature version)--//
        if($iFbUidCopy != $iFbUid) {
            //update id
            $sQuery = $this -> prepare("UPDATE `{$this -> sTablePrefix}accounts` SET `fb_profile` = ?
                WHERE `fb_profile` = ?", $iFbUid, $iFbUidCopy);

            $this -> query($sQuery);
        }
        //--

        //-- new auth method --//
        $sQuery = $this -> prepare("SELECT `id_profile` FROM `{$this -> sTablePrefix}accounts` WHERE
            `fb_profile` = ? LIMIT 1", $iFbUid);

        $iProfileId = $this -> getOne($sQuery);
        //--

        return $iProfileId;
    }

    function getRemoteProfileId($iLocalId)
    {
        $sQuery = $this->prepare ("SELECT `fb_profile` FROM `{$this -> sTablePrefix}accounts` WHERE `id_profile` = ? LIMIT 1", (int)$iLocalId);
        return $this->getOne($sQuery);
    }

    /**
     *  Save new Fb uid
     *
     * @param $iProfileId integer
     * @param $iFbUid integer
     * @return void
     */
    function saveRemoteId($iProfileId, $iFbUid)
    {
        $iFbUid = $this -> _processBigNumber($iFbUid);
        $iProfileId = (int) $iProfileId;

        $sQuery = $this -> prepare("REPLACE INTO `{$this -> sTablePrefix}accounts`
                    SET `id_profile` = ?, `fb_profile` = ?", $iProfileId, $iFbUid);

        return $this -> query($sQuery);
    }

    /** Only link a new account. Never replace a link made while the visitor was registering. */
    public function linkNewAccount(int $iProfileId, string $sUid): bool
    {
        return 1 === (int)$this->query("INSERT INTO `{$this->sTablePrefix}accounts` (`id_profile`, `fb_profile`)
            SELECT :profile, :uid FROM DUAL WHERE NOT EXISTS
            (SELECT 1 FROM `{$this->sTablePrefix}accounts` WHERE `fb_profile` = :remote OR `id_profile` = :local)",
            ['profile' => $iProfileId, 'uid' => $sUid, 'remote' => $sUid, 'local' => $iProfileId]);
    }

    /**
     * Delete Fb's uid
     *
     * @param $iProfileId integer
     * @return void
     */
    function deleteRemoteAccount($iProfileId)
    {
        $iProfileId = (int) $iProfileId;
        $sQuery = $this -> prepare("DELETE FROM `{$this -> sTablePrefix}accounts`
            WHERE `id_profile` = ?", $iProfileId);

        return $this -> query($sQuery);
    }
}

/** @} */
