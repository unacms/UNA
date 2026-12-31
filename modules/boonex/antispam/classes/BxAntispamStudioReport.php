<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxAntispamStudioReport
{
    protected $oProvider;

    public function __construct(BxAntispamStopForumSpam $oProvider)
    {
        $this->oProvider = $oProvider;
    }

    public static function isAllowed()
    {
        $iId = getLoggedId();
        if(!$iId || !isAdmin($iId))
            return false;

        $oRoles = BxDolStudioRolesUtils::getInstance();
        return (bool)$oRoles->isRoleInSet(BX_DOL_STUDIO_ROLE_MASTER, $oRoles->getRole($iId));
    }

    protected function reportValues($iId)
    {
        if(!$iId || $iId == getLoggedId())
            return false;

        $aAccount = BxDolAccountQuery::getInstance()->getInfoById($iId);
        if(!$aAccount || ($aAccount['role'] & BX_DOL_ROLE_ADMIN) || !$aAccount['email_confirmed'])
            return false;

        $aValues = ['username' => trim($aAccount['name']), 'email' => $aAccount['email'], 'ip' => $aAccount['ip']];
        return $this->oProvider->canSubmit($aValues) ? $aValues : false;
    }

    public function getCode($sUrl)
    {
        if(!self::isAllowed())
            return MsgBox(_t('_Access denied'));
        if(!$this->oProvider->isConfigured())
            return MsgBox(_t('_bx_antispam_sfs_setup'));

        if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
            return $this->form($sUrl)->getCode();

        $bCancel = isset($_POST['sfs_cancel']);
        $bConfirm = $bCancel || isset($_POST['sfs_send']);
        $oForm = $this->form($sUrl, $bConfirm);

        $oForm->initChecker();
        if(!$oForm->isSubmittedAndValid())
            return MsgBox(_t('_bx_antispam_sfs_expired')) . $this->form($sUrl)->getCode();

        $iId = filter_var($_POST['sfs_account'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $aValues = $this->reportValues($iId);
        if(!$aValues)
            return MsgBox(_t('_bx_antispam_sfs_ineligible')) . $this->form($sUrl)->getCode();

        // Bind the one-time confirmation to the exact details reviewed, without storing them in sys_keys.
        $oKeys = BxDolKey::getInstance();
        $sSalt = hash('sha256', serialize([__CLASS__, BxDolSession::getInstance()->getId(), getLoggedId(), $iId, $aValues]));
        if(!$bConfirm) {
            $sKey = $oKeys->getNewKey(false, 600, $sSalt);
            if(!$sKey)
                return MsgBox(_t('_bx_antispam_sfs_expired'));

            return $this->form($sUrl, true, $iId, $sKey, $aValues)->getCode();
        }

        $sKey = $_POST['sfs_key'] ?? '';
        if(!is_string($sKey) || !$sKey || !$oKeys->isKeyExists($sKey, $sSalt) || (int)$oKeys->removeKey($sKey) !== 1)
            return MsgBox(_t('_bx_antispam_sfs_expired')) . $this->form($sUrl)->getCode();

        if($bCancel)
            return $this->form($sUrl)->getCode();

        $bSent = $this->oProvider->submitSpammer($aValues);
        return MsgBox(_t($bSent ? '_bx_antispam_sfs_sent' : '_bx_antispam_sfs_failed')) . $this->form($sUrl)->getCode();
    }

    protected function form($sUrl, $bSend = false, $iId = 0, $sKey = '', $aValues = [])
    {
        $sAction = $bSend ? 'sfs_send' : 'sfs_review';
        $aInputs = [
            'sfs_account' => [
                'type' => $bSend ? 'hidden' : 'text', 'name' => 'sfs_account',
                'caption' => _t('_bx_antispam_sfs_account'), 'value' => $iId ?: '',
                'attrs' => $bSend ? [] : ['inputmode' => 'numeric', 'required' => 'required'],
            ],
        ];
        if($bSend) {
            $aInputs['sfs_key'] = ['type' => 'hidden', 'name' => 'sfs_key', 'value' => $sKey];
            $aInputs['details'] = ['type' => 'custom', 'name' => 'details', 'content' => _t('_bx_antispam_sfs_details')];
            foreach(['account' => $iId, 'name' => $aValues['username'] ?? '', 'email' => $aValues['email'] ?? '', 'ip' => $aValues['ip'] ?? ''] as $sField => $sValue)
                $aInputs[$sField] = [
                    'type' => 'custom', 'name' => $sField, 'caption' => _t('_bx_antispam_sfs_' . $sField),
                    'content' => htmlspecialchars((string)$sValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                ];
        }
        $aSubmit = [
            'type' => 'submit', 'name' => $sAction,
            'value' => _t($bSend ? '_bx_antispam_sfs_send' : '_bx_antispam_sfs_review'),
        ];

        $aInputs['actions'] = $bSend ? [
            'type' => 'input_set',
            $aSubmit,
            ['type' => 'submit', 'name' => 'sfs_cancel', 'value' => _t('_Cancel')],
        ] : $aSubmit;

        return new BxTemplStudioFormView([
            'form_attrs' => ['id' => 'bx_antispam_' . $sAction, 'action' => $sUrl, 'method' => 'post'],
            'params' => ['db' => ['submit_name' => $bSend ? [$sAction, 'sfs_cancel'] : $sAction]],
            'inputs' => $aInputs,
        ]);
    }
}
