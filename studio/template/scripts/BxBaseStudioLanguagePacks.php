<?php defined('BX_DOL') or die('hack attempt');

/** The language pack editor shares Polyglot's Studio page, role check and CSRF token. */
class BxBaseStudioLanguagePacks
{
    private BxDolStudioLanguagePack $oPacks;
    private int $iId;
    private string $sModule;
    private string $sSearch;
    private int $iPage;

    public function __construct()
    {
        $this->oPacks = new BxDolStudioLanguagePack((int)getLoggedId());
        $this->iId = (int)($_GET['pack'] ?? 0);
        $this->sModule = is_string($_GET['app'] ?? null) ? $_GET['app'] : 'system';
        $this->sSearch = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $this->iPage = max(1, (int)($_GET['p'] ?? 1));
    }

    // The Studio page runs another template pass after the editor has been rendered.
    private static function literal(string $sValue): string
    {
        return str_replace('__', '&#95;&#95;', htmlspecialchars($sValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    private function url(array $aParams = []): string
    {
        return BX_DOL_URL_STUDIO . 'polyglot.php?' . http_build_query(['packs' => 1] + $aParams);
    }

    private function editorUrl(int $iPage, bool $bSaved = false): string
    {
        return $this->url(['pack' => $this->iId, 'app' => $this->sModule, 'q' => $this->sSearch, 'p' => $iPage, 'saved' => $bSaved ? 1 : null]);
    }

    public function submit(): string
    {
        $sAction = $_POST['pack_action'];
        if ($sAction === 'create') {
            return $this->create();
        }

        $aDraft = $this->oPacks->drafts()[$this->iId] ?? null;
        if (!$aDraft) {
            return '_Access denied';
        }
        return match ($sAction) {
            'download' => $this->download($aDraft['code']),
            'save' => $this->save(),
            default => '_adm_pgt_err_cannot_process_action',
        };
    }

    private function create(): string
    {
        foreach (['code', 'title', 'flag'] as $sField) {
            if (!is_string($_POST[$sField] ?? null)) {
                return '_adm_pgt_pack_error';
            }
        }
        $iId = $this->oPacks->create($_POST['code'], $_POST['title'], $_POST['flag'], isset($_POST['rtl']));
        if (!$iId) {
            return '_adm_pgt_pack_error';
        }
        $this->redirect($this->url(['pack' => $iId]));
    }

    private function save(): string
    {
        if (!is_array($_POST['key'] ?? null) || !is_array($_POST['translation'] ?? null)
            || !$this->oPacks->save($this->iId, $this->sModule, $_POST['key'], $_POST['translation'])) {
            return '_adm_pgt_err_save';
        }
        $this->redirect($this->editorUrl($this->iPage, true));
    }

    private function redirect(string $sUrl): never
    {
        header('Location: ' . $sUrl, true, 303);
        exit;
    }

    private function download(string $sCode): string
    {
        $sFile = tempnam(sys_get_temp_dir(), 'una-pack-');
        if (!$sFile) {
            return '_adm_pgt_err_cannot_process_action';
        }

        try {
            if (!$this->oPacks->archive($this->iId, $sFile)) {
                return '_adm_pgt_err_cannot_process_action';
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="lang_' . $sCode . '.zip"');
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            readfile($sFile);
        } finally {
            unlink($sFile);
        }
        exit;
    }

    public function page(string $sError): array
    {
        $aDrafts = $this->oPacks->drafts();
        $aDraft = $aDrafts[$this->iId] ?? null;
        $sUrl = $aDraft ? $this->url() : BX_DOL_URL_STUDIO . 'polyglot.php';
        $aVars = [
            'token' => BxDolForm::getCsrfToken(),
            'bx_if:error' => ['condition' => $sError !== '', 'content' => ['message' => $sError ? _t($sError) : '']],
        ];
        if (!$aDraft) {
            $aRows = [];
            foreach ($aDrafts as $aItem) {
                $aRows[] = ['title' => self::literal($aItem['title']), 'code' => self::literal($aItem['code']), 'url' => self::literal($this->url(['pack' => $aItem['id']]))];
            }
            $aVars['bx_repeat:drafts'] = $aRows;
            $aVars += [
                'language' => self::literal(_t('_adm_pgt_txt_language')),
                'language_code' => self::literal(_t('_adm_pgt_pack_code')),
                'flag' => self::literal(_t('_adm_pgt_pack_flag')),
                'rtl' => self::literal(_t('_adm_pgt_pack_rtl')),
            ];
        } else {
            $aVars += $this->editor($aDraft, $sError === '' && !empty($_GET['saved']));
        }

        return [
            'caption' => '_adm_pgt_pack_packs',
            'actions' => [['name' => 'back', 'caption' => $aDraft ? '_adm_form_btn_labels_back' : '_adm_lmi_cpt_pgt_languages', 'url' => $sUrl]],
            'content' => BxDolStudioTemplate::getInstance()->parseHtmlByName($aDraft ? 'pgt_pack_editor.html' : 'pgt_packs.html', $aVars),
        ];
    }

    private function editor(array $aDraft, bool $bSaved): array
    {
        $aOptions = [];
        foreach ($this->oPacks->sources() as $sName => $aSource) {
            $aOptions[] = [
                'value' => self::literal($sName), 'title' => self::literal($aSource['title']),
                'bx_if:selected' => ['condition' => $sName === $this->sModule, 'content' => []],
            ];
        }

        $aStrings = $this->oPacks->english($this->sModule);
        if ($this->sSearch !== '') {
            $aStrings = array_filter($aStrings, fn($sValue, $sKey) => mb_stripos($sKey, $this->sSearch) !== false
                || mb_stripos((string)$sValue, $this->sSearch) !== false, ARRAY_FILTER_USE_BOTH);
        }

        $iPages = max(1, (int)ceil(count($aStrings) / BxDolStudioLanguagePack::PAGE_SIZE));
        $this->iPage = min($this->iPage, $iPages);
        $iSize = BxDolStudioLanguagePack::PAGE_SIZE;
        $aPage = array_slice($aStrings, ($this->iPage - 1) * $iSize, $iSize, true);
        $aChanges = $this->oPacks->translations($this->iId, $this->sModule, array_keys($aPage));
        $aRows = [];
        foreach ($aPage as $sKey => $sValue) {
            $aRows[] = [
                'key' => self::literal((string)$sKey), 'source' => self::literal((string)$sValue),
                'translation' => self::literal($aChanges[$sKey] ?? ''),
                'direction' => $aDraft['direction'] === 'RTL' ? 'rtl' : 'ltr',
            ];
        }

        return [
            'id' => $this->iId, 'title' => self::literal($aDraft['title']), 'query' => self::literal($this->sSearch),
            'bx_repeat:modules' => $aOptions, 'bx_repeat:strings' => $aRows,
            'find' => self::literal(_t('_adm_pgt_pack_find')),
            'bx_if:saved' => ['condition' => $bSaved, 'content' => []],
            'bx_if:save' => ['condition' => !empty($aRows), 'content' => []],
            'bx_if:empty' => ['condition' => !$aRows, 'content' => []],
            'bx_if:prev' => ['condition' => $this->iPage > 1, 'content' => ['url' => self::literal($this->editorUrl($this->iPage - 1))]],
            'bx_if:next' => ['condition' => $this->iPage < $iPages, 'content' => ['url' => self::literal($this->editorUrl($this->iPage + 1))]],
            'page' => $this->iPage, 'pages' => $iPages,
        ];
    }
}
