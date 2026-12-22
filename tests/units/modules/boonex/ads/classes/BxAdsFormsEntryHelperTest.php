<?php

/**
 * Moving an ad to another category must recount both the category it left and the
 * one it joined; the edit form re-reads the row after the update, so the helper has
 * to keep the old category from onDataEditBefore.
 */
class BxAdsFormsEntryHelperTest extends BxDolTestCase
{
    public function testCategoryChangeRecountsOldAndNewCategory()
    {
        [$oHelper, $oModule] = $this->bxHelper();

        $aBefore = ['id' => 10, 'category' => 1];
        $aAfter = ['id' => 10, 'category' => 2];

        $this->bxEditBefore($oHelper, $aBefore);
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        $this->assertSame([$aAfter], $oModule->aStatsCalls);
        $this->assertSame([1], $oModule->aCategoryCalls);
    }

    public function testEditInSameCategoryRecountsItOnce()
    {
        [$oHelper, $oModule] = $this->bxHelper();

        $aBefore = ['id' => 10, 'category' => 1];
        $aAfter = ['id' => 10, 'category' => 1];

        $this->bxEditBefore($oHelper, $aBefore);
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        $this->assertSame([$aAfter], $oModule->aStatsCalls);
        $this->assertSame([], $oModule->aCategoryCalls);
    }

    public function testEditWithoutPreviousCategoryRecountsOnlyTheNewOne()
    {
        [$oHelper, $oModule] = $this->bxHelper();

        $aBefore = ['id' => 10];
        $aAfter = ['id' => 10, 'category' => 2];

        $this->bxEditBefore($oHelper, $aBefore);
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        $this->assertSame([$aAfter], $oModule->aStatsCalls);
        $this->assertSame([], $oModule->aCategoryCalls);
    }

    public function testRemovingTheCategoryRecountsTheOldOne()
    {
        [$oHelper, $oModule] = $this->bxHelper();

        $aBefore = ['id' => 10, 'category' => 1];
        $aAfter = ['id' => 10, 'category' => 0];

        $this->bxEditBefore($oHelper, $aBefore);
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        $this->assertSame([$aAfter], $oModule->aStatsCalls);
        $this->assertSame([1], $oModule->aCategoryCalls);
    }

    public function testOldCategoryIsNotRecountedTwice()
    {
        [$oHelper, $oModule] = $this->bxHelper();

        $aBefore = ['id' => 10, 'category' => 1];
        $aAfter = ['id' => 10, 'category' => 2];

        $this->bxEditBefore($oHelper, $aBefore);
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        // A second call without a new onDataEditBefore must not reuse the old category.
        $this->bxCallProtected($oHelper, '_updateCategoriesStatsAfterEdit', $aAfter);

        $this->assertSame([1], $oModule->aCategoryCalls);
    }

    private function bxHelper()
    {
        bx_import('FormsEntryHelper', ['path' => 'boonex/ads/', 'class_prefix' => 'BxAds']);

        $oConfig = new class {
            public $CNF = ['FIELD_ID' => 'id', 'FIELD_CATEGORY' => 'category'];
        };

        $oModule = new class($oConfig) {
            public $_oConfig;
            public $aStatsCalls = [];
            public $aCategoryCalls = [];

            public function __construct($oConfig)
            {
                $this->_oConfig = $oConfig;
            }

            public function serviceUpdateCategoriesStats($mixedContentInfo = false)
            {
                $this->aStatsCalls[] = $mixedContentInfo;
                return true;
            }

            public function serviceUpdateCategoriesStatsByCategory($iCategoryId = 0)
            {
                $this->aCategoryCalls[] = $iCategoryId;
                return true;
            }
        };

        return [new BxAdsFormsEntryHelper($oModule), $oModule];
    }

    private function bxEditBefore($oHelper, array $aContentInfo)
    {
        $aTrackTextFieldsChanges = null;
        $oProfile = null;
        $oForm = null;

        $oHelper->onDataEditBefore(10, $aContentInfo, $aTrackTextFieldsChanges, $oProfile, $oForm);
    }
}
