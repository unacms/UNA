<?php

class GuestCssLocationTest extends BxDolTestCase
{
    private function template()
    {
        return new class extends BxDolTemplate {
            public int $iLookups = 0;

            public function __construct()
            {
                $this->_sSubPath = 'test/';
                $this->_sFolderCss = 'css/';
                $this->_aLocations = [];
                $this->aPage = ['css_system' => [], 'css_compiled' => []];
            }

            public function _getAbsoluteLocationCss($sType, $sName)
            {
                $this->iLookups++;
                return parent::_getAbsoluteLocationCss($sType, $sName);
            }

            public function compiled()
            {
                return array_values($this->aPage['css_compiled']);
            }
        };
    }

    public function testTemporaryLocationsRespectOverrideOrderAndReusePreviousLookups(): void
    {
        $oTemplate = $this->template();
        $sPath = BX_DIRECTORY_PATH_MODULES . 'base/profile/';
        $sFile = 'template/css/main.css';
        $oTemplate->addLocation('first', $sPath, '/first/');
        $oTemplate->addLocation('second', $sPath, '/second/');
        self::assertSame('/second/' . $sFile, $oTemplate->getCssUrl('main.css'));
        self::assertSame(realpath($sPath . $sFile), $oTemplate->getCssPath('main.css'));
        self::assertSame(2, $oTemplate->iLookups);

        $oTemplate->removeLocation('first');
        $oTemplate->addLocation('first', $sPath, '/first/');
        self::assertSame('/first/' . $sFile, $oTemplate->getCssUrl('main.css'));
        $oTemplate->removeLocation('second');
        $oTemplate->addLocation('second', $sPath, '/second/');
        self::assertSame('/second/' . $sFile, $oTemplate->getCssUrl('main.css'));
        self::assertSame(4, $oTemplate->iLookups);

        $oTemplate->addLocation('second', $sPath, '/replacement/');
        self::assertSame('/replacement/' . $sFile, $oTemplate->getCssUrl('main.css'));
        self::assertSame(6, $oTemplate->iLookups);
    }

    public function testRepeatedLookupDoesNotSkipRegistrationOrRemoval(): void
    {
        $oTemplate = $this->template();
        $oTemplate->addLocation('profile', BX_DIRECTORY_PATH_MODULES . 'base/profile/', '/profile/');
        $oTemplate->addCss(['main.css', 'main.css', 'forms.css']);
        self::assertCount(2, $oTemplate->compiled());
        $oTemplate->deleteCss('main.css');
        self::assertCount(1, $oTemplate->compiled());
        $oTemplate->addCss('main.css');
        self::assertSame('/profile/template/css/main.css', $oTemplate->compiled()[1]['url']);
        self::assertSame(4, $oTemplate->iLookups);
    }

    public function testWebReuseAndApiExclusionAreIndependentOfMemberState(): void
    {
        $iProfileId = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `type` <> 'system' AND `status` = 'active' ORDER BY `id` LIMIT 1");
        if (!$iProfileId)
            $this->markTestSkipped('No active profile installed.');

        $iPrevious = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $aGet = $_GET;
        try {
            $GLOBALS['glForceCurrentProfileId'] = $iProfileId;
            self::assertTrue(isLogged());
            $oTemplate = $this->template();
            $oTemplate->addLocation('profile', BX_DIRECTORY_PATH_MODULES . 'base/profile/', '/profile/');
            foreach ([false, true] as $bApi) {
                if ($bApi)
                    $_GET['api'] = '1';
                else
                    unset($_GET['api']);

                for ($i = 0; $i < 2; $i++)
                    self::assertSame('/profile/template/css/main.css', $oTemplate->getCssUrl('main.css'));

                self::assertSame($bApi ? 6 : 2, $oTemplate->iLookups);
            }
        } finally {
            $_GET = $aGet;
            if ($iPrevious === null)
                unset($GLOBALS['glForceCurrentProfileId']);
            else
                $GLOBALS['glForceCurrentProfileId'] = $iPrevious;
        }
    }

    public function testApiDoesNotUseGuestWebLookups(): void
    {
        $oTemplate = $this->template();
        $oTemplate->addLocation('profile', BX_DIRECTORY_PATH_MODULES . 'base/profile/', '/profile/');
        $aGet = $_GET;
        try {
            $_GET['api'] = '1';
            $oTemplate->getCssUrl('main.css');
            $oTemplate->getCssUrl('main.css');
            self::assertSame(4, $oTemplate->iLookups);
        } finally {
            $_GET = $aGet;
        }
    }

    public function testMissesAreRetriedAndInstancesAreIndependent(): void
    {
        foreach ([$this->template(), $this->template()] as $oTemplate) {
            $oTemplate->addLocation('profile', BX_DIRECTORY_PATH_MODULES . 'base/profile/', '/profile/');
            self::assertFalse($oTemplate->_locateFile('css', 'absent.css'));
            self::assertFalse($oTemplate->_locateFile('css', 'absent.css'));
            self::assertSame('/profile/template/css/main.css', $oTemplate->getCssUrl('main.css'));
            self::assertSame(6, $oTemplate->iLookups);
        }
    }
}
