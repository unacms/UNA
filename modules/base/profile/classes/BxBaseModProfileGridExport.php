<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** Opt-in CSV actions for account-backed profile administration grids. */
trait BxBaseModProfileGridExport
{
    protected function _init()
    {
        parent::_init();
        if (!isAdmin() || $this->_bIsApi) {
            unset($this->_aOptions['actions_bulk']['export_selected_profiles']);
            unset($this->_aOptions['actions_independent']['export_all_profiles']);
        }
    }

    private function canExport(bool $bAll): bool
    {
        if (!isAdmin() || $this->_sObject !== $this->_oModule->_oConfig->CNF['OBJECT_GRID_ADMINISTRATION']) {
            return false;
        }

        return $bAll ? !empty($this->_aOptions['actions_independent']['export_all_profiles']['active'])
            : !empty($this->_aOptions['actions_bulk']['export_selected_profiles']['active']);
    }

    private function validSelection($aIds): bool
    {
        if (!is_array($aIds) || !$aIds || count($aIds) > 1000) {
            return false;
        }

        foreach ($aIds as $sId) {
            if (!is_string($sId) || !preg_match('/^[1-9]\d{0,9}$/D', $sId) || (int)$sId > 4294967295) {
                return false;
            }
        }

        return true;
    }

    public function performActionExportAllProfiles()
    {
        if (!$this->canExport(true)) {
            echoJson([]);
            return;
        }

        $this->showExportForm('all', '_sys_profile_export_all');
    }

    public function performActionExportSelectedProfiles()
    {
        if (!$this->canExport(false) || !$this->validSelection($aIds = bx_get('ids'))) {
            echoJson([]);
            return;
        }

        $this->showExportForm(implode(',', $aIds), '_sys_profile_export_selected');
    }

    private function showExportForm(string $sSelection, string $sTitle)
    {
        $sId = $this->_sObject . '_export';
        $aInputs = ['selection' => ['type' => 'hidden', 'name' => 'selection', 'value' => $sSelection]];
        $aFields = $this->_oModule->_oDb->getProfileExportFields();
        foreach (['profile', 'account'] as $sGroup) {
            $aValues = [];
            foreach ($aFields as $sKey => $aField) {
                if (str_starts_with($sKey, $sGroup . '.')) {
                    $aValues[$sKey] = _t($aField[1]);
                }
            }

            $aInputs[$sGroup] = [
                'name' => $sGroup, 'type' => 'checkbox_set', 'caption' => _t('_sys_profile_export_' . $sGroup),
                'values' => $aValues, 'value' => $sGroup === 'profile' ? ['profile.id', 'profile.' . $this->_oModule->_oConfig->CNF['FIELD_TITLE']] : [],
            ];
        }
        $aInputs['download'] = ['type' => 'submit', 'name' => 'download', 'value' => _t('_sys_profile_export_download')];
        $oForm = new BxTemplFormView([
            'form_attrs' => [
                'id' => $sId, 'name' => $sId, 'method' => 'post',
                'onchange' => 'this.elements.download.disabled = !this.querySelector("input[type=checkbox]:checked");',
                'onsubmit' => 'return !!this.querySelector("input[type=checkbox]:checked");',
                'action' => BX_DOL_URL_ROOT . 'grid.php?o=' . $this->_sObject . '&a=download_profiles',
            ],
            'inputs' => $aInputs,
        ]);
        echoJson(['popup' => [
            'html' => BxTemplFunctions::getInstance()->popupBox($sId . '_popup', _t($sTitle), $oForm->getCode(true)),
            'options' => ['removeOnClose' => true],
        ]]);
    }

    public function performActionDownloadProfiles()
    {
        // grid.php verifies the form token. Never interpret a missing selection as "all".
        $sSelection = $_POST['selection'] ?? null;
        $aProfile = $_POST['profile'] ?? [];
        $aAccount = $_POST['account'] ?? [];
        if (!is_string($sSelection) || !is_array($aProfile) || !is_array($aAccount)) {
            echoJson([]);
            return;
        }

        $bAll = $sSelection === 'all';
        $aIds = $bAll ? null : explode(',', $sSelection, 1001);
        if (!$this->canExport($bAll) || (!$bAll && !$this->validSelection($aIds))) {
            echoJson([]);
            return;
        }

        $oRows = $this->_oModule->_oDb->getProfileExport(array_merge($aProfile, $aAccount), $aIds);
        if (!$oRows) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo _t('_sys_profile_export_empty');
            return;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $this->_sObject . '-' . gmdate('Y-m-d') . '.csv"');
        header('Cache-Control: private, no-store');
        $rFile = fopen('php://output', 'wb');
        foreach ($oRows as $aRow) {
            if (fputcsv($rFile, array_map([$this, 'csvCell'], $aRow), ',', '"', '', "\r\n") === false) {
                break;
            }
        }

        fclose($rFile);
    }

    private function csvCell($sValue): string
    {
        $sValue = str_replace("\0", '', (string)$sValue);
        // A quoted CSV cell can still be a spreadsheet formula.
        $bUnsafe = preg_match('/^(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}-])/u', $sValue);
        return $bUnsafe === 0 ? $sValue : "'" . $sValue;
    }
}
