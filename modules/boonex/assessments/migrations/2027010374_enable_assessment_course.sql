-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
SET @sCourseTests = 'a:3:{s:6:"module";s:14:"bx_assessments";s:6:"method";s:12:"course_tests";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}';
SET @iCourseTestsOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`)
SELECT '', 0, 'bx_assessments', '_bx_assessments', '_bx_assessments', 11, 2147483646, 'service', @sCourseTests, 0, 1, @iCourseTestsOrder + 1
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '' AND `module` = 'bx_assessments' AND `content` = @sCourseTests);
