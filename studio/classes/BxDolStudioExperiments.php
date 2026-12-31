<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolStudioExperiments extends BxTemplStudioWidget
{
    protected $sNotice = '';
    protected $sSelected = '';

    public function __construct()
    {
        parent::__construct('experiments');
        $this->sPage = ($_GET['page'] ?? '') === 'updates' ? 'updates' : 'settings';
        $sName = $_GET['edit'] ?? '';
        if(BxDolExperiments::isValidName($sName))
            $this->sSelected = $sName;
    }

    public function isAccessAllowed()
    {
        return $this->bPage && isAdmin() && BxDolStudioRolesUtils::getInstance()->isActionAllowed('use configuration');
    }

    public function checkAction()
    {
        if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
            return false;

        if(!$this->isAccessAllowed())
            return self::getAccessDeniedError();
        if(!self::isWriteRequest())
            return self::getWriteRequestError();

        $this->sNotice = $this->sPage === 'updates' ? $this->saveChannel() : $this->saveFlag();
        return false;
    }

    protected function saveChannel()
    {
        $sChannel = $_POST['channel'] ?? '';
        if(!in_array($sChannel, ['stable', 'beta', 'dev'], true))
            return '_adm_exp_error';

        if(getParam('sys_upgrade_channel') !== $sChannel) {
            if(!setParam('sys_upgrade_channel', $sChannel))
                return '_adm_exp_error';
            BxDolDb::getInstance()->cacheParams(true);
        }

        return '_adm_exp_saved';
    }

    protected function saveFlag()
    {
        $sName = $_POST['feature'] ?? '';
        $sMode = $_POST['availability'] ?? '';
        $sPercent = $_POST['percent_b'] ?? '';
        if(!BxDolExperiments::isValidName($sName) || !in_array($sMode, ['off', 'on', 'test'], true)
            || !is_string($sPercent) || !preg_match('/^[1-9][0-9]?$/D', $sPercent))
            return '_adm_exp_error';

        $bNew = $this->sSelected === '';
        if(($bNew && isset($_GET['edit'])) || (!$bNew && ($sName !== $this->sSelected || !BxDolExperimentsQuery::getFlag($sName))))
            return '_adm_exp_error';

        if(($_POST['remove'] ?? '') === 'on') {
            if($bNew || !BxDolExperimentsQuery::remove($sName))
                return '_adm_exp_error';

            $this->sSelected = '';
            return '_adm_exp_saved';
        }

        $iResult = BxDolExperimentsQuery::save($sName, $sMode, (int)$sPercent, $bNew);
        if($iResult === false)
            return '_adm_exp_error';
        if($bNew && !$iResult)
            return '_adm_exp_duplicate';

        $this->sSelected = $sName;
        return '_adm_exp_saved';
    }
}
