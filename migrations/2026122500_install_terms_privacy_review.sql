-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

-- Terms of Service and Privacy Policy: ask the operator to review the default text (BxDolPage::isLangBlockToReview)
-- on a site that still has a default of an earlier release, in English or Russian. The next migrations,
-- 2026122501_install_terms_privacy_en and _ru, replace exactly these texts, so this one runs before them. A text the
-- operator has written matches no hash: it stays, and no note is shown for it.
-- The 15.0.0-RC5 baseline looked for the template with LF line breaks only, and sites installed from the
-- 15.0.0-RC4 package have it with CRLF.

-- MD5 of the one-line text before 15.0.0-RC4, then of the 15.0.0-RC4 template with LF and with CRLF; English, Russian.
UPDATE `sys_options` SET `value` = TRIM(BOTH ',' FROM CONCAT(`value`, ',_sys_page_lang_block_terms'))
WHERE `name` = 'sys_page_lang_blocks_review' AND FIND_IN_SET('_sys_page_lang_block_terms', REPLACE(`value`, ' ', '')) = 0
AND EXISTS (SELECT 1 FROM `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey`
    WHERE `k`.`Key` = '_sys_page_lang_block_terms' AND MD5(`s`.`String`) IN (
        '27fab0162490be8719e86d1d154b3abf', '73d6000079128a6f808390473a980731', '9097aae550885b1e7d7e6d31175a1924',
        '8afbcbe9b9f1aaf48c50ae2f37832392', 'b1cdbb4a88e63a6de86ebc64d1fb06a9', '8caa42772144bd0fc5a8f3fc5d35638a'));

UPDATE `sys_options` SET `value` = TRIM(BOTH ',' FROM CONCAT(`value`, ',_sys_page_lang_block_privacy'))
WHERE `name` = 'sys_page_lang_blocks_review' AND FIND_IN_SET('_sys_page_lang_block_privacy', REPLACE(`value`, ' ', '')) = 0
AND EXISTS (SELECT 1 FROM `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey`
    WHERE `k`.`Key` = '_sys_page_lang_block_privacy' AND MD5(`s`.`String`) IN (
        '61ff5a5353e823e6b946cfbdf901545b', '226ca533873afe6907c5912701dbf51c', 'b31b50ef2e41625c019d0a52053cce04',
        '984463e61eda58204cf285c883d53a70', 'ca7f7d8b6a990fa806b378b38cb58477', 'c6fc47e171ed49709e86369a3c51a7f0'));
