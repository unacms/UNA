<?php

class AvatarSizeTest extends BxDolTestCase
{
    public function testTemplateSizesRemainTheFallbackForAllDimensions(): void
    {
        $aVars = BxTemplConfig::getInstance()->aLessConfig;
        $aVars['bx-size-thumb'] = '56px';
        $aVars['bx-margin'] = '12px';
        $oLess = new Less_Parser();
        $oLess->ModifyVars($aVars);
        $oLess->parseFile(BX_DIRECTORY_PATH_ROOT . 'template/css/default.less');
        $sCss = $oLess->getCss();

        $sSize = 'var(--bx-size-thumb, 3.5rem)';
        foreach (['width', 'height', 'min-height', 'max-height'] as $sProperty) {
            $this->assertStringContainsString($sProperty . ': ' . $sSize . ';', $sCss);
        }
        $this->assertStringContainsString('margin-left: calc(' . $sSize . ' + 0.75rem);', $sCss);
    }

    public function testTheSamePropertiesReachBothTemplates(): void
    {
        $oLess = new Less_Parser();
        $oLess->ModifyVars(BxTemplConfig::getInstance()->aLessConfig);
        $oLess->parseFile(BX_DIRECTORY_PATH_ROOT . 'template/css/default.less');
        $sLess = $oLess->getCss();
        $sTailwind = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/css/tailwind.css');

        foreach (['icon' => 'icon', 'thumb' => 'thumb', 'ava' => 'avatar', 'ava-big' => 'avatar-big'] as $sClass => $sToken) {
            foreach (['' => $sLess, '.bx-artificer ' => $sTailwind] as $sPrefix => $sCss) {
                $sSelector = $sPrefix . '.bx-def-' . $sClass . '-size';
                $sPattern = '/' . preg_quote($sSelector, '/') . '(?:,[^{]+)?\s*\{([^}]+)}/';
                $this->assertSame(1, preg_match($sPattern, $sCss, $aMatch), $sSelector);
                $this->assertStringContainsString('width: var(--bx-size-' . $sToken . ',', $aMatch[1]);
                $this->assertStringContainsString('height: var(--bx-size-' . $sToken . ',', $aMatch[1]);
            }
        }
    }
}
