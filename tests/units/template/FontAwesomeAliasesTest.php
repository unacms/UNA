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
}
