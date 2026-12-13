-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Members' home: equal side columns (top area, then 1/4 : 1/2 : 1/4, top_area_bar_content_bar), as the apps show it,
-- instead of the narrow left and wide right columns (topbottom_area_col2_col5_col3). Only where the home still has the
-- old default layout and nothing shows in its bottom area, which the new layout lacks. Blocks left in the bottom area
-- go unplaced (cell 0), as Studio does when a page moves to a layout with fewer cells.
SET @iHomeLayoutOld = (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'topbottom_area_col2_col5_col3' LIMIT 1);
SET @iHomeLayoutNew = (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'top_area_bar_content_bar' LIMIT 1);
SET @iHomeCellsNew = (SELECT `cells_number` FROM `sys_pages_layouts` WHERE `name` = 'top_area_bar_content_bar' LIMIT 1);

UPDATE `sys_objects_page` SET `layout_id` = @iHomeLayoutNew
WHERE `object` = 'sys_home' AND `layout_id` = @iHomeLayoutOld AND @iHomeLayoutNew IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `cell_id` > @iHomeCellsNew AND (`active` = 1 OR `active_api` = 1));

UPDATE `sys_pages_blocks` SET `cell_id` = 0
WHERE `object` = 'sys_home' AND `cell_id` > @iHomeCellsNew AND `active` = 0 AND `active_api` = 0
    AND @iHomeLayoutNew = (SELECT `layout_id` FROM `sys_objects_page` WHERE `object` = 'sys_home' LIMIT 1);
