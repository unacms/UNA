<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use PragmaRX\Google2FA\Google2FA;

class BxDolAuthenticator
{
    private BxDolAuthenticatorQuery $oQuery;

    public function __construct()
    {
        $this->oQuery = new BxDolAuthenticatorQuery();
    }

    private function key(int $iId): string
    {
        return hash_hkdf('sha256', BX_DOL_SECRET, SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'una.authenticator.' . $iId);
    }

    public function generate(int $iId): string
    {
        $sNonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $sSecret = (new Google2FA())->generateSecretKey();
        return base64_encode($sNonce . sodium_crypto_secretbox($sSecret, $sNonce, $this->key($iId)));
    }

    public function open(int $iId, string $sEncrypted): string
    {
        $sData = base64_decode($sEncrypted, true);
        $iSize = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (!$sData || mb_strlen($sData, '8bit') <= $iSize + SODIUM_CRYPTO_SECRETBOX_MACBYTES)
            return '';

        return (string)sodium_crypto_secretbox_open(mb_substr($sData, $iSize, null, '8bit'),
            mb_substr($sData, 0, $iSize, '8bit'), $this->key($iId));
    }

    private function step(int $iId, string $sEncrypted, string $sCode, int $iPrevious)
    {
        if (!preg_match('/^[0-9]{6}$/D', $sCode))
            return false;

        $sSecret = $this->open($iId, $sEncrypted);
        return $sSecret === '' ? false : (new Google2FA())->verifyKeyNewer($sSecret, $sCode, $iPrevious, 1);
    }

    private function recoveryHash(int $iId, string $sCode): string
    {
        return hash_hmac('sha256', $iId . ':' . $sCode, BX_DOL_SECRET);
    }

    public function enroll(int $iId, string $sEncrypted, string $sCode): array
    {
        $iStep = $this->step($iId, $sEncrypted, $sCode, 0);
        if (!is_int($iStep))
            return [];

        $aCodes = $aHashes = [];
        for ($i = 0; $i < 10; $i++) {
            $sRecovery = implode('-', str_split(bin2hex(random_bytes(10)), 5));
            $aCodes[] = ['code' => $sRecovery];
            $aHashes[] = $this->recoveryHash($iId, $sRecovery);
        }

        return $this->oQuery->enroll($iId, $sEncrypted, $iStep, json_encode($aHashes)) ? $aCodes : [];
    }

    public function binding(int $iId): string
    {
        $aRow = $this->oQuery->credential($iId);
        return $aRow ? hash('sha256', $aRow['secret']) : '';
    }

    // Precheck in the form checker. Consume only after the whole form, including its token, passed.
    public function verify(int $iId, string $sBinding, string $sCode, bool $bConsume = true, bool $bRemove = false): bool
    {
        $aRow = $this->oQuery->credential($iId);
        if (!$aRow || !hash_equals(hash('sha256', $aRow['secret']), $sBinding))
            return false;

        $iStep = $this->step($iId, $aRow['secret'], $sCode, $aRow['last_step']);
        if (is_int($iStep)) {
            $bValid = !$bConsume || $this->oQuery->advance($aRow, $iStep);
        } else {
            $aCodes = json_decode($aRow['recovery'], true);
            $iKey = is_array($aCodes) ? array_search($this->recoveryHash($iId, $sCode), $aCodes, true) : false;
            if ($iKey === false)
                return false;
            unset($aCodes[$iKey]);
            $bValid = !$bConsume || $this->oQuery->redeem($aRow, json_encode(array_values($aCodes)));
        }

        return $bValid && (!$bRemove || ($bConsume && $this->oQuery->remove($aRow)));
    }
}
