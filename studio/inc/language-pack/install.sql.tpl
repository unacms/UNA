INSERT INTO `sys_localization_languages` (`Name`, `Flag`, `Title`, `Direction`, `LanguageCountry`, `Enabled`)
VALUES ('{{code}}', '{{flag}}', 0x{{title_hex}}, '{{direction}}', '', 0);

SET @sName = 'lang_{{slug}}';
SET @sCaption = '_lang_{{slug}}';
INSERT INTO `sys_std_pages` (`index`, `name`, `header`, `caption`, `icon`)
VALUES (3, @sName, @sCaption, @sCaption, 'wi-polyglot.svg');
SET @iPage = LAST_INSERT_ID();
SET @iHome = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iOrder = (SELECT COALESCE(MAX(`order`), 0) FROM `sys_std_pages_widgets` WHERE `page_id` = @iHome);
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`)
VALUES (@iPage, @sName, 'appearance', CONCAT('{url_studio}language.php?name=', @sName), '', 'wi-polyglot.svg', @sCaption, '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:20:"TemplStudioLanguages";}');
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) VALUES (@iHome, LAST_INSERT_ID(), @iOrder + 1);

INSERT INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('languages', @sName, @sCaption, 'wi-polyglot.svg', 2);
INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `order`) VALUES (LAST_INSERT_ID(), CONCAT(@sName, '_system'), @sCaption, 1);
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
VALUES (LAST_INSERT_ID(), CONCAT(@sName, '_switcher_title'), '_adm_pgt_txt_language', 0x{{title_hex}}, 'digit', '', '', '', 1);
