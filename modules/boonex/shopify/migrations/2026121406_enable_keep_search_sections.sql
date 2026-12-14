-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_shopify', '_bx_shopify', '44', '1', 'BxShopifySearchResult', 'modules/boonex/shopify/classes/BxShopifySearchResult.php'),
    ('bx_shopify_cmts', '_bx_shopify_cmts', '45', '1', 'BxShopifyCmtsSearchResult', 'modules/boonex/shopify/classes/BxShopifyCmtsSearchResult.php')
);
