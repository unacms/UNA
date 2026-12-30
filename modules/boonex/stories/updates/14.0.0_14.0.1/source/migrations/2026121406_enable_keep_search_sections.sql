-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_stories', '_bx_stories', '49', '1', 'BxStoriesSearchResult', 'modules/boonex/stories/classes/BxStoriesSearchResult.php'),
    ('bx_stories_cmts', '_bx_stories_cmts', '50', '1', 'BxStoriesCmtsSearchResult', 'modules/boonex/stories/classes/BxStoriesCmtsSearchResult.php'),
    ('bx_stories_media', '_bx_stories_media', '51', '0', 'BxStoriesSearchResultMedia', 'modules/boonex/stories/classes/BxStoriesSearchResultMedia.php')
);
