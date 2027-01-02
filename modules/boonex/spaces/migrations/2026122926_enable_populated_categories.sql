-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

-- Update only the original category service. Leave custom parameters and copies on other pages alone.
UPDATE `sys_pages_blocks` SET `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:15:"categories_list";s:6:"params";a:2:{i:0;s:14:"bx_spaces_cats";i:1;a:2:{s:10:"show_empty";b:0;s:21:"show_empty_categories";b:0;}}s:5:"class";s:20:"TemplServiceCategory";}'
WHERE `module` = 'bx_spaces' AND `object` IN ('bx_spaces_category', '')
  AND `type` = 'service' AND `title` = '_bx_spaces_page_block_title_categories'
  AND BINARY `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:15:"categories_list";s:6:"params";a:2:{i:0;s:14:"bx_spaces_cats";i:1;a:2:{s:10:"show_empty";b:1;s:21:"show_empty_categories";b:1;}}s:5:"class";s:20:"TemplServiceCategory";}';
