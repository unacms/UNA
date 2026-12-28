-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_posts', '_bx_posts', '37', '1', 'BxPostsSearchResult', 'modules/boonex/posts/classes/BxPostsSearchResult.php'),
    ('bx_posts_cmts', '_bx_posts_cmts', '38', '1', 'BxPostsCmtsSearchResult', 'modules/boonex/posts/classes/BxPostsCmtsSearchResult.php')
);
