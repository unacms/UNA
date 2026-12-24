<?php

class FontAwesomeAliasesTest extends BxDolTestCase
{
    /**
     * The Font Awesome sets: the free one in the system template, and the Pro one of bx_fontawesome with its duotone mode.
     */
    public const SETS = [
        'template/css/icons.css' => ['before'],
        'modules/boonex/fontawesome/template/css/icons.css' => ['before', 'after'],
        'modules/boonex/fontawesome/template/css/fonts-duotone.css' => ['after'],
    ];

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

        $this->assertAliases($aIcons);
    }

    /**
     * Lucide names that the RC5 icon renames, the membership levels, the Studio dashboard and the reputation levels
     * store, drawn on a Font Awesome site as the icon they replaced or the nearest one.
     */
    public function testStoredLucideNamesResolveInBothSets(): void
    {
        $this->assertAliases([
            'file-headphone' => 'file-audio', 'file-play' => 'file-video', 'square-check-big' => 'check-square',
            'search-check' => 'search-location', 'shrink' => 'compress', 'briefcase-plus' => 'briefcase',
            'circle-fading-plus' => 'plus-circle', 'star-plus' => 'star', 'key-round' => 'key',
            'user-round-key' => 'user-lock', 'list-todo' => 'tasks', 'package' => 'box', 'shield-user' => 'user-shield',
            'user-round-arrow-left' => 'user', 'user-round-pen' => 'user-edit', 'sprout' => 'seedling',
        ]);
        // Font Awesome Pro has these icons under the Lucide names; the free set draws the ones they replaced.
        $this->assertAliases(['file-spreadsheet' => 'file-excel', 'file-chart-pie' => 'file-powerpoint'], ['template/css/icons.css']);
    }

    /**
     * An icon a migration writes is drawn by every icon set: Lucide reads the name, each Font Awesome set needs a rule
     * for it (an alias of the Font Awesome icon it stands for).
     */
    public function testIconsTheMigrationsWriteResolveInEverySet(): void
    {
        $sRoot = __DIR__ . '/../../../';
        $aFiles = array_merge(glob($sRoot . 'migrations/*.{sql,php}', GLOB_BRACE), glob($sRoot . 'modules/*/*/migrations/*.{sql,php}', GLOB_BRACE));
        $aNames = [];
        foreach ($aFiles as $sFile) {
            preg_match_all("/SET\s+`(?:icon|Icon|icon_font|header_icon)`\s*=\s*'([A-Za-z][A-Za-z0-9 _-]*)'/", file_get_contents($sFile), $aMatches);
            foreach ($aMatches[1] as $sCode) {
                $aParts = array_values(array_filter(preg_split('/\s+/', mb_strtolower($sCode)), fn($s) => !in_array($s, ['fa', 'fas', 'far', 'fab', 'fa-fw'], true) && strncmp($s, 'col-', 4) !== 0));
                if ($aParts && strncmp($aParts[0], 'brand-', 6) !== 0)
                    $aNames[$aParts[0]][] = mb_substr($sFile, mb_strlen($sRoot));
            }
        }
        $this->assertArrayHasKey('file-headphone', $aNames, 'The icon renames are found.');

        $aMissing = [];
        foreach (self::SETS as $sPath => $aLayers) {
            $sCss = file_get_contents($sRoot . $sPath);
            foreach ($aNames as $sName => $aWhere)
                foreach ($aLayers as $sLayer)
                    if (!preg_match('/\.sys-icon\.' . preg_quote($sName, '/') . ':' . $sLayer . '[,\s]/', $sCss))
                        $aMissing[] = $sPath . ': ' . $sName . ' (' . $aWhere[0] . ')';
        }
        $this->assertSame([], $aMissing);
    }

    /**
     * Each alias is a selector of the rule of the Font Awesome icon it stands for, in each set and in the duotone layer.
     */
    protected function assertAliases(array $aIcons, array $aPaths = ['template/css/icons.css', 'modules/boonex/fontawesome/template/css/icons.css']): void
    {
        foreach ($aPaths as $sPath) {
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
