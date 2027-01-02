<?php defined('BX_DOL') or die('hack attempt');

class BxDolTranslationSuggestions
{
    public const PAGE_SIZE = 12;
    private BxDolTranslationSuggestionsQuery $oDb;

    public function __construct()
    {
        $this->oDb = new BxDolTranslationSuggestionsQuery();
    }

    public static function allowed(): bool
    {
        $iProfile = (int)bx_get_logged_profile_id();
        if (!$iProfile || !isLogged()) {
            return false;
        }
        $oAcl = BxDolAcl::getInstance();
        $iAction = $oAcl->getMembershipActionId('suggest site translations', 'system');
        return $iAction && $oAcl->checkAction($iProfile, $iAction)[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
    }

    public static function literal(?string $sText): string
    {
        // Page and Studio wrappers make further template passes.
        return str_replace('__', '&#95;&#95;', htmlspecialchars($sText ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    public static function revision(array $aRow): string
    {
        return hash('sha256', serialize([$aRow['name'], $aRow['code'], $aRow['original'], $aRow['current_text']]));
    }

    private static function placeholders(string $sText): array
    {
        preg_match_all('/\{[^{}]*\}|__[^\s]+?__|%(?:\d+\$)?[sduf]/u', $sText, $aMatch);
        sort($aMatch[0]);
        return $aMatch[0];
    }

    private static function normalize(string $sText): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $sText));
    }

    private static function valid(array $aRow, string $sText): bool
    {
        return $sText !== '' && $sText !== self::normalize($aRow['current_text'] ?? '')
            && mb_check_encoding($sText, 'UTF-8') && get_mb_len($sText) <= 4000
            && !preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F]/', $sText)
            && self::placeholders($sText) === self::placeholders($aRow['original']);
    }

    public function submit(array $aPost): string
    {
        if (!self::allowed() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || bx_is_api()) {
            return '_sys_txt_access_denied';
        }
        $sToken = $aPost['csrf_token'] ?? null;
        if (!is_string($sToken) || !BxDolForm::isCsrfTokenValid($sToken)) {
            return '_sys_txt_form_submission_error_csrf_expired';
        }
        $iProfile = (int)bx_get_logged_profile_id();
        if (isset($aPost['withdraw'])) {
            $iId = filter_var($aPost['withdraw'], FILTER_VALIDATE_INT);
            return $iId && $this->oDb->withdraw($iId, $iProfile) ? '_sys_done' : '_sys_translation_changed';
        }
        $iKey = filter_var($aPost['key_id'] ?? null, FILTER_VALIDATE_INT);
        $iLanguage = filter_var($aPost['language_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$iKey || !$iLanguage || !is_string($aPost['translation'] ?? null)) {
            return '_sys_translation_invalid';
        }
        $aRow = $this->oDb->labels($iLanguage, $iProfile, '', false, 0, 1, $iKey)[0] ?? null;
        if (!$aRow || $aRow['pending'] || self::revision($aRow) !== ($aPost['revision'] ?? null)) {
            return '_sys_translation_changed';
        }
        $sText = self::normalize($aPost['translation']);
        if (!self::valid($aRow, $sText)) {
            return '_sys_translation_invalid';
        }
        return $this->oDb->submit($iProfile, $iKey, $iLanguage, self::revision($aRow), $sText)
            ? '_sys_translation_sent' : '_sys_translation_changed';
    }

    public static function current(array $aRow): bool
    {
        return $aRow['code'] && $aRow['name'] && $aRow['original'] !== null
            && self::revision($aRow) === $aRow['revision'] && self::valid($aRow, $aRow['translation']);
    }

    public function review(int $iId, string $sDecision): string
    {
        if (!isAdmin() || !BxDolStudioRolesUtils::getInstance()->isPageAllowed('polyglot')
            || !BxDolStudioPage::isWriteRequest()) {
            return '_sys_txt_access_denied';
        }
        $aRow = $iId > 0 ? ($this->oDb->pending($iId)[0] ?? null) : null;
        if (!$aRow) {
            return '_sys_translation_changed';
        }
        if ($sDecision === 'decline') {
            return $this->oDb->withdraw($iId, $aRow['profile_id']) ? '_sys_done' : '_sys_translation_changed';
        }
        if ($sDecision !== 'publish' || !self::current($aRow) || !$this->oDb->publish($aRow)) {
            return '_sys_translation_changed';
        }
        $this->oDb->withdraw($iId, $aRow['profile_id']);
        return BxDolStudioLanguagesUtils::getInstance()->compileLanguage((int)$aRow['language_id'], true)
            ? '_adm_pgt_suggestions_saved' : '_adm_pgt_suggestions_error';
    }
}
