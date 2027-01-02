<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * A member can download their own details. Never accept a target account or profile ID.
 */
class BxDolAccountExport
{
    private const ACCOUNT_FIELDS = ['name', 'email', 'phone', 'receive_news', 'receive_updates', 'added'];

    public static function available(): bool
    {
        return !bx_is_api() && empty($GLOBALS['glForceCurrentProfileId']) && getLoggedId() > 0;
    }

    private static function tokenScope(): string
    {
        return 'account-export:' . getLoggedId() . ':' . BxDolSession::getInstance()->getId();
    }

    public static function newToken()
    {
        if (!self::available() || !BxDolSession::getInstance()->getId()) {
            return false;
        }

        return BxDolKey::getInstance()->getNewKey(false, BxDolForm::getFormTokenLifetime(), self::tokenScope());
    }

    private static function consumeToken(): bool
    {
        $sKey = $_POST['export_token'] ?? '';
        $sCsrf = $_POST['csrf_token'] ?? '';
        $oKeys = BxDolKey::getInstance();
        return is_string($sKey) && $sKey !== '' && BxDolSession::getInstance()->getId()
            && $oKeys->isKeyExists($sKey, self::tokenScope())
            && is_string($sCsrf) && BxDolForm::isCsrfTokenValid($sCsrf)
            && $oKeys->removeKey($sKey);
    }

    /** Returns a language key on failure. Do not assemble personal data before both checks pass. */
    public static function download(): array
    {
        if (!self::available() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !self::consumeToken()) {
            return ['error' => '_sys_txt_form_submission_error_csrf_expired'];
        }

        $oAccount = BxDolAccount::getInstance();
        $sError = self::confirmAccount($oAccount, $_POST['export_password'] ?? '');
        if ($sError !== '') {
            return ['error' => $sError];
        }

        return [
            'account' => self::selectFields($oAccount->getInfo(), self::ACCOUNT_FIELDS),
            'profiles' => self::profiles($oAccount)
        ];
    }

    private static function confirmAccount($oAccount, $sPassword): string
    {
        if (!$oAccount || bx_check_login_allowed($oAccount->id()) !== '') {
            return '_sys_txt_access_denied';
        }

        if (is_string($sPassword) && $sPassword !== '') {
            $iAttempts = (int)$oAccount->getInfo()['login_attempts'];
            if (BxTemplFormAccount::verifyCurrentPassword($sPassword)) {
                if ($iAttempts > 0) {
                    BxDolAccountQuery::getInstance()->resetLoginAttempts($oAccount->id(), $iAttempts);
                }
                return '';
            }

            bx_login_attempt_failed($oAccount->getInfo());
        }

        return '_sys_form_account_input_password_current_error';
    }

    private static function selectFields(array $aData, array $aNames): array
    {
        return array_filter(array_intersect_key($aData, array_flip($aNames)), 'is_scalar');
    }

    private static function profiles($oAccount): array
    {
        $aByModule = [];
        foreach ($oAccount->getProfiles(false, true) as $aProfile) {
            if ((int)$aProfile['account_id'] === (int)$oAccount->id()) {
                $aByModule[$aProfile['type']][] = (int)$aProfile['content_id'];
            }
        }

        $aResult = [];
        foreach ($aByModule as $sModule => $aIds) {
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
                continue;
            }

            $oModule = BxDolModule::getInstance($sModule);
            $aNames = self::profileFields($oModule);
            if (!$aNames) {
                continue;
            }

            foreach ($oModule->_oDb->getContentInfoByIds($aIds) as $aRow) {
                $aFields = self::selectFields($aRow, $aNames);
                if ($aFields) {
                    $aResult[] = ['type' => $sModule, 'fields' => $aFields];
                }
            }
        }

        return $aResult;
    }

    private static function profileFields($oModule): array
    {
        // Profile providers opt in. A managed organization can also act as a profile.
        if (!($oModule instanceof BxBaseModProfileModule) || $oModule instanceof BxBaseModGroupsModule) {
            return [];
        }

        $aAllowed = $oModule->_oConfig->CNF['ACCOUNT_EXPORT_FIELDS'] ?? [];
        if (!$aAllowed || !$oModule->serviceActAsProfile()) {
            return [];
        }

        return self::editableFields($oModule->serviceGetObjectForm('edit'), $aAllowed);
    }

    private static function editableFields($oForm, array $aAllowed): array
    {
        $aNames = [];
        // Privacy selectors also look like regular select inputs. Never export by control type alone.
        foreach ($oForm->aInputs ?? [] as $aInput) {
            $sName = $aInput['name'] ?? '';
            if (in_array($sName, $aAllowed, true) && BxDolForm::isVisible($aInput)
                && in_array($aInput['type'] ?? '', ['text', 'select', 'textarea', 'datepicker'], true)
                && !isset($aInput['attrs']['readonly']) && !isset($aInput['attrs']['disabled'])) {
                $aNames[] = $sName;
            }
        }

        return $aNames;
    }
}
