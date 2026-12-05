-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Discussions categories responsive breakpoints:
-- Show vertical left-column Categories on tablet & desktop (hidden_on = '1', phone only) and
-- horizontal pill Categories on phone & mobile app (hidden_on = '6', tablet | desktop) so
-- neither disappears at 1024px-1280px where tablet and desktop media queries overlap.

UPDATE `sys_pages_blocks`
SET `hidden_on` = '1'
WHERE `object` IN ('bx_forum_overview', 'bx_forum_home', 'bx_forum_category')
  AND `module` = 'bx_forum'
  AND `type` = 'menu'
  AND `content` = 'bx_forum_categories'
  AND `hidden_on` = '3';

UPDATE `sys_pages_blocks`
SET `hidden_on` = '6'
WHERE `object` IN ('bx_forum_overview', 'bx_forum_home', 'bx_forum_category')
  AND `module` = 'bx_forum'
  AND `type` = 'menu'
  AND `content` = 'bx_forum_categories_hor'
  AND `hidden_on` = '4';
