DELETE l, s FROM `sys_localization_languages` l LEFT JOIN `sys_localization_strings` s ON l.`ID` = s.`IDLanguage` WHERE l.`Name` = '{{code}}';
SET @sName = 'lang_{{slug}}';
DELETE t, c, o FROM `sys_options_types` t LEFT JOIN `sys_options_categories` c ON t.`id` = c.`type_id` LEFT JOIN `sys_options` o ON c.`id` = o.`category_id` WHERE t.`name` = @sName;
DELETE p, w, b, a FROM `sys_std_pages` p LEFT JOIN `sys_std_widgets` w ON p.`id` = w.`page_id` LEFT JOIN `sys_std_widgets_bookmarks` b ON w.`id` = b.`widget_id` LEFT JOIN `sys_std_pages_widgets` a ON w.`id` = a.`widget_id` WHERE p.`name` = @sName;
