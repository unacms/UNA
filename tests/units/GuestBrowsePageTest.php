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

    public function testGuestEndRequiresTheCompleteLookaheadResult(): void
    {
        $fnEndsHere = static function ($aPaging, $aData): bool {
            $aPage = bx_api_guest_first_page(['data' => $aData], $aPaging);
            return ($aPage['has_more'] ?? null) === false;
        };
        $aPage = ['num' => 2, 'start' => 0, 'perPage' => '2'];
        $aRows = [['id' => 1], ['id' => 2]];
        $this->assertTrue($fnEndsHere($aPage, $aRows));
        $this->assertFalse($fnEndsHere(['num' => 0] + $aPage, []));
        $aExplicit = ['data' => $aRows, 'has_more' => true];
        $this->assertSame($aExplicit + ['guest_first_page' => true], bx_api_guest_first_page($aExplicit, $aPage));
        $this->assertTrue($fnEndsHere(['perPage' => 24] + $aPage, $aRows));
        $this->assertFalse($fnEndsHere(['num' => 3] + $aPage, $aRows));
        $this->assertFalse($fnEndsHere($aPage, [$aRows[0]]));
        $this->assertFalse($fnEndsHere(['start' => 2] + $aPage, $aRows));
        $this->assertFalse($fnEndsHere(['perPage' => 0] + $aPage, $aRows));
        $this->assertFalse($fnEndsHere([], $aRows));
    }
}
