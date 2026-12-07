<?php

require_once BX_DIRECTORY_PATH_MODULES . 'base/general/classes/BxBaseModGeneralConfig.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/text/classes/BxBaseModTextConfig.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/market/classes/BxMarketConfig.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/general/classes/BxBaseModGeneralFormEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/text/classes/BxBaseModTextFormEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/market/classes/BxMarketFormEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/general/classes/BxBaseModGeneralTemplate.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/text/classes/BxBaseModTextTemplate.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/market/classes/BxMarketTemplate.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/general/classes/BxBaseModGeneralPageEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'base/text/classes/BxBaseModTextPageEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/market/classes/BxMarketPageEntry.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/market/classes/BxMarketCmts.php';

/**
 * Market product view regressions:
 * - U-5: guest/deleted-author safety in BxMarketTemplate::getAuthorAddon and BxMarketPageEntry::_isAvailablePage
 * - U-8: BxMarketFormEntry must not inject Icon/Header Image file inputs into view or delete displays
 */
class BxMarketViewEntryApiTest extends BxDolTestCase
{
    private function stubMarketConfig(): object
    {
        return new class {
            public array $CNF = [
                'FIELD_ID' => 'id',
                'FIELD_TITLE' => 'title',
                'FIELD_NAME' => 'name',
                'FIELD_COVER_RAW' => 'cover_raw',
                'FIELD_FILE' => 'files',
                'FIELD_DURATION_RECURRING' => 'duration_recurring',
                'FIELD_PRICE_RECURRING' => 'price_recurring',
                'FIELD_HEADER_BEG_RECURRING' => 'header_beg_recurring',
                'FIELD_HEADER_END_RECURRING' => 'header_end_recurring',
                'FIELD_WARNING_SINGLE' => 'warning_single',
                'FIELD_WARNING_RECURRING' => 'warning_recurring',
                'FIELD_ALLOW_PURCHASE_TO' => 'allow_purchase_to',
                'FIELD_ALLOW_COMMENT_TO' => 'allow_comment_to',
                'FIELD_ALLOW_VOTE_TO' => 'allow_vote_to',
                'FIELD_SUBENTRIES' => 'subentries',
                'FIELD_THUMB' => 'thumb',
                'FIELD_COVER' => 'cover',
                'OPTION_ENABLE_RECURRING' => 'bx_market_enable_recurring',
                'PARAM_NO_PAYMENTS' => 'bx_market_enable_no_payments',
                'PARAM_USE_ICON' => 'bx_market_enable_icon',
                'OBJECT_STORAGE' => 'bx_market_photos',
                'OBJECT_STORAGE_FILES' => 'bx_market_files',
                'OBJECT_UPLOADERS' => ['bx_market_html5'],
                'OBJECT_IMAGES_TRANSCODER_PREVIEW' => 'bx_market_preview',
                'OBJECT_PRIVACY_PURCHASE' => 'bx_market_allow_purchase_to',
                'OBJECT_PRIVACY_COMMENT' => 'bx_market_allow_comment_to',
                'OBJECT_PRIVACY_VOTE' => 'bx_market_allow_vote_to',
                'OBJECT_FORM_ENTRY_DISPLAY_ADD' => 'bx_market_entry_add',
                'OBJECT_FORM_ENTRY_DISPLAY_EDIT' => 'bx_market_entry_edit',
                'OBJECT_FORM_ENTRY_DISPLAY_VIEW' => 'bx_market_entry_view',
                'OBJECT_FORM_ENTRY_DISPLAY_VIEW_FULL' => 'bx_market_entry_view_full',
                'OBJECT_FORM_ENTRY_DISPLAY_DELETE' => 'bx_market_entry_delete',
            ];

            public function getJsObject(string $sType): string
            {
                return 'oBxMarket' . ucfirst($sType);
            }
        };
    }

