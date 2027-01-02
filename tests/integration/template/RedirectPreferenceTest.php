<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RedirectPreferenceTest extends BxDolIntegrationTestCase
{
    private function render(bool $bSpam): string
    {
        $oMethod = new ReflectionMethod(BxBaseServices::class, '_getRedirectConfirmation');
        return $oMethod->invoke(new BxBaseServices(), 'https://example.invalid/page?x=1&lang=en#item', $bSpam);
    }

    public function testGuestsAndFlaggedLinksAlwaysAsk(): void
    {
        $this->bxBecomeGuest();
        $this->assertStringNotContainsString('type="checkbox"', $this->render(false));
        $this->bxLoginAsUser();
        $sWarning = $this->render(true);
        $this->assertStringContainsString('bx-btn-primary', $sWarning);
        $this->assertStringNotContainsString('type="checkbox"', $sWarning);
    }

    public function testPreferenceBelongsToTheCurrentProfile(): void
    {
        $this->bxLoginAsUser();
        $sOutput = $this->render(false);
        $this->assertGreaterThan(0, bx_get_logged_profile_id());
        $this->assertStringContainsString('data-profile="' . bx_get_logged_profile_id() . '"', $sOutput);
        $this->assertStringContainsString('type="checkbox"', $sOutput);
        $this->assertStringContainsString('data-url="https://example.invalid/page?x=1&amp;lang=en#item"', $sOutput);
    }
}
