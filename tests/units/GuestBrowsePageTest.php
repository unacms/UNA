<?php

class GuestBrowsePageTest extends BxDolTestCase
{
    public function testOnlyBoundedFirstGuestPagesUseTheStandardBrowseResult(): void
    {
        $oModule = new class extends BxBaseModGeneralModule {
            public function __construct() {}

            public function canEmbed($oSearch, $sType = 'browse', $bGuest = true): bool
            {
                return $this->_canEmbedGuestBrowse($oSearch, $sType, $bGuest);
            }
        };
        $oSearch = new class extends BxBaseModGeneralSearchResult {
            public function __construct() {}
        };
        $oSearch->aCurrent = ['paginate' => ['start' => 0, 'perPage' => '24']];
        $this->assertTrue($oModule->canEmbed($oSearch));
        $this->assertFalse($oModule->canEmbed($oSearch, 'browse', false));
        $this->assertFalse($oModule->canEmbed($oSearch, 'browse_simple'));
        $this->assertFalse($oModule->canEmbed(new stdClass()));
        $oSearch->aCurrent['api_request_url'] = '/custom';
        $this->assertFalse($oModule->canEmbed($oSearch));
        unset($oSearch->aCurrent['api_request_url']);
        $oSearch->aCurrent['paginate']['start'] = 24;
        $this->assertFalse($oModule->canEmbed($oSearch));

        foreach ([0, -1, null, 51, 'invalid'] as $mixedPageSize) {
            $oSearch->aCurrent['paginate'] = ['start' => 0, 'perPage' => $mixedPageSize];
            $this->assertFalse($oModule->canEmbed($oSearch));
        }
    }
}
