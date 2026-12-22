<?php

class PlyrAssetsTest extends \PHPUnit\Framework\TestCase
{
    public function testDefaultIconsShipWithThePlayer(): void
    {
        $sModule = BX_DIRECTORY_PATH_MODULES . 'boonex/plyr/';
        $sPlayer = file_get_contents($sModule . 'classes/BxPlyrPlayer.php');
        $this->assertStringContainsString("'iconUrl' => BX_DOL_URL_MODULES . 'boonex/plyr/plugins/plyr/plyr.svg'", $sPlayer);
        $sSprite = file_get_contents($sModule . 'plugins/plyr/plyr.svg');
        foreach (['play', 'pause', 'volume'] as $sControl)
            $this->assertStringContainsString('id="plyr-' . $sControl . '"', $sSprite);
    }
}
