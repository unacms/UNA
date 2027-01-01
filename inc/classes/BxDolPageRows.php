<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Page-local rows. "1;1:1:1;!1;1:2" describes seven cells, with the third
 * row at window width. Cell numbers are positions, as in a layout template.
 */
class BxDolPageRows
{
    public const MAX_ROWS = 16;
    public const MAX_COLUMNS = 6;

    public static function weightsPattern(): string
    {
        return '[1-9][0-9]?(?::[1-9][0-9]?){0,' . (self::MAX_COLUMNS - 1) . '}';
    }

    public static function parse($sValue): array
    {
        if (!is_string($sValue) || $sValue === '' || get_mb_len($sValue) > self::MAX_ROWS * (3 * self::MAX_COLUMNS + 1))
            return [];

        $aParts = explode(';', $sValue);
        if (count($aParts) > self::MAX_ROWS)
            return [];

        $aRows = [];
        foreach ($aParts as $sPart) {
            if (!preg_match('/^(!?)(' . self::weightsPattern() . ')$/D', $sPart, $aMatches))
                return [];

            $aRows[] = ['full' => $aMatches[1] === '!', 'columns' => array_map('intval', explode(':', $aMatches[2]))];
        }
        return $aRows;
    }

    // API v2 and service discovery also consume page rows without constructing a page.
    public static function resolve(array $aPage): array
    {
        if (!empty($aPage['layout_rows']) && empty($aPage['grid_rows'])) {
            $aRows = self::parse($aPage['layout_rows']);
            if ($aRows) {
                $aPage['grid_rows'] = $aRows;
                $aPage['cells_number'] = self::countCells($aRows);
            }
        }
        return $aPage;
    }

    public static function countCells(array $aRows): int
    {
        return array_sum(array_map('count', array_column($aRows, 'columns')));
    }

    public static function render($oTemplate, array $aRows, array $aVars): string
    {
        $aGrid = [];
        $iCell = 0;
        foreach ($aRows as $aRow) {
            $aCells = [];
            $aTracks = [];
            foreach ($aRow['columns'] as $iWeight) {
                $iCell++;
                $aTracks[] = 'minmax(0,' . $iWeight . 'fr)';
                $aCells[] = ['number' => $iCell, 'track' => count($aTracks), 'blocks' => $aVars['cell_' . $iCell] ?? ''];
            }
            $aGrid[] = [
                'width' => $aRow['full'] ? 'bx-layout-edge' : 'bx-def-page-width mx-auto px-4 box-border',
                'tracks' => implode(' ', $aTracks),
                'bx_repeat:columns' => $aCells,
            ];
        }
        $aVars['bx_repeat:rows'] = $aGrid;
        return $oTemplate->parseHtmlByName('layout_rows.html', $aVars);
    }
}
