<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** Search page text without rendering services or indexing their configuration. */
class BxDolPageSearchQuery extends BxDolDb
{
    public static function blocks($iLanguage, $iLevel, $sKeyword = null, $bApi = false)
    {
        $oDb = BxDolDb::getInstance();
        $sActive = $bApi ? 'active_api' : 'active';
        $aParams = [];
        $sAccess = '';
        if ($iLevel !== null) {
            $sAccess = ' AND (p.`visible_for_levels` & :page) AND (b.`visible_for_levels` & :block)';
            $aParams['page'] = $aParams['block'] = (int)$iLevel;
        }

        // Custom page constructors can change the active profile or navigation.
        // Only the standard Wiki renderer uses the base permissions for stored Wiki text.
        if ($sKeyword === null)
            $sAccess .= " AND p.`override_class_name` = '' AND b.`type` <> 'wiki'";
        else {
            $sAccess .= " AND (p.`override_class_name` = '' OR (b.`type` = 'wiki'
                AND p.`override_class_name` = 'BxTemplPageWiki' AND p.`override_class_file` = ''))";
            // Wiki maintains its own searchable copy. Preserve Studio's search mode for it.
            $bLike = getParam('useLikeOperator') === 'on';
            $sStored = $bLike ? 'b.`text` LIKE :term' : 'MATCH(b.`text`) AGAINST (:term)';
            $sAccess .= " AND (b.`type` <> 'wiki' OR $sStored)";
            $aParams['term'] = $bLike ? '%' . preg_replace('/\s+/', '%', $sKeyword) . '%' : $sKeyword;
        }

        $iAfter = 0;
        do {
            $aRows = $oDb->getAll("SELECT b.`id`, b.`object`, p.`uri`, p.`title`,
                    (p.`visible_for_levels` & b.`visible_for_levels` & 1) AND b.`active` = 1 AS `public_web`,
                    b.`type`, IF(b.`type` = 'wiki', b.`text`, b.`content`) AS `body`
                FROM `sys_pages_blocks` b
                JOIN `sys_objects_page` p ON p.`object` = b.`object`
                JOIN `sys_pages_layouts` l ON l.`id` = p.`layout_id`
                WHERE b.`id` > :after AND b.`$sActive` = 1 AND b.`cell_id` BETWEEN 1 AND l.`cells_number`
                    AND b.`type` IN ('lang', 'html', 'raw', 'creative', 'wiki')
                    AND p.`url` <> '' AND p.`content_info` = '' $sAccess
                ORDER BY b.`id` LIMIT 64", $aParams + ['after' => $iAfter]);

            // Joining a mediumtext block body to the prefix index on Key forces a
            // full dictionary scan. Resolve just the language keys in this batch.
            $aKeys = [];
            foreach ($aRows as $aRow)
                if ($aRow['type'] === 'lang')
                    $aKeys[] = trim($aRow['body']);

            $aStrings = $aKeys ? $oDb->getPairs("SELECT k.`Key`, s.`String`
                FROM `sys_localization_keys` k
                JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID` AND s.`IDLanguage` = :lang
                WHERE k.`Key` IN (" . $oDb->implode_escape(array_unique($aKeys)) . ")", 'Key', 'String', ['lang' => (int)$iLanguage]) : [];

            foreach ($aRows as $aRow) {
                $iAfter = (int)$aRow['id'];
                $sSource = $aRow['type'] === 'lang' ? ($aStrings[trim($aRow['body'])] ?? '') : $aRow['body'];
                $sBody = self::plainText((string)$sSource);
                if ($sBody === '')
                    continue;

                $aRow['body'] = $sBody;
                $aRow['document'] = hash('sha256', $iLanguage . ':' . $iAfter . ':' . $sBody);
                yield $aRow;
            }
        } while (count($aRows) === 64);
    }

    public static function plainText($sBody)
    {
        $sBody = preg_replace('/{{[~!].*?}}/s', ' ', $sBody);
        $sBody = preg_replace('~<(script|style|template)\b[^>]*>.*?(?:</\1\s*>|$)~is', ' ', $sBody);
        $sBody = strip_tags(preg_replace('~</?(?:p|div|li|br|h[1-6])\b[^>]*>~i', ' ', (string)$sBody));
        return trim((string)preg_replace('/\s+/u', ' ', html_entity_decode($sBody, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public static function newestFirst()
    {
        return ['order' => ' ORDER BY MAX(`sys_pages_blocks`.`text_updated`) DESC, `sys_objects_page`.`id` DESC'];
    }

    public static function condition($aIds)
    {
        return $aIds ? '`sys_pages_blocks`.`id` IN (' . implode(',', array_map('intval', $aIds)) . ')' : '0';
    }
}