    private function buildFormForDisplay(string $sDisplay, bool $bViewMode, bool $bIsApi): BxMarketFormEntry
    {
        $oConfig = $this->stubMarketConfig();
        $oDb = new class {
            public function getParam(string $sName): string
            {
                return $sName === 'bx_market_enable_no_payments' ? 'on' : '';
            }
        };
        $oModule = new class($oConfig, $oDb) {
            public object $_oConfig;
            public object $_oDb;

            public function __construct(object $oConfig, object $oDb)
            {
                $this->_oConfig = $oConfig;
                $this->_oDb = $oDb;
            }

            public function checkAllowedSetCover(): int
            {
                return CHECK_ACTION_RESULT_ALLOWED;
            }

            public function checkAllowedSetSubentries(): int
            {
                return CHECK_ACTION_RESULT_NOT_ALLOWED;
            }
        };

        $aInfo = [
            'params' => [
                'display' => $sDisplay,
                'view_mode' => $bViewMode ? 1 : 0,
                'db' => ['table' => 'bx_market_products', 'key' => 'id'],
            ],
            'inputs' => [
                'cat' => ['type' => 'select', 'name' => 'cat', 'caption' => 'Category'],
                'added' => ['type' => 'datetime', 'name' => 'added', 'caption' => 'Created'],
                'changed' => ['type' => 'datetime', 'name' => 'changed', 'caption' => 'Updated'],
            ],
        ];

        // Instantiate without parent DB-dependent constructor, then run the real _shouldAddImageFieldsApi/_addImageFieldsApi methods.
        $oForm = (new ReflectionClass(BxMarketFormEntry::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($oForm, 'MODULE', 'bx_market', BxBaseModGeneralFormEntry::class);
        $this->bxSetProtected($oForm, '_oModule', $oModule, BxBaseModGeneralFormEntry::class);
        $this->bxSetProtected($oForm, '_bIsApi', $bIsApi, BxDolForm::class);
        $this->bxSetProtected($oForm, '_aImageFieldsApi', [], BxMarketFormEntry::class);
        $this->bxSetProtected($oForm, '_aContentInfoApi', [], BxMarketFormEntry::class);
        $oForm->aParams = $aInfo['params'];
        $oForm->aInputs = $aInfo['inputs'];

        $oShouldAdd = new ReflectionMethod(BxMarketFormEntry::class, '_shouldAddImageFieldsApi');
        if ($oShouldAdd->invoke($oForm)) {
            $oAdd = new ReflectionMethod(BxMarketFormEntry::class, '_addImageFieldsApi');
            $oAdd->invoke($oForm);
        }

        return $oForm;
    }

    public function testViewAndDeleteDisplaysDoNotInjectApiImageFields(): void
    {
        foreach (['bx_market_entry_view' => true, 'bx_market_entry_view_full' => true, 'bx_market_entry_delete' => false] as $sDisplay => $bViewMode) {
            $oForm = $this->buildFormForDisplay($sDisplay, $bViewMode, true);
            $this->assertArrayNotHasKey('thumb', $oForm->aInputs, "Display $sDisplay must not include thumb input.");
            $this->assertArrayNotHasKey('cover', $oForm->aInputs, "Display $sDisplay must not include cover input.");
        }
    }

    public function testAddAndEditDisplaysKeepApiImageFields(): void
    {
        foreach (['bx_market_entry_add', 'bx_market_entry_edit'] as $sDisplay) {
            $oForm = $this->buildFormForDisplay($sDisplay, false, true);
            $this->assertArrayHasKey('cover', $oForm->aInputs, "Display $sDisplay should include cover input in API mode.");
            $this->assertSame('files', $oForm->aInputs['cover']['type']);
        }
    }

    public function testNonApiAddAndEditDisplaysDoNotInjectApiImageFields(): void
    {
        foreach (['bx_market_entry_add', 'bx_market_entry_edit'] as $sDisplay) {
            $oForm = $this->buildFormForDisplay($sDisplay, false, false);
            $this->assertArrayNotHasKey('thumb', $oForm->aInputs);
            $this->assertArrayNotHasKey('cover', $oForm->aInputs);
        }
    }

    public function testGetAuthorAddonIsSafeForUndefinedProfile(): void
    {
        $oTemplate = (new ReflectionClass(BxMarketTemplate::class))->newInstanceWithoutConstructor();
        $oUndefined = BxDolProfileUndefined::getInstance();

        $sResult = $oTemplate->getAuthorAddon(['id' => 1], $oUndefined);
        $this->assertIsString($sResult);
    }

    public function testPageEntryIsAvailablePageSkipsLicenseCheckForGuestOrMissingEntry(): void
    {
        $oDb = new class {
            public int $iCalls = 0;
            public function hasLicense($iProfileId, $iProductId): bool
            {
                $this->iCalls++;
                return true;
            }
        };
        $oConfig = $this->stubMarketConfig();
        $oModule = new class($oConfig, $oDb) {
            public object $_oConfig;
            public object $_oDb;
            public function __construct(object $oConfig, object $oDb)
            {
                $this->_oConfig = $oConfig;
                $this->_oDb = $oDb;
            }
            public function isEntryActive($aContentInfo): bool
            {
                return false;
            }
        };

        $oPage = (new ReflectionClass(BxMarketPageEntry::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($oPage, '_oModule', $oModule, BxBaseModGeneralPageEntry::class);
        $this->bxSetProtected($oPage, '_aContentInfo', false, BxBaseModGeneralPageEntry::class);

        $oMethod = new ReflectionMethod(BxMarketPageEntry::class, '_isAvailablePage');
        $bAvailable = $oMethod->invoke($oPage, []);

        $this->assertFalse($bAvailable);
        $this->assertSame(0, $oDb->iCalls, 'hasLicense must not be queried for guests or missing entries.');
    }
}
