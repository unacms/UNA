<?php

class FontAwesomeAliasesTest extends BxDolTestCase
{
    public function testTimelineAndActionIconsResolveInBothSets(): void
    {
        $aIcons = [
            'layout-list' => 'list-ul', 'rows-2' => 'grip-lines', 'square-check' => 'check-square',
            'calendar-days' => 'calendar-alt', 'refresh-ccw' => 'sync-alt', 'pin' => 'thumbtack',
            'ellipsis-vertical' => 'ellipsis-v', 'mail' => 'envelope', 'message-circle' => 'comment',
            'pencil-line' => 'pencil-alt', 'share-2' => 'share-alt', 'square-pen' => 'edit',
            'triangle-exclamation-point' => 'exclamation-triangle', 'user-x' => 'user-times', 'x' => 'times',
        ];

        $sDuotone = file_get_contents(__DIR__ . '/../../../modules/boonex/fontawesome/template/css/fonts-duotone.css');
        $sPro = file_get_contents(__DIR__ . '/../../../modules/boonex/fontawesome/template/css/icons.css');
        preg_match_all('/\.fad\.sys-icon\.([\w-]+):after/', $sPro, $aExplicit);
        preg_match_all('/\.sys-icon\.([\w-]+):after/', $sDuotone, $aDefault);
        $this->assertContains('qr-code', $aExplicit[1]);
        $this->assertSame([], array_diff($aExplicit[1], $aDefault[1]));

        foreach (['template/css/icons.css', 'modules/boonex/fontawesome/template/css/icons.css'] as $sPath) {
            $sCss = file_get_contents(__DIR__ . '/../../../' . $sPath);
            foreach ($aIcons as $sAlias => $sOriginal) {
                foreach (['before', 'after'] as $sLayer) {
                    if ($sLayer === 'after' && !str_contains($sCss, '.fad.sys-icon.'))
                        continue;
                    $sPrefix = $sLayer === 'after' ? '.fad.sys-icon.' : '.sys-icon.';
                    $sTarget = preg_quote($sPrefix . $sOriginal . ':' . $sLayer, '/');
                    $sName = preg_quote($sPrefix . $sAlias . ':' . $sLayer, '/');
                    $this->assertMatchesRegularExpression('/' . $sName . '[^{]*' . $sTarget . '[^{]*\{[^}]*content:/', $sCss, $sPath . ' ' . $sAlias);
                }
            }
        }
    }

    public function testBrandAliasesUseTheBrandsFaceInEveryMode(): void
    {
        $sPro = 'modules/boonex/fontawesome/template/css/fonts-';
        foreach (['template/css/icons.css', $sPro . 'all.css', $sPro . 'light.css', $sPro . 'duotone.css'] as $sPath) {
            $sCss = file_get_contents(__DIR__ . '/../../../' . $sPath);
            foreach (['facebook', 'linkedin', 'pinterest', 'whatsapp', 'x'] as $sBrand) {
                $sSelector = '/\.sys-icon:is\([^)]*\.brand-' . $sBrand . '\b[^)]*\)';
                $this->assertMatchesRegularExpression($sSelector . "\s*\{[^}]*font-family: 'sys-user-fab', sans-serif;[^}]*font-weight: normal;/", $sCss);
                if ($sPath === $sPro . 'duotone.css')
                    $this->assertMatchesRegularExpression($sSelector . ':not\(\.fab\):before\s*\{[^}]*position: static;/', $sCss);
            }
        }
    }
}
