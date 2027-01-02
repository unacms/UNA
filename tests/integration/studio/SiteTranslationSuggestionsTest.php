<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SiteTranslationSuggestionsTest extends BxDolIntegrationTestCase
{
    private BxDolTranslationSuggestionsQuery $oQuery;
    private BxDolTranslationSuggestions $oService;
    private int $iLevel;
    private int $iAction;
    private int $iViewer;
    private int $iLanguage;
    private int $iKey;
    private string $sKey;
    private array $aMatrix = [];
    private array $aKeys = [];
    private array $aGet;
    private ?string $sMethod;
    private bool $bToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        $this->sMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        unset($_GET['api']);
        $this->bToken = getParam('sys_security_form_token_enable') === 'on';
        if (!$this->bToken) {
            setParam('sys_security_form_token_enable', 'on');
        }
        $this->bxLoginAsUser();
        $this->iViewer = (int)bx_get_logged_profile_id();
        $this->oService = new BxDolTranslationSuggestions();
        $this->oQuery = new BxDolTranslationSuggestionsQuery();
        $this->iLevel = (int)BxDolAcl::getInstance()->getMemberMembershipInfo($this->iViewer)['id'];
        $this->iAction = (int)BxDolAcl::getInstance()->getMembershipActionId('suggest site translations', 'system');
        $this->assertGreaterThan(0, $this->iAction);
        $this->aMatrix = $this->oQuery->getRow("SELECT * FROM sys_acl_matrix WHERE IDLevel = :level AND IDAction = :action",
            ['level' => $this->iLevel, 'action' => $this->iAction]) ?: [];
        $this->grant(true);
        $this->iLanguage = BxDolLanguages::getInstance()->getLangId(BX_DOL_LANGUAGE_DEFAULT);
        $this->sKey = '_sys_test_translation_' . bin2hex(random_bytes(6));
        $this->iKey = $this->aKeys[] = BxDolStudioLanguagesUtils::getInstance()->addLanguageString(
            $this->sKey, 'Welcome {0}', $this->iLanguage, BX_DOL_LANGUAGE_CATEGORY_SYSTEM, false);
        $this->assertGreaterThan(0, $this->iKey);
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->aKeys as $iKey) {
                $this->oQuery->query("DELETE FROM sys_translation_suggestions WHERE key_id = :id", ['id' => $iKey]);
                BxDolStudioLanguagesUtils::getInstance()->deleteLanguageStringById($iKey, 0, false);
            }
            if (isset($this->iLanguage)) {
                BxDolStudioLanguagesUtils::getInstance()->compileLanguage($this->iLanguage);
            }
            if (isset($this->iAction) && $this->iAction) {
                $this->grant(false);
                if ($this->aMatrix) {
                    $this->oQuery->query("INSERT INTO sys_acl_matrix SET " . $this->oQuery->arrayToSQL($this->aMatrix));
                }
            }
            if (!$this->bToken) {
                setParam('sys_security_form_token_enable', '');
            }
            $_GET = $this->aGet;
            if ($this->sMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $this->sMethod;
            }
        } finally {
            parent::tearDown();
        }
    }

    private function grant(bool $bGrant): void
    {
        $aParams = ['level' => $this->iLevel, 'action' => $this->iAction];
        $this->oQuery->query('DELETE FROM sys_acl_matrix WHERE IDLevel = :level AND IDAction = :action', $aParams);
        if ($bGrant) {
            $this->oQuery->query('INSERT INTO sys_acl_matrix (IDLevel, IDAction) VALUES (:level, :action)', $aParams);
        }
        $this->oQuery->cleanMemoryAll();
    }

    private function label(): array
    {
        return $this->oQuery->labels($this->iLanguage, $this->iViewer, $this->sKey, false, 0, 1, $this->iKey)[0];
    }

    private function payload(string $sText = 'Hello {0}'): array
    {
        return ['key_id' => $this->iKey, 'language_id' => $this->iLanguage, 'translation' => $sText,
            'revision' => BxDolTranslationSuggestions::revision($this->label()), 'csrf_token' => BxDolForm::getCsrfToken()];
    }

    public function testPermissionAndCsrfAreRequiredOnEverySubmission(): void
    {
        $this->assertTrue(bx_srv('system', 'can_suggest_translations', [], 'TemplServiceAccount', true));
        $aPost = $this->payload();
        $this->grant(false);
        $this->assertFalse(bx_srv('system', 'can_suggest_translations', [], 'TemplServiceAccount', true));
        $this->assertSame('_sys_txt_access_denied', $this->oService->submit($aPost));
        $this->grant(true);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertSame('_sys_txt_access_denied', $this->oService->submit($aPost));
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertSame('_sys_txt_form_submission_error_csrf_expired', $this->oService->submit(['csrf_token' => ''] + $aPost));
        $this->bxBecomeGuest();
        $this->assertFalse(BxDolTranslationSuggestions::allowed());
        $this->assertSame('_sys_txt_access_denied', $this->oService->submit($aPost));
        $this->assertEmpty($this->label()['pending']);
    }

    public function testOnlyOperatorsCanPublishAndAStaleFormCannotReplaceAnotherEdit(): void
    {
        $this->assertSame('_sys_translation_sent', $this->oService->submit($this->payload()));
        $aRow = $this->label();
        $this->assertSame('Welcome {0}', $aRow['current_text']);
        $iId = (int)$aRow['pending'];
        $this->assertGreaterThan(0, $iId);
        $this->assertSame('_sys_translation_changed', $this->oService->submit($this->payload()));
        $_POST = ['csrf_token' => BxDolForm::getCsrfToken()];
        $this->assertSame('_sys_txt_access_denied', $this->oService->review($iId, 'publish'));
        $this->bxLoginAsAdmin();
        $_POST = ['csrf_token' => ''];
        $this->assertSame('_sys_txt_access_denied', $this->oService->review($iId, 'publish'));
        $_POST = ['csrf_token' => BxDolForm::getCsrfToken()];
        $aReview = $this->oQuery->pending($iId)[0];
        BxDolStudioLanguagesUtils::getInstance()->updateLanguageStringById($this->iKey, 'Good day {0}', $this->iLanguage, false);
        $this->assertFalse($this->oQuery->publish($aReview));
        $this->assertSame('_sys_translation_changed', $this->oService->review($iId, 'publish'));
        $this->assertSame('Good day {0}', $this->label()['current_text']);
        $this->assertSame('_sys_done', $this->oService->review($iId, 'decline'));
        $this->assertEmpty($this->label()['pending']);
    }

    public function testReviewPublishesOnlyTheRequestedKeyOnce(): void
    {
        $this->assertSame('_sys_translation_sent', $this->oService->submit($this->payload('Bienvenue {0}')));
        $iId = (int)$this->label()['pending'];
        $this->bxLoginAsAdmin();
        $_POST = ['csrf_token' => BxDolForm::getCsrfToken()];
        $this->assertSame('_adm_pgt_suggestions_saved', $this->oService->review($iId, 'publish'));
        $this->assertSame('Bienvenue {0}', $this->label()['current_text']);
        $this->assertSame('_sys_translation_changed', $this->oService->review($iId, 'publish'));
    }

    public function testTextareaLineEndingsAreNormalizedBeforeComparingAndSaving(): void
    {
        BxDolStudioLanguagesUtils::getInstance()->updateLanguageStringById($this->iKey, "Welcome\n{0}", $this->iLanguage, false);
        $this->assertSame('_sys_translation_invalid', $this->oService->submit($this->payload("Welcome\r\n{0}")));
        $this->assertSame('_sys_translation_sent', $this->oService->submit($this->payload("Hello\r\n{0}")));
        $this->assertSame("Hello\n{0}", $this->label()['proposed']);
    }

    public function testReviewCursorMovesBackOnePage(): void
    {
        $aIds = [];
        $iSize = BxDolTranslationSuggestions::PAGE_SIZE;
        for ($i = 1; $i <= 2 * $iSize; $i++) {
            $this->assertTrue($this->oQuery->submit($this->iViewer + $i, $this->iKey, $this->iLanguage,
                BxDolTranslationSuggestions::revision($this->label()), 'Hello {0}'));
            $aIds[$i] = (int)$this->oQuery->lastId();
        }
        $this->assertSame($aIds[$iSize], $this->oQuery->previousCursor($aIds[2 * $iSize]));
        $this->assertSame($aIds[$iSize + 1], (int)$this->oQuery->pending(0, $aIds[$iSize])[0]['id']);
    }

    public function testOwnerCanWithdrawButCannotSubmitMarkupOrDropPlaceholders(): void
    {
        foreach (['', 'Welcome {0}', 'Hello', 'Text {1}', 'Hello {0} {0}', '<b>{0}</b>', 'Hello {0} __token__', "Hello {0}\xFF"] as $sText) {
            $this->assertSame('_sys_translation_invalid', $this->oService->submit($this->payload($sText)));
        }
        $this->assertSame('_sys_translation_sent', $this->oService->submit($this->payload()));
        $iId = (int)$this->label()['pending'];
        $this->assertFalse($this->oQuery->withdraw($iId, $this->iViewer + 1));
        $this->assertSame('_sys_done', $this->oService->submit(['withdraw' => $iId, 'csrf_token' => BxDolForm::getCsrfToken()]));
        $this->assertEmpty($this->label()['pending']);
    }

    public function testARestrictedOperatorCannotPublish(): void
    {
        $this->assertSame('_sys_translation_sent', $this->oService->submit($this->payload()));
        $iId = (int)$this->label()['pending'];
        $this->bxLoginAsAdmin();
        $iAccount = (int)getLoggedId();
        $iRole = BxDolStudioRolesUtils::getInstance()->getRole($iAccount);
        try {
            $this->oQuery->query("UPDATE sys_std_roles_members SET role = 0 WHERE account_id = :account", ['account' => $iAccount]);
            $this->oQuery->cleanMemoryAll();
            $_POST = ['csrf_token' => BxDolForm::getCsrfToken()];
            $this->assertFalse(BxDolStudioRolesUtils::getInstance()->isPageAllowed('polyglot'));
            $this->assertSame('_sys_txt_access_denied', $this->oService->review($iId, 'publish'));
            $this->assertSame('_sys_txt_access_denied', $this->oService->review($iId, 'decline'));
            $this->assertSame('Welcome {0}', $this->label()['current_text']);
            $this->assertNotEmpty($this->label()['pending']);
        } finally {
            $this->oQuery->query("UPDATE sys_std_roles_members SET role = :role WHERE account_id = :account",
                ['role' => $iRole, 'account' => $iAccount]);
            $this->oQuery->cleanMemoryAll();
        }
    }

    public function testMissingTranslationAndDisabledLanguage(): void
    {
        $sCode = 'z' . bin2hex(random_bytes(2));
        $sCache = BX_DIRECTORY_PATH_CACHE . 'lang-' . $sCode . '.php';
        $this->assertFileDoesNotExist($sCache);
        $this->assertSame(1, $this->oQuery->query("INSERT INTO sys_localization_languages
            (Name, Title, LanguageCountry, Enabled) VALUES (:name, 'PHPUnit', '', 1)", ['name' => $sCode]));
        $iId = (int)$this->oQuery->lastId();
        try {
            $aRows = $this->oQuery->labels($iId, $this->iViewer, $this->sKey, true, 0, 2);
            $this->assertCount(1, $aRows);
            $this->assertNull($aRows[0]['current_text']);
            $aPost = ['language_id' => $iId, 'revision' => BxDolTranslationSuggestions::revision($aRows[0])] + $this->payload();
            $this->assertSame('_sys_translation_sent', $this->oService->submit($aPost));
            $iPending = (int)$this->oQuery->labels($iId, $this->iViewer, $this->sKey, true, 0, 1)[0]['pending'];
            $this->bxLoginAsAdmin();
            $_POST = ['csrf_token' => BxDolForm::getCsrfToken()];
            $this->oQuery->query("UPDATE sys_localization_languages SET Enabled = 0 WHERE ID = :id", ['id' => $iId]);
            $this->assertSame('_sys_translation_changed', $this->oService->review($iPending, 'publish'));
            $this->oQuery->query("UPDATE sys_localization_languages SET Enabled = 1 WHERE ID = :id", ['id' => $iId]);
            $this->assertSame('_adm_pgt_suggestions_saved', $this->oService->review($iPending, 'publish'));
            $this->assertEmpty($this->oQuery->labels($iId, $this->iViewer, $this->sKey, true, 0, 2));
            $this->assertSame('Hello {0}', $this->oQuery->labels($iId, $this->iViewer, $this->sKey, false, 0, 1)[0]['current_text']);
            $this->assertSame('Welcome {0}', $this->label()['current_text']);
        } finally {
            $this->oQuery->query("DELETE FROM sys_localization_strings WHERE IDLanguage = :id", ['id' => $iId]);
            $this->oQuery->query("DELETE FROM sys_localization_languages WHERE ID = :id", ['id' => $iId]);
            if (is_file($sCache)) {
                unlink($sCache);
            }
        }
    }

    public function testCustomLabelsAreUnavailableEvenById(): void
    {
        $iCustom = $this->aKeys[] = BxDolStudioLanguagesUtils::getInstance()->addLanguageString(
            $this->sKey . '_custom', 'Custom text', $this->iLanguage, BX_DOL_LANGUAGE_CATEGORY_CUSTOM, false);
        $this->assertSame([], $this->oQuery->labels($this->iLanguage, $this->iViewer, '', false, 0, 1, $iCustom));
        $this->assertSame('_sys_translation_changed', $this->oService->submit(['key_id' => $iCustom] + $this->payload()));
    }
}
