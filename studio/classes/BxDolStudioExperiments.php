<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolStudioExperiments extends BxTemplStudioWidget
{
    public const URL = BX_DOL_URL_STUDIO . 'experiments.php';
    protected $sNotice = '';
    protected $sSelected = '';

    public function __construct()
    {
        parent::__construct('experiments');
        $this->sPage = ($_GET['page'] ?? '') === 'updates' ? 'updates' : 'settings';
        $sName = $_GET['edit'] ?? '';
        if (BxDolExperiments::isValidName($sName)) {
            $this->sSelected = $sName;
        }
    }

    public function isAccessAllowed()
    {
        return $this->bPage && isAdmin() && !empty($this->aPage['wid_type']) && parent::isAccessAllowed();
    }

    public function getPageMenu($aMenu = [], $aMarkers = [])
    {
        return parent::getPageMenu([
            [
                'name' => 'settings', 'icon' => 'mi-cog.svg', 'icon_bg' => true,
                'link' => self::URL, 'title' => _t('_adm_exp_features'), 'selected' => $this->sPage === 'settings'
            ],
            [
                'name' => 'updates', 'icon' => 'mi-str-updates.svg', 'icon_bg' => true,
                'link' => self::URL . '?page=updates', 'title' => _t('_adm_exp_updates'), 'selected' => $this->sPage === 'updates'
            ]
        ]);
    }

    protected function getSettings()
    {
        return (new BxTemplStudioExperiments())->getSettings($this->sSelected, $this->sNotice);
    }

    protected function getUpdates()
    {
        return (new BxTemplStudioExperiments())->getUpdates($this->sNotice);
    }

    public function checkAction()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!$this->isAccessAllowed()) {
                return self::getAccessDeniedError();
            }
            if (!self::isWriteRequest()) {
                return self::getWriteRequestError();
            }

            $this->sNotice = $this->sPage === 'updates' ? $this->saveChannel() : $this->saveFlag();
        }

        return false;
    }

    protected function saveChannel()
    {
        $sChannel = $_POST['channel'] ?? '';
        if (!in_array($sChannel, ['stable', 'beta', 'dev'], true)) {
            return '_adm_exp_error';
        }

        $sPrevious = getParam('sys_upgrade_channel');
        if ($sPrevious !== $sChannel) {
            if (!setParam('sys_upgrade_channel', $sChannel)) {
                return '_adm_exp_error';
            }
            BxDolDb::getInstance()->cacheParams(true);
            BxDolAdminLog::record([
                'source' => 'studio', 'object_type' => 'option', 'object_id' => 'sys_upgrade_channel', 'action' => 'save',
                'before' => ['type' => 'select', 'value' => $sPrevious],
                'after' => ['type' => 'select', 'value' => $sChannel]
            ]);
        }

        return '_adm_exp_saved';
    }

    protected function saveFlag()
    {
        $sName = $_POST['feature'] ?? '';
        $sMode = $_POST['availability'] ?? '';
        $sPercent = $_POST['percent_b'] ?? '';
        if (!BxDolExperiments::isValidName($sName) || !in_array($sMode, ['off', 'on', 'test'], true)
            || !is_string($sPercent) || !preg_match('/^[1-9]\d?$/D', $sPercent)) {
            return '_adm_exp_error';
        }

        $bNew = !isset($_GET['edit']);
        if (!$bNew && ($sName !== $this->sSelected || !BxDolExperimentsQuery::getFlag($sName))) {
            return '_adm_exp_error';
        }

        return ($_POST['remove'] ?? '') === 'on'
            ? $this->removeFlag($sName, $bNew)
            : $this->storeFlag($sName, $sMode, (int)$sPercent, $bNew);
    }

    protected function removeFlag($sName, $bNew)
    {
        $aBefore = BxDolExperimentsQuery::getFlag($sName);
        if ($bNew || !BxDolExperimentsQuery::remove($sName)) {
            return '_adm_exp_error';
        }

        $this->recordFlag($sName, 'delete', $aBefore, []);
        $this->sSelected = '';
        return '_adm_exp_saved';
    }

    protected function storeFlag($sName, $sMode, $iPercent, $bNew)
    {
        $aBefore = $bNew ? [] : BxDolExperimentsQuery::getFlag($sName);
        $iResult = BxDolExperimentsQuery::save($sName, $sMode, $iPercent, $bNew);
        if ($iResult === false) {
            return '_adm_exp_error';
        }
        if ($bNew && !$iResult) {
            return '_adm_exp_duplicate';
        }

        if ($iResult) {
            $this->recordFlag($sName, $bNew ? 'create' : 'save', $aBefore, [
                'name' => $sName, 'mode' => $sMode, 'percent_b' => $iPercent
            ]);
        }

        $this->sSelected = $sName;
        return '_adm_exp_saved';
    }

    protected function recordFlag($sName, $sAction, $aBefore, $aAfter)
    {
        BxDolAdminLog::record([
            'source' => 'studio', 'object_type' => 'experiment', 'object_id' => $sName,
            'action' => $sAction, 'before' => $aBefore, 'after' => $aAfter
        ]);
    }
}
