<?php defined('BX_DOL') or die('hack attempt');

class BxBaseTranslationSuggestions
{
    public function display(): string
    {
        $sMessage = isset($_POST['suggest_translation'])
            ? (new BxDolTranslationSuggestions())->submit($_POST) : '';
        $oDb = new BxDolTranslationSuggestionsQuery();
        $aLanguages = $oDb->languages();
        $iLanguage = filter_var($_GET['language_id'] ?? null, FILTER_VALIDATE_INT);
        if (!isset($aLanguages[$iLanguage])) {
            $iLanguage = BxDolLanguages::getInstance()->getCurrentLangId();
        }
        if (!isset($aLanguages[$iLanguage])) {
            $iLanguage = (int)array_key_first($aLanguages);
        }
        $sSearch = is_string($_GET['phrase'] ?? null) ? get_mb_substr(trim($_GET['phrase']), 0, 128) : '';
        $bMissing = !empty($_GET['missing']);
        $iPage = max(1, min(1000000, (int)($_GET['translation_page'] ?? 1)));
        $iSize = BxDolTranslationSuggestions::PAGE_SIZE;
        $aRows = $oDb->labels($iLanguage, (int)bx_get_logged_profile_id(), $sSearch, $bMissing, ($iPage - 1) * $iSize, $iSize + 1);
        $aOptions = [];
        foreach ($aLanguages as $iId => $sTitle) {
            $aOptions[] = [
                'id' => (int)$iId, 'title' => BxDolTranslationSuggestions::literal($sTitle),
                'selected' => (int)$iId === (int)$iLanguage ? 'selected' : '',
            ];
        }
        $sToken = BxDolForm::getCsrfToken();
        $aLabels = [];
        foreach (array_slice($aRows, 0, $iSize) as $aRow) {
            $bRetry = $sMessage === '_sys_translation_invalid' && is_string($_POST['translation'] ?? null)
                && filter_var($_POST['key_id'] ?? null, FILTER_VALIDATE_INT) === (int)$aRow['id']
                && filter_var($_POST['language_id'] ?? null, FILTER_VALIDATE_INT) === (int)$iLanguage;
            $aLabels[] = [
                'id' => (int)$aRow['id'],
                'language' => $iLanguage,
                'token' => $sToken,
                'revision' => BxDolTranslationSuggestions::revision($aRow),
                'name' => BxDolTranslationSuggestions::literal($aRow['name']),
                'original' => BxDolTranslationSuggestions::literal($aRow['original']),
                'current' => BxDolTranslationSuggestions::literal($aRow['current_text']),
                'bx_if:pending' => ['condition' => !empty($aRow['pending']), 'content' => [
                    'pending_id' => (int)$aRow['pending'],
                    'proposal' => BxDolTranslationSuggestions::literal($aRow['proposed']),
                ]],
                'bx_if:edit' => ['condition' => empty($aRow['pending']), 'content' => [
                    'value' => $bRetry ? BxDolTranslationSuggestions::literal(get_mb_substr($_POST['translation'], 0, 4000)) : '',
                ]],
            ];
        }
        $sPage = bx_append_url_params(BxDolPermalinks::getInstance()->permalink('page.php?i=account-translations'),
            ['language_id' => $iLanguage, 'phrase' => $sSearch, 'missing' => (int)$bMissing]);
        $aVars = [
            'action' => BX_DOL_URL_ROOT . 'page.php',
            'bx_repeat:languages' => $aOptions, 'bx_repeat:labels' => $aLabels,
            'search' => BxDolTranslationSuggestions::literal($sSearch), 'checked' => $bMissing ? 'checked' : '',
            'bx_if:message' => ['condition' => $sMessage !== '', 'content' => ['message' => $sMessage ? _t($sMessage) : '']],
            'bx_if:empty' => ['condition' => !$aLabels, 'content' => []],
        ];
        foreach (['prev' => -1, 'next' => 1] as $sName => $iStep) {
            $aVars['bx_if:' . $sName] = [
                'condition' => $iStep < 0 ? $iPage > 1 : count($aRows) > $iSize,
                'content' => ['url' => BxDolTranslationSuggestions::literal(bx_append_url_params($sPage, ['translation_page' => $iPage + $iStep]))],
            ];
        }
        return BxDolTemplate::getInstance()->parseHtmlByName('account_translations.html', $aVars);
    }
}
