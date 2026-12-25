-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_reviews', '_bx_reviews', '41', '1', 'BxReviewsSearchResult', 'modules/boonex/reviews/classes/BxReviewsSearchResult.php'),
    ('bx_reviews_products', '_bx_reviews_products', '42', '1', 'BxReviewsProductsSearchResult', 'modules/boonex/reviews/classes/BxReviewsSearchResult.php'),
    ('bx_reviews_cmts', '_bx_reviews_cmts', '43', '1', 'BxReviewsCmtsSearchResult', 'modules/boonex/reviews/classes/BxReviewsCmtsSearchResult.php')
);
