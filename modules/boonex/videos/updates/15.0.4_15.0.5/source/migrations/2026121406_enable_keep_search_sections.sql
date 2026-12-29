-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_videos', '_bx_videos', '56', '1', 'BxVideosSearchResult', 'modules/boonex/videos/classes/BxVideosSearchResult.php'),
    ('bx_videos_cmts', '_bx_videos_cmts', '57', '1', 'BxVideosCmtsSearchResult', 'modules/boonex/videos/classes/BxVideosCmtsSearchResult.php')
);
