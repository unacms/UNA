<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileCompletionBlockTest extends BxDolIntegrationTestCase
{
    public function testGuestAndSharedCacheNeverGetPersonalPrompts(): void
    {
        $this->bxBecomeGuest();
        $this->assertSame('', BxDolProfileCompletion::getBlock());
        $this->bxLoginAsUser();
        $aPrevious = BxDolPage::getBlockProcessing();
        try {
            BxDolPage::setBlockProcessing(['cache_lifetime' => 60]);
            $this->assertSame('', BxDolProfileCompletion::getBlock());
        } finally {
            BxDolPage::setBlockProcessing($aPrevious);
        }
    }

    public function testStudioSuppliesAllThreeModesAndFieldVisibilityIsRespected(): void
    {
        $this->bxLoginAsUser();
        $aModes = bx_srv('system', 'get_profile_completion_modes', [], 'TemplServiceProfiles');
        $this->assertSame(['required', 'all', 'selected'], array_keys($aModes));
        $aInputs = [
            ['type' => 'text', 'name' => 'hidden', 'caption' => 'Hidden', 'visible_for_levels' => 0],
            ['type' => 'text', 'name' => 'shown', 'caption' => 'Shown', 'visible_for_levels' => 2147483647]
        ];
        $aResult = BxDolProfileCompletion::questions($aInputs, ['hidden' => '', 'shown' => ''], 'all', [], 1, false);
        $this->assertSame(['shown'], array_column($aResult['questions'], 'name'));
    }
}
