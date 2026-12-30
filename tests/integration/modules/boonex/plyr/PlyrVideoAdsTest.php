<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PlyrVideoAdsTest extends BxDolIntegrationTestCase
{
    private const OPTION = 'bx_plyr_option_ad_tag';
    private const TAG = 'https://ads.example.org/vast?slot=main&format=video';

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_plyr'))
            $this->markTestSkipped('Plyr is not enabled.');
    }

    public function testStudioAndPlaybackRejectInvalidTags(): void
    {
        $aOption = BxDolDb::getInstance()->getRow('SELECT `type`, `check` FROM `sys_options` WHERE `name` = :name', ['name' => self::OPTION]);
        $this->assertSame('text', $aOption['type'], 'Studio must render an editable field.');
        $this->assertSame('AdTag', $aOption['check']);
        // Studio creates the settings form before it asks a module for its checker.
        new BxDolStudioForm(['form_attrs' => ['name' => 'plyr_settings']], BxDolTemplate::getInstance());
        $sHelper = bx_srv('bx_plyr', 'get_settings_checker_helper');
        $oChecker = new $sHelper();
        $this->assertTrue($oChecker->checkSegment('2', 1, 3));
        $this->assertFalse($oChecker->checkSegment('4', 1, 3));
        $this->assertTrue($oChecker->checkAdTag(''));
        $this->assertTrue($oChecker->checkAdTag(self::TAG));
        $this->assertFalse($oChecker->checkAdTag([self::TAG]));

        $oPlayer = clone BxDolPlayer::getObjectInstance('bx_plyr');
        $oPlayer->setCustomConf([]);
        $sBefore = getParam(self::OPTION);
        try {
            foreach(['http://ads.example.org/tag', '//ads.example.org/tag', 'https://user@ads.example.org/tag',
                'https://ads.example.org/tag#fragment', 'https://ads.example.org/tag?q=<tag>', 'not a URL'] as $sInvalid) {
                $this->assertFalse($oChecker->checkAdTag($sInvalid));
                setParam(self::OPTION, $sInvalid);
                $this->assertArrayNotHasKey('ads', $this->options($oPlayer->getCodeVideo(BX_PLAYER_STANDARD, [])));
            }
        }
        finally {
            setParam(self::OPTION, $sBefore);
        }
    }

    public function testOnlyStandardVideoUsesTheConfiguredTag(): void
    {
        $oPlayer = clone BxDolPlayer::getObjectInstance('bx_plyr');
        $oPlayer->setCustomConf([]);
        $sBefore = getParam(self::OPTION);
        try {
            setParam(self::OPTION, '');
            $this->assertArrayNotHasKey('ads', $this->options($oPlayer->getCodeVideo(BX_PLAYER_STANDARD, [])));
            setParam(self::OPTION, self::TAG);
            foreach([false, true] as $bDynamic) {
                $aOptions = $this->options($oPlayer->getCodeVideo(BX_PLAYER_STANDARD, [], $bDynamic));
                $this->assertSame(['enabled' => true, 'tagUrl' => self::TAG], $aOptions['ads']);
                $this->assertArrayNotHasKey('ads', $this->options($oPlayer->getCodeAudio(BX_PLAYER_STANDARD, [], $bDynamic)));
                foreach([BX_PLAYER_MINI, BX_PLAYER_EMBED] as $iMode)
                    $this->assertArrayNotHasKey('ads', $this->options($oPlayer->getCodeVideo($iMode, [], $bDynamic)));
            }

            $oPlayer->setCustomConf(['ads' => ['enabled' => false]]);
            $this->assertSame(['enabled' => false], $this->options($oPlayer->getCodeVideo(BX_PLAYER_STANDARD, []))['ads']);
        }
        finally {
            setParam(self::OPTION, $sBefore);
        }
    }

    private function options(string $sCode): array
    {
        $this->assertSame(1, preg_match('/new Plyr\([^,]+, (\{.*?\})\);/', $sCode, $aMatch));
        return json_decode($aMatch[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
