<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * A manual update follows one channel to a fixed destination. The successful
 * patch's module check runs in a fresh process with the new core loaded.
 */
class BxDolUpgradeSeries extends BxDolUpgrader
{
    public function state()
    {
        $aState = json_decode((string)getParam('sys_upgrade_series', false), true);
        foreach (['channel', 'target', 'from', 'next', 'status'] as $sKey)
            if (!is_string($aState[$sKey] ?? null))
                return [];

        return $aState;
    }

    protected function saveState($aState)
    {
        $sValue = $aState ? json_encode($aState) : '';
        setParam('sys_upgrade_series', $sValue);
        BxDolDb::getInstance()->cacheParams(true);
        if (getParam('sys_upgrade_series', false) !== $sValue)
            throw new RuntimeException('Failed to persist core update progress');
    }

    protected function appUpdates()
    {
        return BxDolStudioInstallerUtils::getInstance()->checkUpdates();
    }

    public function pending()
    {
        $oCron = BxDolCronQuery::getInstance();
        return $oCron->isTransientJobService('sys_perform_upgrade') || $oCron->isTransientJobService('sys_perform_upgrade_modules');
    }

    public function advance($bCron = false, $bCancel = false, $sRequested = null)
    {
        $this->setError(false);
        $oCron = BxDolCronQuery::getInstance();
        if (!$oCron->lockUpgradeSeries()) {
            $this->setError(_t('_adm_dbd_msg_update_busy'));
            return false;
        }

        try {
            $aState = $this->state();
            if (!$bCron && (!is_string($sRequested) || !$sRequested || ($aState && $sRequested !== $aState['target']))) {
                $this->setError(_t('_sys_upgrade_patch_invalid'));
                return false;
            }
            if ($bCancel) {
                $this->saveState([]);
                return true;
            }

            $sCurrent = bx_get_ver();
            if ($bCron && (!$aState || $aState['status'] !== 'queued' || $aState['next'] !== $sCurrent))
                return true;

            if ($this->pending()) {
                $this->setError(_t('_adm_dbd_msg_update_busy'));
                return false;
            }

            if (BX_DOL_VERSION !== $sCurrent)
                return $this->pause($aState, '_sys_upgrade_db_and_files_versions_different');
            if ($aState && $sCurrent === $aState['target']) {
                $this->saveState([]);
                return true;
            }

            $sChannel = getParam('sys_upgrade_channel', false);
            if (!in_array($sChannel, ['stable', 'beta'], true))
                return $this->pause($aState, '_sys_upgrade_dev_channel');
            if ($aState && ($aState['channel'] !== $sChannel || !in_array($sCurrent, [$aState['from'], $aState['next']], true)))
                return $this->pause($aState, '_sys_upgrade_patch_invalid');

            $aInfo = $this->getVersionUpdateInfo($sChannel);
            $sTarget = $aState['target'] ?? $aInfo['latest_version'] ?? '';
            $sNext = $aInfo['patch']['ver'] ?? '';
            if (!$aInfo)
                return $this->pause($aState, '_sys_upgrade_get_version_info_failed');
            if ((!$bCron && $sRequested !== $sTarget) || !$this->validStep($sCurrent, $sNext, $sTarget, $aInfo['latest_version']))
                return $this->pause($aState, '_sys_upgrade_patch_invalid');

            $bStarted = !empty($aState);
            $aState = ['channel' => $sChannel, 'target' => $sTarget, 'from' => $sCurrent, 'next' => $sNext];
            $aApps = $this->appUpdates();
            if (!is_array($aApps))
                return $this->pause($bStarted ? $aState : [], '_adm_dbd_msg_update_catalog');
            if ($aApps) {
                $this->saveState($aState + ['status' => 'apps']);
                return true;
            }

            // Persist the expected result before a worker can take the transient job.
            $this->saveState($aState + ['status' => 'queued']);
            $bPrepared = false;
            try {
                $bPrepared = $this->prepareStep(false, false, $aInfo);
                return $bPrepared;
            } finally {
                // A failed first attempt must not suspend ordinary automatic updates.
                if (!$bPrepared)
                    $this->saveState($bStarted ? $aState + ['status' => 'paused'] : []);
            }
        } finally {
            $oCron->unlockUpgradeSeries();
        }
    }

    protected function validStep($sCurrent, $sNext, $sTarget, $sLatest)
    {
        foreach ([$sNext, $sTarget, $sLatest] as $sVersion)
            if (!is_string($sVersion) || !preg_match('/^\d+\.\d+\.\d+(?:-(?:A|B|RC)\d+)?$/D', $sVersion))
                return false;

        // PHP recognizes lowercase a/b as alpha/beta. Uppercase A1 and B1 otherwise compare equal.
        [$sCurrent, $sNext, $sTarget, $sLatest] = array_map('mb_strtolower', [$sCurrent, $sNext, $sTarget, $sLatest]);
        return version_compare($sCurrent, $sNext, '<') && version_compare($sNext, $sTarget, '<=')
            && version_compare($sTarget, $sLatest, '<=');
    }

    protected function pause($aState, $sError)
    {
        if ($aState) {
            $aState['status'] = 'paused';
            $this->saveState($aState);
        }
        $this->setError(_t($sError));
        return false;
    }
}
