<?php

class ProfileImageFieldsTest extends BxDolTestCase
{
    private function form()
    {
        return new class extends BxBaseModProfileFormEntry {
            public $calls = [];

            public function __construct()
            {
                // The module registers an extra portrait. This display removes the cover.
                $this->_aImageFields = array_fill_keys(['picture', 'cover', 'badge', 'portrait'], []);
                $this->aInputs = array_fill_keys(['picture', 'badge', 'portrait', 'other'], []);
                $this->aInputs['other']['image_type'] = 'picture';
                $this->_aTrackFieldsChanges = [];
            }

            public function processFiles($sFieldFile, $iContentId = 0, $isAssociateWithContent = false)
            {
                $this->calls[] = ['upload', $sFieldFile, $iContentId, $isAssociateWithContent];
            }

            public function processFilesFlagsApi($sFieldFile, $iContentId)
            {
                $this->calls[] = ['flags', $sFieldFile, $iContentId];
            }

            public function processFileDeletion($sFieldFile, $iFileId)
            {
                $this->calls[] = ['delete', $sFieldFile, $iFileId];
            }

            public function replacePortrait()
            {
                $this->addTrackFields($this->getProfileImageFields(), ['portrait' => 7, 'cover' => 8]);
                $this->_aTrackFieldsChanges['portrait']['result'] = true;
            }
        };
    }

    public function testAddAssociatesOnlyRegisteredImagesOnTheDisplay(): void
    {
        $oForm = $this->form();
        $oForm->processProfileImages(42, true, true);
        $this->assertSame([
            ['upload', 'picture', 42, true],
            ['upload', 'badge', 42, true],
            ['upload', 'portrait', 42, true],
        ], $oForm->calls);
    }

    public function testEditDeletesOnlyTheReplacedImage(): void
    {
        $oForm = $this->form();
        $oForm->replacePortrait();
        $oForm->processProfileImages(42, false, false);
        $this->assertSame([
            ['upload', 'picture', 42, false],
            ['upload', 'badge', 42, false],
            ['upload', 'portrait', 42, false],
            ['delete', 'portrait', 7],
        ], $oForm->calls);
    }

    public function testApiEditAppliesFlagsBeforeDeletingThePreviousImage(): void
    {
        $oForm = $this->form();
        $oForm->replacePortrait();
        $oForm->processProfileImages(42, false, true);
        $this->assertSame([
            ['upload', 'picture', 42, false],
            ['flags', 'picture', 42],
            ['upload', 'badge', 42, false],
            ['flags', 'badge', 42],
            ['upload', 'portrait', 42, false],
            ['flags', 'portrait', 42],
            ['delete', 'portrait', 7],
        ], $oForm->calls);
    }
}
