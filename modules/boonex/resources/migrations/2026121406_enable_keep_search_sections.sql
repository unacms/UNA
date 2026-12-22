-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- RC5 matched the whole row, including the installation-dependent Order.
-- Remove only a later stock copy when the site already has that search section.
DELETE seeded FROM `sys_objects_search` AS seeded
JOIN `sys_objects_search` AS original
  ON original.`ObjectName` = seeded.`ObjectName` AND original.`ID` < seeded.`ID`
WHERE (BINARY seeded.`ObjectName`, BINARY seeded.`Title`, seeded.`Order`, seeded.`GlobalSearch`, BINARY seeded.`ClassName`, BINARY seeded.`ClassPath`) IN (
    ('bx_resources', '_bx_resources', '39', '1', 'BxResourcesSearchResult', 'modules/boonex/resources/classes/BxResourcesSearchResult.php'),
    ('bx_resources_cmts', '_bx_resources_cmts', '40', '1', 'BxResourcesCmtsSearchResult', 'modules/boonex/resources/classes/BxResourcesCmtsSearchResult.php')
);
