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
        $aParams = ['lang' => (int)$iLanguage];
        $sAccess = '';
        if ($iLevel !== null) {
            $sAccess = ' AND (p.`visible_for_levels` & :page) AND (b.`visible_for_levels` & :block)';
            $aParams['page'] = $aParams['block'] = (int)$iLevel;
        }

        // An index rebuild has no viewer. Keep pages with custom checks in UNA.
        if ($sKeyword === null)
            $sAccess .= " AND p.`override_class_name` = '' AND b.`type` <> 'wiki'";
        else {
            // Wiki maintains its own searchable copy. Preserve Studio's search mode for it.
            $bLike = getParam('useLikeOperator') === 'on';
            $sStored = $bLike ? 'b.`text` LIKE :term' : 'MATCH(b.`text`) AGAINST (:term)';
            $sAccess .= " AND (b.`type` <> 'wiki' OR $sStored)";
            $aParams['term'] = $bLike ? '%' . preg_replace('/\s+/', '%', $sKeyword) . '%' : $sKeyword;
        }

        $iAfter = 0;
        do {
            $aRows = $oDb->getAll("SELECT b.`id`, b.`object`, p.`uri`, p.`title`, p.`override_class_name`,
                    (p.`visible_for_levels` & b.`visible_for_levels` & 1) AND b.`active` = 1 AS `public_web`,
                    b.`type`, CASE b.`type` WHEN 'lang' THEN s.`String` WHEN 'wiki' THEN b.`text` ELSE b.`content` END AS `body`
                FROM `sys_pages_blocks` b
                JOIN `sys_objects_page` p ON p.`object` = b.`object`
                JOIN `sys_pages_layouts` l ON l.`id` = p.`layout_id`
                LEFT JOIN `sys_localization_keys` k ON b.`type` = 'lang' AND k.`Key` = TRIM(b.`content`)
                LEFT JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID` AND s.`IDLanguage` = :lang
                WHERE b.`id` > :after AND b.`$sActive` = 1 AND b.`cell_id` BETWEEN 1 AND l.`cells_number`
                    AND b.`type` IN ('lang', 'html', 'raw', 'creative', 'wiki')
                    AND p.`url` <> '' AND p.`content_info` = '' $sAccess
                ORDER BY b.`id` LIMIT 64", $aParams + ['after' => $iAfter]);
            foreach ($aRows as $aRow) {
                $iAfter = (int)$aRow['id'];
                $sBody = self::plainText((string)$aRow['body']);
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
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($sBody, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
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
