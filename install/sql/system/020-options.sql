
-- --------------------------------------------------------

--
-- Table structure for table `sys_options`
--
CREATE TABLE `sys_options` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `category_id` int(11) unsigned NOT NULL default '0',
  `name` varchar(64) NOT NULL default '',
  `caption` varchar(255) NOT NULL default '',
  `info` varchar(255) NOT NULL default '',
  `value` mediumtext NOT NULL,
  `type` enum('value','digit','secret','secret_text','text','code','checkbox','select','combobox','file','image','list','rlist','rgb','rgba','datetime') NOT NULL default 'digit',
  `extra` text NOT NULL default '',
  `check` varchar(32) NOT NULL,
  `check_params` text NOT NULL,
  `check_error` varchar(255) NOT NULL default '',
  `order` int(11) default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name`(`name`),
  KEY `category_id` (`category_id`)
);

--
-- Table structure for table `sys_options_categories`
--
CREATE TABLE `sys_options_categories` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `type_id` int(11) unsigned NOT NULL default '0',
  `name` varchar(64) NOT NULL default '',
  `caption` varchar(64) NOT NULL default '',
  `hidden` tinyint(1) NOT NULL default '0',
  `order` int(11) default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name`(`name`)
);

--
-- Table structure for table `sys_options_types`
--
CREATE TABLE `sys_options_types` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `group` varchar(64) NOT NULL default '',
  `name` varchar(64) NOT NULL default '',
  `caption` varchar(64) NOT NULL default '',
  `icon` varchar(255) NOT NULL default '',
  `order` int(11) default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name`(`name`)
);

--
-- Dumping data for tables `sys_options_types`
--
-- Global: what the operator sets up first (Site, Account, Security...). Advanced, right after it in the side menu:
-- server settings (cache engines, storage, push and SMS providers, sockets).
INSERT INTO `sys_options_types`(`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system', '_adm_stg_cpt_type_system', 'mi-cog.svg', 1);
SET @iTypeId = LAST_INSERT_ID();

INSERT INTO `sys_options_types`(`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'advanced', '_adm_stg_cpt_type_advanced', 'mi-set-advanced.svg', 9);
SET @iTypeIdAdvanced = LAST_INSERT_ID();

--
-- CATEGORY (HIDDEN): Hidden
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'hidden', '_adm_stg_cpt_category_hidden', 1, 0);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_cron_time', '_adm_stg_cpt_option_sys_cron_time', '0', 'digit', '', '', '', '', 2),
(@iCategoryId, 'sys_cron_success_time', '_adm_stg_cpt_option_sys_cron_success_time', '0', 'digit', '', '', '', '', 3),
(@iCategoryId, 'sys_ssl_expiry_time', '_adm_stg_cpt_option_sys_ssl_expiry_time', '0', 'digit', '', '', '', '', 13),
(@iCategoryId, 'sys_upgrade_channel', '_adm_stg_cpt_option_sys_upgrade_channel', 'dev', 'select', 'stable,beta,dev', '', '', '', 4),
(@iCategoryId, 'sys_revision', '_adm_stg_cpt_option_sys_revision', '0', 'digit', '', '', '', '', 5),
(@iCategoryId, 'sys_eq_time', '_adm_stg_cpt_option_sys_eq_time', '0', 'digit', '', '', '', '', 6),
(@iCategoryId, 'sys_push_queue_time', '_adm_stg_cpt_option_sys_push_queue_time', '0', 'digit', '', '', '', '', 7),
(@iCategoryId, 'sys_audit_report', '_adm_stg_cpt_option_sys_audit_report', '', 'text', '', '', '', '', 8),
(@iCategoryId, 'sys_transcoder_unsigned_before', '_adm_stg_cpt_option_sys_transcoder_unsigned_before', '0', 'digit', '', '', '', '', 9),

(@iCategoryId, 'sys_ftp_login', '_adm_stg_cpt_option_sys_ftp_login', '', 'digit', '', '', '', '', 10),
(@iCategoryId, 'sys_ftp_password', '_adm_stg_cpt_option_sys_ftp_password', '', 'secret', '', '', '', '', 11),
(@iCategoryId, 'sys_ftp_dir', '_adm_stg_cpt_option_sys_ftp_dir', '', 'digit', '', '', '', '', 12),

(@iCategoryId, 'sys_template_cache_image_enable', '_adm_stg_cpt_option_sys_template_cache_image_enable', '', 'checkbox', '', '', '', '', 20),
(@iCategoryId, 'sys_template_cache_image_max_size', '_adm_stg_cpt_option_sys_template_cache_image_max_size', '5', 'digit', '', 'Segment', 'a:2:{s:3:"min";i:1;s:3:"max";i:10;}', '_adm_stg_cpt_option_sys_template_cache_image_max_size_err', 21),

(@iCategoryId, 'sys_email_attachable_email_templates', '_adm_stg_cpt_option_sys_email_attachable_email_templates', '', 'digit', '', '', '', '', 31),

(@iCategoryId, 'sys_redirect_after_account_added', '_adm_stg_cpt_option_sys_redirect_after_account_added', 'page.php?i=account-profile-switcher&register=1', 'digit', '', '', '', '', 40),
(@iCategoryId, 'sys_redirect_after_email_confirmation', '_adm_stg_cpt_option_sys_redirect_after_email_confirmation', '', 'digit', '', '', '', '', 41),

(@iCategoryId, 'sys_editor_default', '_adm_stg_cpt_option_sys_editor_default', 'sys_quill', 'digit', '', '', '', '', 50),
(@iCategoryId, 'sys_player_default', '_adm_stg_cpt_option_sys_player_default', 'sys_html5', 'digit', '', '', '', '', 55),
(@iCategoryId, 'sys_player_default_format', '_adm_stg_cpt_option_sys_player_default_quality', 'hd', 'select', 'sd,hd', '', '', '', 56),

(@iCategoryId, 'sys_live_updates_interval', '_adm_stg_cpt_option_sys_live_updates_interval', '10000', 'digit', '', '', '', '', 60),

(@iCategoryId, 'sys_quill_insert_as_plain_text', '_adm_stg_cpt_option_sys_quill_insert_as_plain_text', '', 'checkbox', '', '', '', '', 65),
(@iCategoryId, 'sys_quill_allow_empty_tags', '_adm_stg_cpt_option_sys_quill_allow_empty_tags', 'on', 'checkbox', '', '', '', '', 66),
(@iCategoryId, 'sys_quill_allowed_tags_mini', '_adm_stg_cpt_option_sys_quill_allowed_tags_mini', '', 'digit', '', '', '', '', 67),
(@iCategoryId, 'sys_quill_allowed_tags_standard', '_adm_stg_cpt_option_sys_quill_allowed_tags_standard', '', 'digit', '', '', '', '', 68),
(@iCategoryId, 'sys_quill_allowed_tags_full', '_adm_stg_cpt_option_sys_quill_allowed_tags_full', '', 'digit', '', '', '', '', 69),
(@iCategoryId, 'sys_quill_toolbar_mini', '_adm_stg_cpt_option_sys_quill_toolbar_mini', '[\'bold\',\'italic\',\'underline\',\'clean\',{\'list\':\'ordered\'}, {\'list\':\'bullet\'},{ \'align\':\'\'},{\'align\':\'center\'},{\'align\':\'right\'},\'blockquote\',\'link\',\'image\',\'embed\']', 'digit', '', '', '', '', 70),
(@iCategoryId, 'sys_quill_toolbar_standard', '_adm_stg_cpt_option_sys_quill_toolbar_standard', '[\'bold\',\'italic\',\'underline\',\'clean\',{ \'header\': [1, 2, 3, 4, 5, 6, false] },{\'list\':\'ordered\'}, {\'list\':\'bullet\'},{\'indent\': \'-1\'},{\'indent\': \'+1\'},{ \'align\':\'\'},{\'align\':\'center\'},{\'align\':\'right\'},{\'align\':\'justify\'},\'blockquote\',\'link\',\'image\',\'embed\',\'emoji\']', 'digit', '', '', '', '', 73),
(@iCategoryId, 'sys_quill_toolbar_full', '_adm_stg_cpt_option_sys_quill_toolbar_full', '[{ \'header\': [1, 2, 3, 4, 5, 6, false] },\'bold\',\'italic\',\'underline\',\'clean\'],
  [{ \'align\': [] },{\'list\':\'ordered\'}, {\'list\':\'bullet\'},{\'indent\': \'-1\'},{\'indent\': \'+1\'},\'blockquote\',{ \'color\': [] }, { \'background\': [] },{ \'direction\': \'rtl\' },\'link\',\'image\',\'embed\',\'code-block\',\'emoji\',\'show-html\']', 'digit', '', '', '', '', 76),

(@iCategoryId, 'sys_search_keyword_min_len', '_adm_stg_cpt_option_sys_search_keyword_min_len', '1', 'digit', '', '', '', '', 80),

(@iCategoryId, 'sys_relations_enable', '_adm_stg_cpt_option_sys_relations_enable', '', 'checkbox', '', '', '', '', 90),
(@iCategoryId, 'sys_relations', '_adm_stg_cpt_option_sys_relations', '', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:21:"get_options_relations";s:6:"params";a:0:{}s:5:"class";s:13:"TemplServices";}', '', '', '', 91),

(@iCategoryId, 'enable_gd', '_adm_stg_cpt_option_enable_gd', 'on', 'checkbox', '', '', '', '', 100),
(@iCategoryId, 'sys_transcoder_queue_storage', '_adm_stg_cpt_option_sys_transcoder_queue_storage', '', 'checkbox', '', '', '', '', 105),
(@iCategoryId, 'sys_session_lifetime_in_min', '_adm_stg_cpt_option_sys_session_lifetime_in_min', '129600', 'digit', '', '', '', '', 110),
(@iCategoryId, 'sys_session_auth', '_adm_stg_cpt_option_sys_session_auth', 'on', 'checkbox', '', '', '', '', 112),

(@iCategoryId, 'sys_logs_storage_default', '_adm_stg_cpt_option_sys_logs_storage_default', 'Folder', 'select', 'Folder,PHPLog,STDErr', '', '', '', 130),
(@iCategoryId, 'sys_logs_level', '_adm_stg_cpt_option_sys_logs_level', 'ERROR', 'select', 'ERROR,WARNING,INFO,DEBUG', '', '', '', 132),

(@iCategoryId, 'sys_default_socket_timeout', '_adm_stg_cpt_option_sys_default_socket_timeout', '30', 'digit', '', '', '', '', 140),
(@iCategoryId, 'sys_default_curl_timeout', '_adm_stg_cpt_option_sys_default_curl_timeout', '30', 'digit', '', '', '', '', 141),
(@iCategoryId, 'sys_curl_ssl_allow_untrusted', '_adm_stg_cpt_option_sys_ssl_allow_untrusted', '', 'checkbox', '', '', '', '', 145),

(@iCategoryId, 'sys_csp_frame_ancestors', '_adm_stg_cpt_option_sys_csp_frame_ancestors', '*', 'digit', '', '', '', '', 150),
(@iCategoryId, 'sys_x_frame_options', '_adm_stg_cpt_option_sys_x_frame_options', 'SAMEORIGIN', 'select', 'Off,SAMEORIGIN,DENY', '', '', '', 151),
(@iCategoryId, 'sys_samesite_cookies', '_adm_stg_cpt_option_sys_samesite_cookies', 'Lax', 'select', 'None,Lax,Strict', '', '', '', 152),

(@iCategoryId, 'sys_notify_to_approve_by_role', '_adm_stg_cpt_option_sys_notify_to_approve_by_role', '', 'checkbox', '', '', '', '', 160),

(@iCategoryId, 'sys_fixed_header', '_adm_stg_cpt_option_sys_fixed_header', '', 'checkbox', '', '', '', '', 170),

(@iCategoryId, 'sys_css_media_classes', '_adm_stg_cpt_option_sys_css_media_classes', '{"phone":"(max-width:720px)","phone2":"(min-width:533px) and (max-width:720px)","tablet":"(min-width:720px) and (max-width:1280px)","tablet2":"(min-width:1024px) and (max-width:1280px)","desktop":"(min-width:1280px)"}', 'digit', '', '', '', '', 180),
(@iCategoryId, 'sys_css_tailwind_default', '_adm_stg_cpt_option_sys_css_tailwind_default', 'tailwind.min.css', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:27:"get_options_taiwind_default";s:5:"class";s:13:"TemplServices";}', '', '', '', 181),
(@iCategoryId, 'sys_iconset_default', '_adm_stg_cpt_option_sys_iconset_default', 'sys_lucide', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:27:"get_options_iconset_default";s:5:"class";s:13:"TemplServices";}', '', '', '', 185),

(@iCategoryId, 'sys_files_ext_images', '_adm_stg_cpt_option_sys_files_ext_images', 'jpg,jpeg,jpe,gif,png,webp,svg', 'digit', '', '', '', '', 200),
(@iCategoryId, 'sys_files_ext_video', '_adm_stg_cpt_option_sys_files_ext_video', 'avi,flv,mpg,mpeg,wmv,mp4,m4v,mov,qt,divx,xvid,3gp,3g2,webm,mkv,ogv,ogg,rm,rmvb,asf,drc,ts', 'digit', '', '', '', '', 210),
(@iCategoryId, 'sys_files_ext_audio', '_adm_stg_cpt_option_sys_files_ext_audio', 'mp3,m4a,m4b,wma,wav,3gp', 'digit', '', '', '', '', 220),
(@iCategoryId, 'sys_files_ext_imagevideo', '_adm_stg_cpt_option_sys_files_ext_imagevideo', 'jpg,jpeg,jpe,gif,png,svg,webp,avi,flv,mpg,mpeg,wmv,mp4,m4v,mov,qt,divx,xvid,3gp,3g2,webm,mkv,ogv,ogg,rm,rmvb,asf,drc,ts', 'digit', '', '', '', '', 230),
(@iCategoryId, 'sys_files_ext_dangerous', '_adm_stg_cpt_option_sys_files_ext_dangerous', 'action,apk,app,bat,bin,cmd,com,command,cpl,csh,exe,gadget,inf,ins,inx,ipa,isu,job,jse,ksh,lnk,msc,msi,msp,mst,osx,out,paf,pif,prg,ps1,reg,rgs,run,sct,shb,shs,u3p,vb,vbe,vbs,vbscript,workflow,ws,wsf', 'digit', '', '', '', '', 240),

(@iCategoryId, 'sys_viewport_meta_tag', '_adm_stg_cpt_option_sys_viewport_meta_tag', 'width=device-width, initial-scale=1.0, minimum-scale=1.0', 'digit', '', '', '', '', 250),

(@iCategoryId, 'sys_form_lpc_enable', '_adm_stg_cpt_option_sys_form_lpc_enable', 'on', 'checkbox', '', '', '', '', 260),

(@iCategoryId, 'sys_std_show_header_left', '_adm_stg_cpt_option_sys_std_show_header_left', 'on', 'checkbox', '', '', '', '', 270),
(@iCategoryId, 'sys_std_show_header_left_search', '_adm_stg_cpt_option_sys_std_show_header_left_search', 'on', 'checkbox', '', '', '', '', 271),
(@iCategoryId, 'sys_std_show_header_center', '_adm_stg_cpt_option_sys_std_show_header_center', 'on', 'checkbox', '', '', '', '', 275),
(@iCategoryId, 'sys_std_show_header_right', '_adm_stg_cpt_option_sys_std_show_header_right', 'on', 'checkbox', '', '', '', '', 280),
(@iCategoryId, 'sys_std_show_header_right_search', '_adm_stg_cpt_option_sys_std_show_header_right_search', '', 'checkbox', '', '', '', '', 281),
(@iCategoryId, 'sys_std_show_header_right_site', '_adm_stg_cpt_option_sys_std_show_header_right_site', '', 'checkbox', '', '', '', '', 282),
(@iCategoryId, 'sys_std_show_launcher_left', '_adm_stg_cpt_option_sys_std_show_launcher_left', '', 'checkbox', '', '', '', '', 285),

(@iCategoryId, 'sys_std_pgt_etemplates_editor', '_adm_stg_cpt_option_sys_std_pgt_etemplates_editor', 'on', 'checkbox', '', '', '', '', 290),

(@iCategoryId, 'sys_bg_jobs_process_per_run', '_adm_stg_cpt_option_sys_bg_jobs_process_per_run', '5', 'digit', '', '', '', '', 300),
(@iCategoryId, 'sys_bg_jobs_workers_limit', '_adm_stg_cpt_option_sys_bg_jobs_workers_limit', '3', 'digit', '', '', '', '', 304),
(@iCategoryId, 'sys_bg_jobs_cleanup_timeout', '_adm_stg_cpt_option_sys_bg_jobs_cleanup_timeout', '30', 'digit', '', '', '', '', 306),

(@iCategoryId, 'sys_alerts_stats', '_adm_stg_cpt_option_sys_alerts_stats', '', 'checkbox', '', '', '', '', 312),

(@iCategoryId, 'sys_sitemap_limit_module', '_adm_stg_cpt_option_sys_sitemap_limit_module', '1000', 'digit', '', '', '', '', 320),

(@iCategoryId, 'sys_maintenance_mode', '_adm_stg_cpt_option_sys_maintenance_mode', '', 'checkbox', '', '', '', '', 400),
(@iCategoryId, 'sys_maintenance_mode_html', '_adm_stg_cpt_option_sys_maintenance_mode_html', '', 'code', '', '', '', '', 402);

--
-- CATEGORY (HIDDEN): System
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'system', '_adm_stg_cpt_category_system', 1, 1);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'site_email_html_template_header', '_adm_stg_cpt_option_site_email_html_template_header', '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">\r\n<html dir="ltr" lang="en">\r\n<head>\r\n<meta content="text/html; charset=UTF-8" http-equiv="Content-Type" />\r\n<meta name="x-apple-disable-message-reformatting" />\r\n<meta name="viewport" content="width=device-width, initial-scale=1" />\r\n<meta name="color-scheme" content="light dark" />\r\n<meta name="supported-color-schemes" content="light dark" />\r\n<style>\r\n:root { color-scheme: light dark; supported-color-schemes: light dark; }\r\n@media (max-width:600px) {\r\n    .m-mt-0 { margin-top:0 !important; }\r\n    .m-px-2 { padding-right:8px !important; padding-left:8px !important; }\r\n    .m-px-6 { padding-right:24px !important; padding-left:24px !important; }\r\n    .m-py-12 { padding-top:48px !important; padding-bottom:48px !important; }\r\n}\r\n.bx-email-muted a { color:#7b7d81; text-decoration:none; }\r\n.bx-email-panel p { margin:0 0 16px 0; font:400 16px/1.5 -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; letter-spacing:-0.048px; color:#43454b; }\r\n.bx-email-panel a { color:#14171e; }\r\n@media (prefers-color-scheme: dark) {\r\n    .bx-email-muted a { color:#a1a1aa !important; }\r\n    .bx-email-bg { background-color:#18181b !important; }\r\n    .bx-email-card { background-color:#18181b !important; }\r\n    .bx-email-panel { background-color:#27272a !important; }\r\n    .bx-email-title { color:#f4f4f5 !important; }\r\n    .bx-email-text, .bx-email-panel p { color:#d4d4d8 !important; }\r\n    .bx-email-panel a { color:#f4f4f5 !important; }\r\n    .bx-email-muted { color:#a1a1aa !important; }\r\n    .bx-email-btn { background-color:#f4f4f5 !important; color:#18181b !important; }\r\n    .bx-email-panel a.bx-email-btn { color:#18181b !important; }\r\n    .bx-email-logo-light { display:none !important; }\r\n    .bx-email-logo-dark { display:block !important; max-height:none !important; overflow:visible !important; }\r\n}\r\n</style>\r\n</head>\r\n<body dir="ltr" lang="en" class="bx-email-bg" bgcolor="#f3f4f6" style="background-color:#f3f4f6; margin:0; padding:0;">\r\n<table border="0" width="100%" cellpadding="0" cellspacing="0" role="presentation" align="center">\r\n<tbody><tr>\r\n<td class="bx-email-bg" bgcolor="#f3f4f6" style="background-color:#f3f4f6; margin:0; text-align:center; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">\r\n  <!--[if mso]><table role="presentation" width="640" align="center" border="0" cellpadding="0" cellspacing="0"><tr><td><![endif]-->\r\n  <table align="center" width="100%" class="m-mt-0" border="0" cellpadding="0" cellspacing="0" role="presentation" style="max-width:640px; margin:32px auto 0 auto; width:100%;">\r\n  <tbody><tr><td>\r\n    <table align="center" width="100%" class="bx-email-card" border="0" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#ffffff;">\r\n    <tbody><tr>\r\n    <td class="m-px-2" style="padding:16px 24px;">\r\n\r\n      <table align="center" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:12px;">\r\n      <tbody><tr>\r\n        <td class="bx-email-title" style="padding:7px 24px 7px 24px; vertical-align:middle; text-align:left; font:600 18px/1.5 -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#14171e;">{site_logo}</td>\r\n        <td align="right" class="bx-email-muted" style="padding:7px 24px 7px 0; vertical-align:middle; font:13px/1.5 -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#7b7d81; text-align:right;">{site_logo_caption}</td>\r\n      </tr></tbody>\r\n      </table>\r\n\r\n      <table align="center" width="100%" class="bx-email-panel" border="0" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#f3f4f6; border-radius:8px; text-align:center;">\r\n      <tbody><tr>\r\n      <td class="m-px-6 m-py-12" style="padding:64px 40px; text-align:center; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">\r\n', 'text', '', '', '', 1),
(@iCategoryId, 'site_email_html_template_footer', '_adm_stg_cpt_option_site_email_html_template_footer', '      </td>\r\n      </tr></tbody>\r\n      </table>\r\n\r\n      <table align="center" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">\r\n      <tbody><tr>\r\n      <td class="bx-email-muted" style="padding:40px 24px; text-align:center; font:11px/1.5 -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#7b7d81;">\r\n        {about_us}&nbsp;&nbsp;&nbsp;{unsubscribe}\r\n      </td>\r\n      </tr></tbody>\r\n      </table>\r\n\r\n    </td></tr></tbody>\r\n    </table>\r\n  </td></tr></tbody>\r\n  </table>\r\n  <!--[if mso]></td></tr></table><![endif]-->\r\n</td>\r\n</tr></tbody>\r\n</table>\r\n</body>\r\n</html>', 'text', '', '', '', 2),

(@iCategoryId, 'sys_site_icon', '', '0', 'digit', '', '', '', 15),
(@iCategoryId, 'sys_site_icon_svg', '', '0', 'digit', '', '', '', 16),
(@iCategoryId, 'sys_site_icon_dark', '', '0', 'digit', '', '', '', 16),
(@iCategoryId, 'sys_site_icon_apple', '', '0', 'digit', '', '', '', 17),
(@iCategoryId, 'sys_site_icon_android', '', '0', 'digit', '', '', '', 18),
(@iCategoryId, 'sys_site_icon_android_splash', '', '0', 'digit', '', '', '', 19),

(@iCategoryId, 'sys_site_logo', '', '0', 'digit', '', '', '', 20),
(@iCategoryId, 'sys_site_logo_alt', '_adm_dsg_txt_alt_text', '', 'text', '', '', '', 21),
(@iCategoryId, 'sys_site_logo_aspect_ratio', '_adm_stg_cpt_option_sys_site_logo_aspect_ratio', '', 'digit', '', '', '', 22),
(@iCategoryId, 'sys_site_logo_dark', '', '0', 'digit', '', '', '', 23),
(@iCategoryId, 'sys_site_logo_inline', '', '', 'text', '', '', '', 23),
(@iCategoryId, 'sys_site_mark', '', '0', 'digit', '', '', '', 24),
(@iCategoryId, 'sys_site_mark_dark', '', '0', 'digit', '', '', '', 24),
(@iCategoryId, 'sys_site_mark_inline', '', '', 'text', '', '', '', 24),
(@iCategoryId, 'sys_site_logo_email', '', '0', 'digit', '', '', '', 25),
(@iCategoryId, 'sys_site_logo_email_dark', '', '0', 'digit', '', '', '', 25),
-- (@iCategoryId, 'sys_site_logo_width', '_adm_stg_cpt_option_sys_site_logo_width', '240', 'digit', '', '', '', 23),
-- (@iCategoryId, 'sys_site_logo_height', '_adm_stg_cpt_option_sys_site_logo_height', '48', 'digit', '', '', '', 24),

(@iCategoryId, 'sys_site_splash_code', '', '<style>\r\n    /* Guest splash, laid out like the built-in splash of the apps. The colours follow the light and dark scheme.\r\n       The site and the apps show it between their own header and footer (the web app in .neo-splash), so it has\r\n       none of its own. The apps leave out what has data-site-only. */\r\n    .bx-landing {\r\n        --bx-landing-muted: #e4e4e7;\r\n        --bx-landing-accent: #dbeafe;\r\n        --bx-landing-accent-fg: #1d4ed8;\r\n        --bx-landing-primary: #2563eb;\r\n        --bx-landing-title: #0a0a0c;\r\n        --bx-landing-text: #52525b;\r\n        --bx-landing-border: #e4e4e7;\r\n        display: flex;\r\n        flex-direction: column;\r\n        min-height: calc(100vh - 4rem); /* the first screen, under the site header */\r\n        min-height: calc(100dvh - 4rem);\r\n    }\r\n    .dark .bx-landing,\r\n    [data-theme="dark"] .bx-landing {\r\n        --bx-landing-muted: #3f3f46;\r\n        --bx-landing-accent: #1e3a8a;\r\n        --bx-landing-accent-fg: #93c5fd;\r\n        --bx-landing-title: #fafafc;\r\n        --bx-landing-text: #a1a1aa;\r\n        --bx-landing-border: #3f3f46;\r\n    }\r\n    @media (prefers-color-scheme: dark) {\r\n        :root:not([data-theme="light"]) .neo-splash .bx-landing {\r\n            --bx-landing-muted: #3f3f46;\r\n            --bx-landing-accent: #1e3a8a;\r\n            --bx-landing-accent-fg: #93c5fd;\r\n            --bx-landing-title: #fafafc;\r\n            --bx-landing-text: #a1a1aa;\r\n            --bx-landing-border: #3f3f46;\r\n        }\r\n    }\r\n    .neo-splash .bx-landing {\r\n        flex: 1 1 auto;\r\n        min-height: 0;\r\n    }\r\n    .bx-landing-main {\r\n        display: flex;\r\n        flex: 1 1 auto;\r\n        flex-direction: column;\r\n        align-items: center;\r\n        justify-content: center;\r\n        gap: 1.5rem;\r\n        box-sizing: border-box;\r\n        width: 100%;\r\n        max-width: 88rem;\r\n        margin: 0 auto;\r\n        padding: 1rem 0;\r\n    }\r\n    .bx-landing-intro {\r\n        display: flex;\r\n        flex: 1 1 auto;\r\n        flex-direction: column;\r\n        align-items: center;\r\n        gap: 1.5rem;\r\n        width: 100%;\r\n        text-align: center;\r\n    }\r\n    /* Increase contrast (the Accessibility setting, else the system setting) moves the text a step, as on the rest\r\n       of the site and in the apps. */\r\n    [data-contrast="more"] .bx-landing {\r\n        --bx-landing-text: #27272a;\r\n        --bx-landing-accent-fg: #1e40af;\r\n    }\r\n    [data-contrast="more"]:is(.dark, [data-theme="dark"]) .bx-landing {\r\n        --bx-landing-title: #ffffff;\r\n        --bx-landing-text: #e4e4e7;\r\n        --bx-landing-accent-fg: #bfdbfe;\r\n    }\r\n    @media (prefers-contrast: more) {\r\n        :root:not([data-contrast="less"]) .bx-landing {\r\n            --bx-landing-text: #27272a;\r\n            --bx-landing-accent-fg: #1e40af;\r\n        }\r\n        :root:not([data-contrast="less"]):is(.dark, [data-theme="dark"]) .bx-landing {\r\n            --bx-landing-title: #ffffff;\r\n            --bx-landing-text: #e4e4e7;\r\n            --bx-landing-accent-fg: #bfdbfe;\r\n        }\r\n    }\r\n    .bx-landing-art {\r\n        display: block;\r\n        width: 12rem;\r\n        max-width: 100%; height: auto;\r\n    }\r\n    .bx-landing-title {\r\n        margin: 0;\r\n        color: var(--bx-landing-title);\r\n        font-size: 2.25rem;\r\n        font-weight: 700;\r\n        line-height: 1.25;\r\n        letter-spacing: -0.025em;\r\n        text-wrap: balance;\r\n    }\r\n    .bx-landing-text {\r\n        max-width: 36rem;\r\n        margin: 0;\r\n        color: var(--bx-landing-text);\r\n        font-size: 1rem;\r\n        line-height: 1.5;\r\n        text-wrap: pretty;\r\n    }\r\n    .bx-landing-auth {\r\n        flex: none;\r\n        width: 100%;\r\n        max-width: 28rem;\r\n    }\r\n    @media (min-width: 640px) {\r\n        .bx-landing-main { padding: 1.5rem 0.5rem; }\r\n        .bx-landing-text { font-size: 1.125rem; line-height: 1.5556; }\r\n    }\r\n    @media (min-width: 1024px) {\r\n        .bx-landing-main {\r\n            flex-direction: row;\r\n            gap: 3rem;\r\n            padding: 3rem 2rem;\r\n        }\r\n        .bx-landing-intro {\r\n            align-items: flex-start;\r\n            text-align: start;\r\n        }\r\n    }\r\n    @media (min-width: 1280px) {\r\n        .bx-landing-title { font-size: 3rem; }\r\n    }\r\n</style>\r\n<div class="bx-landing bx-def-color-bg-page">\r\n    <div class="bx-landing-main">\r\n        <div class="bx-landing-intro text-center">\r\n            __illustration__\r\n            <h1 class="bx-landing-title"><bx_text:_sys_txt_splash_title /></h1>\r\n            <p class="bx-landing-text">{site_description}</p>\r\n        </div>\r\n        <div class="bx-landing-auth">__login_form_in_box__</div>\r\n    </div>\r\n</div>', 'text', '', '', '', 25),
(@iCategoryId, 'sys_site_splash_enabled', '', 'on', 'checkbox', '', '', '', 26),
-- The apps' splash switches: 'on', 'off', or '' (never saved) to follow sys_api_root_page_guest. Empty code uses sys_site_splash_code.
(@iCategoryId, 'sys_site_splash_web_enabled', '', '', 'checkbox', '', '', '', 26),
(@iCategoryId, 'sys_site_splash_ios_enabled', '', '', 'checkbox', '', '', '', 26),
(@iCategoryId, 'sys_site_splash_android_enabled', '', '', 'checkbox', '', '', '', 26),
(@iCategoryId, 'sys_site_splash_code_web', '', '', 'text', '', '', '', 26),
(@iCategoryId, 'sys_site_splash_code_ios', '', '', 'text', '', '', '', 26),
(@iCategoryId, 'sys_site_splash_code_android', '', '', 'text', '', '', '', 26),
-- Text blocks (language keys) with the default text UNA ships, until the operator saves them in Studio (BxDolPage::isLangBlockToReview).
(@iCategoryId, 'sys_page_lang_blocks_review', '', '_sys_page_lang_block_terms,_sys_page_lang_block_privacy', 'text', '', '', '', 27),

(@iCategoryId, 'sys_site_cover_common', '', '0', 'digit', '', '', '', 27),
(@iCategoryId, 'sys_unit_cover_profile', '', '0', 'digit', '', '', '', 28),
(@iCategoryId, 'sys_site_cover_disabled', '', '', 'checkbox', '', '', '', 29);


--
-- CATEGORY (HIDDEN): Languages
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'languages', '_adm_stg_cpt_category_languages', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'lang_default', '_adm_stg_cpt_option_lang_default', '', 'select', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:13:"get_languages";s:6:"params";a:2:{i:0;b:0;i:1;b:1;}s:5:"class";s:22:"TemplLanguagesServices";}', '', '', 1),
(@iCategoryId, 'lang_subst_from_en', '_adm_stg_cpt_option_lang_subst_from_en', 'on', 'checkbox', '', '', '', 2),

(@iCategoryId, 'sys_format_date', '_adm_stg_cpt_option_sys_format_date', 'll', 'digit', '', '', '', 3),
(@iCategoryId, 'sys_format_time', '_adm_stg_cpt_option_sys_format_time', 'LT', 'digit', '', '', '', 4),
(@iCategoryId, 'sys_format_datetime', '_adm_stg_cpt_option_sys_format_datetime', 'lll', 'digit', '', '', '', 5),
(@iCategoryId, 'sys_format_timeago', '_adm_stg_cpt_option_sys_format_timeago', 432000, 'digit', '', '', '', 6),
(@iCategoryId, 'sys_format_input_24h', '_adm_stg_cpt_option_sys_format_input_24h', 'on', 'checkbox', '', '', '', 24);


--
-- CATEGORY (HIDDEN): Templates
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'templates', '_adm_stg_cpt_category_templates', 1, 3);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'template', '_adm_stg_cpt_option_template', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:13:"get_templates";s:5:"class";s:21:"TemplTemplateServices";}', 'Template', '_adm_stg_err_option_template', 1),

(@iCategoryId, 'sys_pt_default_visitor', '_adm_stg_cpt_option_sys_pt_default_visitor', '3', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:14:"get_page_types";s:5:"class";s:21:"TemplTemplateServices";}', '', '', 10),
(@iCategoryId, 'sys_pt_default_member', '_adm_stg_cpt_option_sys_pt_default_member', '3', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:14:"get_page_types";s:5:"class";s:21:"TemplTemplateServices";}', '', '', 11),

(@iCategoryId, 'sys_header_width_standard_visitor', '_adm_stg_cpt_option_sys_header_width_standard_visitor', 'page', 'select', 'page,full', '', '', 12),
(@iCategoryId, 'sys_header_align_standard_visitor', '_adm_stg_cpt_option_sys_header_align_standard_visitor', 'start', 'select', 'start,center,end', '', '', 13),
(@iCategoryId, 'sys_header_width_standard_member', '_adm_stg_cpt_option_sys_header_width_standard_member', 'page', 'select', 'page,full', '', '', 14),
(@iCategoryId, 'sys_header_align_standard_member', '_adm_stg_cpt_option_sys_header_align_standard_member', 'center', 'select', 'start,center,end', '', '', 15),
(@iCategoryId, 'sys_header_width_application_visitor', '_adm_stg_cpt_option_sys_header_width_application_visitor', 'full', 'select', 'page,full', '', '', 16),
(@iCategoryId, 'sys_header_align_application_visitor', '_adm_stg_cpt_option_sys_header_align_application_visitor', 'start', 'select', 'start,center,end', '', '', 17),
(@iCategoryId, 'sys_header_width_application_member', '_adm_stg_cpt_option_sys_header_width_application_member', 'full', 'select', 'page,full', '', '', 18),
(@iCategoryId, 'sys_header_align_application_member', '_adm_stg_cpt_option_sys_header_align_application_member', 'start', 'select', 'start,center,end', '', '', 19),
(@iCategoryId, 'sys_header_menu_standard_visitor', '_adm_stg_cpt_option_sys_header_menu_standard_visitor', 'site', 'select', 'main,site,none', '', '', 19),
(@iCategoryId, 'sys_header_menu_standard_member', '_adm_stg_cpt_option_sys_header_menu_standard_member', 'main', 'select', 'main,site,none', '', '', 19),
-- The header's toolbar for visitors (Designer): the members' Toolbar (sys_toolbar_member) or Visitor toolbar (sys_toolbar_visitor). Members keep theirs.
(@iCategoryId, 'sys_header_toolbar_standard_visitor', '_adm_stg_cpt_option_sys_header_toolbar_standard_visitor', 'visitor', 'select', 'member,visitor', '', '', 19),
(@iCategoryId, 'sys_header_toolbar_application_visitor', '_adm_stg_cpt_option_sys_header_toolbar_application_visitor', 'visitor', 'select', 'member,visitor', '', '', 19),

(@iCategoryId, 'sys_form_label_style', '_adm_stg_cpt_option_sys_form_label_style', 'regular', 'select', 'regular,adaptive', '', '', 20),
-- Corners (Studio > Designer > Settings): the size of every regular corner radius of the site and Studio (large is the
-- design's own, small is half of it, none is square), and smooth (superellipse) corners where the browser draws
-- them, with the multiplier that makes them look the size of the round ones. See template/css/tailwind.css.
(@iCategoryId, 'sys_design_radius', '_adm_stg_cpt_option_sys_design_radius', 'large', 'select', 'none,small,large', '', '', 21),
(@iCategoryId, 'sys_design_radius_smooth', '_adm_stg_cpt_option_sys_design_radius_smooth', '', 'checkbox', '', '', '', 22),
(@iCategoryId, 'sys_design_radius_smooth_factor', '_adm_stg_cpt_option_sys_design_radius_smooth_factor', '1.75', 'digit', '', '', '', 23),

(@iCategoryId, 'sys_page_width_standard_visitor', '_adm_stg_cpt_option_sys_page_width_standard_visitor', '1280', 'text', '', '', '', 24),
(@iCategoryId, 'sys_page_width_standard_member', '_adm_stg_cpt_option_sys_page_width_standard_member', '1280', 'text', '', '', '', 25),
(@iCategoryId, 'sys_page_width_application_visitor', '_adm_stg_cpt_option_sys_page_width_application_visitor', '1280', 'text', '', '', '', 26),
(@iCategoryId, 'sys_page_width_application_member', '_adm_stg_cpt_option_sys_page_width_application_member', '1280', 'text', '', '', '', 27),
-- Accent color (Studio > Designer > Settings): a preset of BxDolDesigns::getAccentPresets for the site, Studio and NEO.
(@iCategoryId, 'sys_design_accent', '_adm_stg_cpt_option_sys_design_accent', 'blue', 'select', 'blue,indigo,violet,rose,orange,green,teal,graphite', '', '', 28),
-- Footer width (Studio > Designer > Settings), per page layout and audience as the header's: as wide as the page's
-- content, its separator included, or as the window. BxDolTemplate::getFooterLayout; the apps get it with each page.
(@iCategoryId, 'sys_footer_width_standard_visitor', '_adm_stg_cpt_option_sys_footer_width_standard_visitor', 'page', 'select', 'page,full', '', '', 29),
(@iCategoryId, 'sys_footer_width_standard_member', '_adm_stg_cpt_option_sys_footer_width_standard_member', 'page', 'select', 'page,full', '', '', 30),
(@iCategoryId, 'sys_footer_width_application_visitor', '_adm_stg_cpt_option_sys_footer_width_application_visitor', 'full', 'select', 'page,full', '', '', 31),
(@iCategoryId, 'sys_footer_width_application_member', '_adm_stg_cpt_option_sys_footer_width_application_member', 'full', 'select', 'page,full', '', '', 32),
-- Glass buttons (web) optics (Studio > Designer > Settings): JSON settings of BxDolDesigns::getWebGlassSettings for NEO web.
(@iCategoryId, 'sys_design_glass_web', '_adm_stg_cpt_option_sys_design_glass_web', '', 'text', '', '', '', 33);

--
-- CATEGORY: General (Site Settings)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'site_settings','_adm_stg_cpt_category_site_settings', 0, 4);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'site_title', '_adm_stg_cpt_option_site_title', '_adm_stg_inf_option_site_title', 'Community', 'digit', '', '', '', 1),
(@iCategoryId, 'site_email', '_adm_stg_cpt_option_site_email', '_adm_stg_inf_option_site_email', 'admin@example.com', 'digit', '', '', '', 3),
(@iCategoryId, 'site_email_notify', '_adm_stg_cpt_option_site_email_notify', '_adm_stg_inf_option_site_email_notify', 'admin@example.com', 'digit', '', '', '', 4),
(@iCategoryId, 'site_tour_home', '_adm_stg_cpt_option_site_tour_home', '_adm_stg_inf_option_site_tour_home', 'on', 'checkbox', '', '', '', 6),
(@iCategoryId, 'site_tour_studio', '_adm_stg_cpt_option_site_tour_studio', '_adm_stg_inf_option_site_tour_studio', 'on', 'checkbox', '', '', '', 7),
(@iCategoryId, 'sys_page_inplace_edit', '_adm_stg_cpt_option_sys_page_inplace_edit', '_adm_stg_inf_option_sys_page_inplace_edit', '', 'checkbox', '', '', '', 8),

(@iCategoryId, 'sys_autoupdate', '_adm_stg_cpt_option_sys_autoupdate', '_adm_stg_inf_option_sys_autoupdate', 'on', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_autoupdate_force_modified_files', '_adm_stg_cpt_option_sys_autoupdate_force_modified_files', '_adm_stg_inf_option_sys_autoupdate_force_modified_files', '', 'checkbox', '', '', '', 12),

(@iCategoryId, 'smart_app_banner', '_adm_stg_cpt_option_smart_app_banner', '_adm_stg_inf_option_smart_app_banner', '', 'checkbox', '', '', '', 14),
(@iCategoryId, 'smart_app_banner_ios_app_id', '_adm_stg_cpt_option_smart_app_banner_ios_app_id', '_adm_stg_inf_option_smart_app_banner_ios_app_id', '', 'digit', '', '', '', 15),

(@iCategoryId, 'sys_per_page_search_keyword_single', '_adm_stg_cpt_option_sys_per_page_search_keyword_single', '_adm_stg_inf_option_sys_per_page_search_keyword_single', '24', 'digit', '', '', '', 20),
(@iCategoryId, 'sys_per_page_search_keyword_plural', '_adm_stg_cpt_option_sys_per_page_search_keyword_plural', '_adm_stg_inf_option_sys_per_page_search_keyword_plural', '3', 'digit', '', '', '', 21),
(@iCategoryId, 'sys_live_search_limit', '_adm_stg_cpt_option_sys_live_search_limit', '_adm_stg_inf_option_sys_live_search_limit', '5', 'digit', '', '', '', 22),
(@iCategoryId, 'sys_profiles_search_limit', '_adm_stg_cpt_option_sys_profiles_search_limit', '_adm_stg_inf_option_sys_profiles_search_limit', '20', 'digit', '', '', '', 23),
(@iCategoryId, 'sys_per_page_browse_showcase', '_adm_stg_cpt_option_sys_per_page_browse_showcase', '_adm_stg_inf_option_sys_per_page_browse_showcase', '32', 'digit', '', '', '', 24),
(@iCategoryId, 'sys_per_page_search_extended', '_adm_stg_cpt_option_sys_per_page_search_extended', '_adm_stg_inf_option_sys_per_page_search_extended', '12', 'digit', '', '', '', 25),
(@iCategoryId, 'sys_per_page_recommendations', '_adm_stg_cpt_option_sys_per_page_recommendations', '_adm_stg_inf_option_sys_per_page_recommendations', '12', 'digit', '', '', '', 26),
(@iCategoryId, 'sys_per_page_recommendations_showcase', '_adm_stg_cpt_option_sys_per_page_recommendations_showcase', '_adm_stg_inf_option_sys_per_page_recommendations_showcase', '8', 'digit', '', '', '', 27),

(@iCategoryId, 'sys_metatags_hashtags_only', '_adm_stg_cpt_option_sys_metatags_hashtags_only', '', '', 'checkbox', '', '', '', 30),
(@iCategoryId, 'sys_metatags_hashtags_max', '_adm_stg_cpt_option_sys_metatags_hashtags_max', '', '9', 'digit', '', '', '', 31),
(@iCategoryId, 'sys_metatags_mentions_max', '_adm_stg_cpt_option_sys_metatags_mentions_max', '', '9', 'digit', '', '', '', 32),
(@iCategoryId, 'sys_attach_links_max', '_adm_stg_cpt_option_sys_attach_links_max', '', '0', 'digit', '', '', '', 35),

(@iCategoryId, 'sys_profile_bot', '_adm_stg_cpt_option_sys_profile_bot', '_adm_stg_inf_option_sys_profile_bot', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:23:"get_options_profile_bot";s:5:"class";s:13:"TemplServices";}', '', '', 40),

(@iCategoryId, 'sys_enable_post_to_context_for_privacy', '_adm_stg_cpt_option_sys_enable_post_to_context_for_privacy', '', '', 'checkbox', '', '', '', 50),
(@iCategoryId, 'sys_hide_post_to_context_for_privacy', '_adm_stg_cpt_option_sys_hide_post_to_context_for_privacy', '', '', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:44:"get_options_module_list_for_privacy_selector";s:5:"class";s:13:"TemplServices";}', '', '', 51),
(@iCategoryId, 'sys_treat_cxt_in_cxt_as_cnt', '_adm_stg_cpt_option_sys_treat_cxt_in_cxt_as_cnt', '', 'on', 'checkbox', '', '', '', 52),
(@iCategoryId, 'sys_check_fan_in_parent_context', '_adm_stg_cpt_option_sys_check_fan_in_parent_context', '', 'on', 'checkbox', '', '', '', 55),

(@iCategoryId, 'sys_cmts_enable_auto_approve', '_adm_stg_cpt_option_sys_cmts_enable_auto_approve', '', 'on', 'checkbox', '', '', '', 70),

(@iCategoryId, 'sys_create_post_form_preloading_list', '_adm_stg_cpt_option_sys_create_post_form_preloading_list', '_adm_stg_inf_option_sys_create_post_form_preloading_list', '', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:44:"get_options_create_post_form_preloading_list";s:5:"class";s:13:"TemplServices";}', '', '', 80);


--
-- CATEGORY: System (General)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'general', '_adm_stg_cpt_category_general', 0, 5);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_oauth_key', '_adm_stg_cpt_option_sys_oauth_key', '', '', 'digit', '', '', '', 20),
(@iCategoryId, 'sys_oauth_secret', '_adm_stg_cpt_option_sys_oauth_secret', '', '', 'secret', '', '', '', 21),

(@iCategoryId, 'currency_code', '_adm_stg_cpt_option_currency_code', '', 'USD', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:33:"get_options_currency_code_default";s:5:"class";s:21:"TemplPaymentsServices";}', 'Avail', '_adm_stg_err_option_currency_code', 30),
(@iCategoryId, 'currency_sign', '_adm_stg_cpt_option_currency_sign', '', '&#36;', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:33:"get_options_currency_sign_default";s:5:"class";s:21:"TemplPaymentsServices";}', 'Avail', '_adm_stg_err_option_currency_sign', 31),
(@iCategoryId, 'sys_default_payment', '_adm_stg_cpt_option_sys_default_payment', '', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:12:"get_payments";s:5:"class";s:21:"TemplPaymentsServices";}', '', '', 35),

(@iCategoryId, 'client_image_resize_width', '_adm_stg_cpt_option_client_image_resize_width', '', '0', 'digit', '', '', '', 42),
(@iCategoryId, 'client_image_resize_height', '_adm_stg_cpt_option_client_image_resize_height', '', '0', 'digit', '', '', '', 43),

(@iCategoryId, 'useLikeOperator', '_adm_stg_cpt_option_use_like_operator', '', 'on', 'checkbox', '', '', '', 45),

(@iCategoryId, 'sys_embed_default', '_adm_stg_cpt_option_sys_embed_default', '', 'sys_system', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:25:"get_options_embed_default";s:5:"class";s:13:"TemplServices";}', '', '', 70),
(@iCategoryId, 'sys_embed_lifetime', '_adm_stg_cpt_option_sys_embed_lifetime', '', '30', 'digit', '', '', '', 73),

(@iCategoryId, 'sys_embedly_api_key', '_adm_stg_cpt_option_sys_embedly_api_key', '', '', 'secret', '', '', '', 80),

(@iCategoryId, 'sys_iframely_api_key', '_adm_stg_cpt_option_sys_iframely_api_key', '', '', 'secret', '', '', '', 90),

(@iCategoryId, 'sys_embed_microlink_key', '_adm_stg_cpt_option_sys_embed_microlink_key', '', '', 'secret', '', '', '', 100),

(@iCategoryId, 'sys_embed_peekalink_api_key', '_adm_stg_cpt_option_sys_embed_peekalink_api_key', '', '', 'secret', '', '', '', 110);


--
-- CATEGORY: Cache
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'cache', '_adm_stg_cpt_category_cache', 0, 6);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_content_cache_enable', '_adm_stg_cpt_option_sys_content_cache_enable', '', 'on', 'checkbox', '', '', '', 5),
(@iCategoryId, 'sys_content_cache_engine', '_adm_stg_cpt_option_sys_content_cache_engine', '', 'File', 'select', 'File,Memcache,Memcached,APC,XCache,Redis', '', '', 6),

(@iCategoryId, 'sys_db_cache_enable', '_adm_stg_cpt_option_sys_db_cache_enable', '', 'on', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_db_cache_engine', '_adm_stg_cpt_option_sys_db_cache_engine', '', 'File', 'select', 'File,Memcache,Memcached,APC,XCache,Redis', '', '', 11),

(@iCategoryId, 'sys_cache_memcache_host', '_adm_stg_cpt_option_sys_cache_memcache_host', '', '', 'digit', '', '', '', 20),
(@iCategoryId, 'sys_cache_memcache_port', '_adm_stg_cpt_option_sys_cache_memcache_port', '', '11211', 'digit', '', '', '', 21),
(@iCategoryId, 'sys_cache_redis_connection_string', '_adm_stg_cpt_option_sys_cache_redis_connection_string', '_adm_stg_cpt_option_sys_cache_redis_connection_string_info', '', 'digit', '', '', '', 25),

(@iCategoryId, 'sys_page_cache_enable', '_adm_stg_cpt_option_sys_page_cache_enable', '', 'on', 'checkbox', '', '', '', 30),
(@iCategoryId, 'sys_page_cache_engine', '_adm_stg_cpt_option_sys_page_cache_engine', '', 'File', 'select', 'File,Memcache,Memcached,APC,XCache,Redis', '', '', 31),

(@iCategoryId, 'sys_pb_cache_enable', '_adm_stg_cpt_option_sys_pb_cache_enable', '', 'on', 'checkbox', '', '', '', 40),
(@iCategoryId, 'sys_pb_cache_engine', '_adm_stg_cpt_option_sys_pb_cache_engine', '', 'File', 'select', 'File,Memcache,Memcached,APC,XCache,Redis', '', '', 41),

(@iCategoryId, 'sys_template_cache_enable', '_adm_stg_cpt_option_sys_template_cache_enable', '', 'on', 'checkbox', '', '', '', 50),
(@iCategoryId, 'sys_template_cache_engine', '_adm_stg_cpt_option_sys_template_cache_engine', '', 'FileHtml', 'select', 'FileHtml,Memcache,Memcached,APC,XCache,Redis', '', '', 51),
(@iCategoryId, 'sys_template_cache_css_enable', '_adm_stg_cpt_option_sys_template_cache_css_enable', '', 'on', 'checkbox', '', '', '', 55),
(@iCategoryId, 'sys_template_cache_js_enable', '_adm_stg_cpt_option_sys_template_cache_js_enable', '', 'on', 'checkbox', '', '', '', 56),
(@iCategoryId, 'sys_template_cache_minify_css_enable', '_adm_stg_cpt_option_sys_template_cache_minify_css_enable', '', 'on', 'checkbox', '', '', '', 57),
(@iCategoryId, 'sys_template_cache_minify_js_enable', '_adm_stg_cpt_option_sys_template_cache_minify_js_enable', '', 'on', 'checkbox', '', '', '', 58),
(@iCategoryId, 'sys_template_cache_compress_enable', '_adm_stg_cpt_option_sys_template_cache_compress_enable', '', 'on', 'checkbox', '', '', '', 59);


--
-- CATEGORY: Permalinks
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'permalinks', '_adm_stg_cpt_category_permalinks', 0, 9);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'permalinks_pages', '_adm_stg_cpt_option_permalinks_pages', 'on', 'checkbox', '', '', '', 1),
(@iCategoryId, 'permalinks_modules', '_adm_stg_cpt_option_permalinks_modules', 'on', 'checkbox', '', '', '', 2),
(@iCategoryId, 'permalinks_storage', '_adm_stg_cpt_option_permalinks_storage', 'on', 'checkbox', '', '', '', 3),
(@iCategoryId, 'permalinks_seo_links', '_adm_stg_cpt_option_permalinks_seo_links', 'on', 'checkbox', '', '', '', 10),
(@iCategoryId, 'permalinks_seo_links_redirects', '_adm_stg_cpt_option_permalinks_seo_links_redirects', 'on', 'checkbox', '', '', '', 12);


--
-- CATEGORY: Security
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'security', '_adm_stg_cpt_category_security', 0, 19);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_security_form_token_enable', '_adm_stg_cpt_option_sys_security_form_token_enable', 'on', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_security_form_token_lifetime', '_adm_stg_cpt_option_sys_security_form_token_lifetime', '86400', 'digit', '', '', '', 11),
(@iCategoryId, 'sys_security_upload_token_enable', '_adm_stg_cpt_option_sys_security_upload_token_enable', 'on', 'checkbox', '', '', '', 12),
(@iCategoryId, 'sys_security_upload_token_lifetime', '_adm_stg_cpt_option_sys_security_upload_token_lifetime', '21600', 'digit', '', '', '', 13),
(@iCategoryId, 'sys_captcha_default', '_adm_stg_cpt_option_sys_captcha_default', 'sys_recaptcha_new', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:27:"get_options_captcha_default";s:5:"class";s:13:"TemplServices";}', '', '', 19),
(@iCategoryId, 'sys_recaptcha_key_public', '_adm_stg_cpt_option_sys_recaptcha_key_public', '', 'digit', '', '', '', 20),
(@iCategoryId, 'sys_recaptcha_key_private', '_adm_stg_cpt_option_sys_recaptcha_key_private', '', 'secret', '', '', '', 21),
(@iCategoryId, 'sys_add_nofollow', '_adm_stg_cpt_option_sys_add_nofollow', 'on', 'checkbox', '', '', '', 30),
(@iCategoryId, 'sys_confirmation_before_redirect', '_adm_stg_cpt_option_sys_confirmation_before_redirect', 'on', 'checkbox', '', '', '', 31),
(@iCategoryId, 'sys_security_block_content_after_n_reports', '_adm_stg_cpt_option_sys_security_block_content_after_n_reports', '0', 'digit', '', '', '', 35),

(@iCategoryId, 'sys_cf_enable', '_adm_stg_cpt_option_sys_cf_enable', '', 'checkbox', '', '', '', 40),
(@iCategoryId, 'sys_cf_enable_comments', '_adm_stg_cpt_option_sys_cf_enable_comments', '', 'checkbox', '', '', '', 41),
(@iCategoryId, 'sys_cf_prohibited', '_adm_stg_cpt_option_sys_cf_prohibited', '', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:25:"get_options_cf_prohibited";s:6:"params";a:0:{}s:5:"class";s:13:"TemplServices";}', '', '', 42),
(@iCategoryId, 'sys_cf_unauthenticated', '_adm_stg_cpt_option_sys_cf_unauthenticated', '1', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:30:"get_options_cf_unauthenticated";s:6:"params";a:0:{}s:5:"class";s:13:"TemplServices";}', '', '', 43),

(@iCategoryId, 'sys_lock_from_unauthenticated', '_adm_stg_cpt_option_sys_lock_from_unauthenticated', '', 'checkbox', '', '', '', 50),
(@iCategoryId, 'sys_lock_from_unauthenticated_exceptions', '_adm_stg_cpt_option_sys_lock_from_unauthenticated_exceptions', 'login,forgot-password,create-account,confirm-email,terms,privacy,contact,about,home', 'text', '', '', '', 52);

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_trusted_proxies', '_adm_stg_cpt_option_sys_trusted_proxies', '_adm_stg_inf_option_sys_trusted_proxies', '', 'text', '', '', '', 60);

--
-- CATEGORY: Storage
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'storage', '_adm_stg_cpt_category_storage', 0, 13);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_storage_default', '_adm_stg_cpt_option_sys_storage_default', 'Local', 'select', 'Local,S3,S3v4,S3v4alt', '', '', 1),
(@iCategoryId, 'sys_storage_s3_access_key', '_adm_stg_cpt_option_sys_storage_s3_access_key', '', 'digit', '', '', '', 2),
(@iCategoryId, 'sys_storage_s3_secret_key', '_adm_stg_cpt_option_sys_storage_s3_secret_key', '', 'secret', '', '', '', 3),
(@iCategoryId, 'sys_storage_s3_bucket', '_adm_stg_cpt_option_sys_storage_s3_bucket', '', 'digit', '', '', '', 4),
(@iCategoryId, 'sys_storage_s3_domain', '_adm_stg_cpt_option_sys_storage_s3_domain', '', 'digit', '', '', '', 5),
(@iCategoryId, 'sys_storage_s3_endpoint', '_adm_stg_cpt_option_sys_storage_s3_endpoint', '', 'digit', '', '', '', 6),
(@iCategoryId, 'sys_storage_s3_sig_ver', '_adm_stg_cpt_option_sys_storage_s3_sig_ver', 'v4', 'select', 'v2,v4', '', '', 7),
(@iCategoryId, 'sys_storage_s3_region', '_adm_stg_cpt_option_sys_storage_s3_region', '', 'digit', '', '', '', 8),
(@iCategoryId, 'sys_storage_s3_amz_iam_role', '_adm_stg_cpt_option_sys_storage_s3_amz_iam_role', '', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_storage_s3_acl_enable', '_adm_stg_cpt_option_sys_storage_s3_acl_enable', '', 'checkbox', '', '', '', 12),
(@iCategoryId, 'sys_storage_s3_force_auth_urls', '_adm_stg_cpt_option_sys_storage_s3_force_auth_urls', '', 'digit', '', '', '', 14), 
(@iCategoryId, 'sys_storage_ghost_lifetime', '_adm_stg_cpt_option_sys_storage_ghost_lifetime', '60', 'digit', '', '', '', 20);

--
-- CATEGORY: Account
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'account', '_adm_stg_cpt_category_account', 0, 14);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_account_join', '_adm_stg_cpt_option_sys_account_join', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:14:"get_join_modes";s:5:"class";s:18:"BaseServiceAccount";}', 'JoinMode', '_adm_stg_err_option_sys_account_join', 0),
(@iCategoryId, 'sys_account_online_time', '_adm_stg_cpt_option_sys_account_online_time', '5', 'digit', '', 'Avail', '_adm_stg_err_option_sys_account_online_time', 1),
(@iCategoryId, 'sys_account_autoapproval', '_adm_stg_cpt_option_sys_account_autoapproval', 'on', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_account_confirmation_type', '_adm_stg_cpt_option_sys_account_confirmation_type', 'email', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:22:"get_confirmation_types";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 11),
(@iCategoryId, 'sys_account_welcome_letter', '_adm_stg_cpt_option_sys_account_welcome_letter', '', 'checkbox', '', '', '', 12),
(@iCategoryId, 'sys_account_activation_2fa_enable', '_adm_stg_cpt_option_sys_account_2fa_enable', '', 'checkbox', '', '', '', 13),
(@iCategoryId, 'sys_account_activation_2fa_lifetime', '_adm_stg_cpt_option_sys_account_2fa_lifetime', '0', 'digit', '', '', '', 14),
(@iCategoryId, 'sys_account_auto_profile_creation', '_adm_stg_cpt_option_sys_account_auto_profile_creation', 'on', 'checkbox', '', '', '', 15),
(@iCategoryId, 'sys_account_require_profile', '_adm_stg_cpt_option_sys_account_require_profile', 'prompt', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:29:"get_profile_requirement_modes";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 16),
(@iCategoryId, 'sys_account_hide_unconfirmed_accounts', '_adm_stg_cpt_option_sys_account_hide_unconfirmed_accounts', 'on', 'checkbox', '', '', '', 17),
(@iCategoryId, 'sys_account_default_profile_type', '_adm_stg_cpt_option_sys_account_default_profile_type', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:17:"get_profile_types";s:5:"class";s:20:"TemplServiceProfiles";}', '', '', 20),
(@iCategoryId, 'sys_account_limit_profiles_number', '_adm_stg_cpt_option_sys_account_limit_profiles_number', '0', 'digit', '', '', '', 21),
(@iCategoryId, 'sys_account_limit_incorrect_login_attempts', '_adm_stg_cpt_option_sys_account_limit_incorrect_login_attempts', '6', 'digit', '', '', '', 22),

(@iCategoryId, 'sys_account_reset_password_key_lifetime', '_adm_stg_cpt_option_sys_account_reset_password_key_lifetime', '259200', 'digit', '', '', '', 30),
(@iCategoryId, 'sys_account_reset_password_redirect', '_adm_stg_cpt_option_sys_account_reset_password_redirect', 'home', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:35:"get_options_reset_password_redirect";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 31),
(@iCategoryId, 'sys_account_reset_password_redirect_custom', '_adm_stg_cpt_option_sys_account_reset_password_redirect_custom', '', 'digit', '', '', '', 32),

(@iCategoryId, 'sys_account_disable_login_form', '_adm_stg_cpt_option_sys_account_disable_login_form', '', 'checkbox', '', '', '', 40),

(@iCategoryId, 'sys_account_allow_plus_in_email', '_adm_stg_cpt_option_sys_allow_plus_in_email', 'on', 'checkbox', '', '', '', 50),

(@iCategoryId, 'sys_account_accounts_pruning', '_adm_stg_cpt_option_sys_accounts_pruning', '', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:28:"get_options_pruning_interval";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 55),
(@iCategoryId, 'sys_account_accounts_pruning_interval', '_adm_stg_cpt_option_sys_accounts_pruning_interval', '365', 'digit', '', '', '', 56),
(@iCategoryId, 'sys_account_accounts_password_log_count', '_adm_stg_cpt_option_sys_accounts_password_log_count', '0', 'digit', '', '', '', 57),
(@iCategoryId, 'sys_account_accounts_force_password_change_after_expiration', '_adm_stg_cpt_option_sys_accounts_force_password_change_after_expiration', '', 'checkbox', '', '', '', 58),

(@iCategoryId, 'sys_account_switch_to_profile_redirect', '_adm_stg_cpt_option_sys_account_switch_to_profile_redirect', 'back', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:38:"get_options_switch_to_profile_redirect";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 60),
(@iCategoryId, 'sys_account_switch_to_profile_redirect_custom', '_adm_stg_cpt_option_sys_account_switch_to_profile_redirect_custom', '', 'digit', '', '', '', 61),

(@iCategoryId, 'sys_account_remember_me', '_adm_stg_cpt_option_sys_account_remember_me', 'on', 'checkbox', '', '', '', 70);
--
-- CATEGORY: ACL
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'acl', '_adm_stg_cpt_category_acl', 0, 15);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_acl_expire_notification_days', '_adm_stg_cpt_option_sys_acl_expire_notification_days', '1', 'digit', '', '', '', 1),
(@iCategoryId, 'sys_acl_expire_notify_once', '_adm_stg_cpt_option_sys_acl_expire_notify_once', 'on', 'checkbox', '', '', '', 2);

--
-- CATEGORY: Notifications
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'notifications', '_adm_stg_cpt_category_notifications', 0, 16);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'enable_notification_pruning', '_adm_stg_cpt_option_enable_notification_pruning', '', 'checkbox', '', '', '', 1),
(@iCategoryId, 'enable_notification_account', '_adm_stg_cpt_option_enable_notification_account', 'on', 'checkbox', '', '', '', 2),

(@iCategoryId, 'sys_eq_send_per_start', '_adm_stg_cpt_option_sys_eq_send_per_start', '500',  'digit', '', '', '', 10),
(@iCategoryId, 'sys_eq_send_per_start_to_recipient', '_adm_stg_cpt_option_sys_eq_send_per_start_to_recipient', '2',  'digit', '', '', '', 11);

--
-- CATEGORY: Push Notifications
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'notifications_push', '_adm_stg_cpt_category_notifications_push', 0, 17);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_push_default', '_adm_stg_cpt_option_sys_push_default', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_push_default";s:5:"class";s:13:"TemplServices";}', '', '', 1),

(@iCategoryId, 'sys_push_queue_send_per_start', '_adm_stg_cpt_option_sys_push_queue_send_per_start', '500',  'digit', '', '', '', 10),
(@iCategoryId, 'sys_push_queue_send_per_start_to_recipient', '_adm_stg_cpt_option_sys_push_queue_send_per_start_to_recipient', '2',  'digit', '', '', '', 11),

(@iCategoryId, 'sys_push_onesignal_app_id', '_adm_stg_cpt_option_sys_push_onesignal_app_id', '', 'digit', '', '', '', 21),
(@iCategoryId, 'sys_push_onesignal_rest_api', '_adm_stg_cpt_option_sys_push_onesignal_rest_api', '', 'secret', '', '', '', 22),
(@iCategoryId, 'sys_push_onesignal_safari_id', '_adm_stg_cpt_option_sys_push_onesignal_safari_id', '', 'digit', '', '', '', 24),

(@iCategoryId, 'sys_push_wonderpush_app_id', '_adm_stg_cpt_option_sys_push_wonderpush_app_id', '', 'digit', '', '', '', 30),
(@iCategoryId, 'sys_push_wonderpush_access_token', '_adm_stg_cpt_option_sys_push_wonderpush_access_token', '', 'secret', '', '', '', 32),
(@iCategoryId, 'sys_push_wonderpush_web_key', '_adm_stg_cpt_option_sys_push_wonderpush_web_key', '', 'digit', '', '', '', 34);


--
-- CATEGORY: Twilio gate settings
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'sms', '_adm_stg_cpt_category_sms', 0, 18);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_sms_default', '_adm_stg_cpt_option_sys_sms_default', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:23:"get_options_sms_default";s:5:"class";s:13:"TemplServices";}', '', '', 1),

(@iCategoryId, 'sys_sms_twilio_sid', '_adm_stg_cpt_option_sys_sms_twilio_sid', '', 'digit', '', '', '', 11),
(@iCategoryId, 'sys_sms_twilio_token', '_adm_stg_cpt_option_sys_sms_twilio_token', '', 'secret', '', '', '', 12),
(@iCategoryId, 'sys_sms_twilio_from_number', '_adm_stg_cpt_option_sys_sms_twilio_from_number', '', 'digit', '', '', '', 13),

(@iCategoryId, 'sys_sms_smsru_api_id', '_adm_stg_cpt_option_sys_sms_smsru_api_id', '', 'secret', '', '', '', 21),
(@iCategoryId, 'sys_sms_smsru_from_number', '_adm_stg_cpt_option_sys_sms_smsru_from_number', '', 'digit', '', '', '', 22);


--
-- CATEGORY: Location
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'location', '_adm_stg_cpt_category_location', 0, 20);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_location_field_default', '_adm_stg_cpt_option_sys_location_field_default', 'sys_plain', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:34:"get_options_location_field_default";s:5:"class";s:13:"TemplServices";}', '', '', 10),
(@iCategoryId, 'sys_location_map_default', '_adm_stg_cpt_option_sys_location_map_default', 'sys_leaflet', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:32:"get_options_location_map_default";s:5:"class";s:13:"TemplServices";}', '', '', 12),

(@iCategoryId, 'sys_location_map_zoom_default', '_adm_stg_cpt_option_sys_location_map_zoom_default', '7', 'digit', '', '', '', 20),

(@iCategoryId, 'sys_maps_api_key', '_adm_stg_cpt_option_sys_maps_api_key', '', 'secret', '', '', '', 30),

(@iCategoryId, 'sys_nominatim_server', '_adm_stg_cpt_option_sys_nominatim_server', 'https://nominatim.openstreetmap.org', 'digit', '', '', '', 40),
(@iCategoryId, 'sys_nominatim_email', '_adm_stg_cpt_option_sys_nominatim_email', '', 'digit', '', '', '', 42),

(@iCategoryId, 'sys_location_leaflet_provider', '_adm_stg_cpt_option_sys_location_leaflet_provider', 'OpenStreetMap.Mapnik', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:42:"get_options_location_leaflet_get_providers";s:5:"class";s:13:"TemplServices";}', '', '', 50),

(@iCategoryId, 'sys_location_normalize_names', '_adm_stg_cpt_option_sys_location_normalize_names', '', 'checkbox', '', '', '', 60);

--
-- CATEGORY: Social Settings
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'social_settings','_adm_stg_cpt_category_social_settings', 0, 21);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_a2a_enable', '_adm_stg_cpt_option_sys_a2a_enable', '', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_a2a_code', '_adm_stg_cpt_option_sys_a2a_code', '', 'code', '', '', '', 11);


--
-- CATEGORY: Sockets
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeIdAdvanced, 'sockets', '_adm_stg_cpt_category_sockets', 0, 22);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_sockets_type', '_adm_stg_cpt_option_sys_sockets_type', 'sys_sockets_soketi', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:33:"get_options_sockets_field_default";s:5:"class";s:13:"TemplServices";}', '', '', 1),
(@iCategoryId, 'sys_sockets_url', '_adm_stg_cpt_option_sys_sockets_url', '', 'digit', '', '', '', 2),
(@iCategoryId, 'sys_sockets_app_id', '_adm_stg_cpt_option_sys_sockets_app_id', '', 'digit', '', '', '', 3),
(@iCategoryId, 'sys_sockets_key', '_adm_stg_cpt_option_sys_sockets_key', '', 'digit', '', '', '', 4),
(@iCategoryId, 'sys_sockets_secret', '_adm_stg_cpt_option_sys_sockets_secret', '', 'secret', '', '', '', 5);

--
-- CATEGORY: Reactions
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'reactions', '_adm_stg_cpt_category_reactions', 0, 23);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_vote_reactions_mode', '_adm_stg_cpt_option_sys_vote_reactions_mode', '_adm_stg_inf_option_sys_vote_reactions_mode', 'few', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:31:"get_options_vote_reactions_mode";s:5:"class";s:13:"TemplServices";}', '', '', 1),
(@iCategoryId, 'sys_vote_reactions_default', '_adm_stg_cpt_option_sys_vote_reactions_default', '_adm_stg_inf_option_sys_vote_reactions_default', 'like', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:34:"get_options_vote_reactions_default";s:5:"class";s:13:"TemplServices";}', '', '', 2),
(@iCategoryId, 'sys_vote_reactions_per_user', '_adm_stg_cpt_option_sys_vote_reactions_per_user', '_adm_stg_inf_option_sys_vote_reactions_per_user', '1', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:35:"get_options_vote_reactions_per_user";s:5:"class";s:13:"TemplServices";}', '', '', 3),
(@iCategoryId, 'sys_vote_reactions_split_counters', '_adm_stg_cpt_option_sys_vote_reactions_split_counters', '_adm_stg_inf_option_sys_vote_reactions_split_counters', '', 'checkbox', '', '', '', 4),
(@iCategoryId, 'sys_vote_reactions_display', '_adm_stg_cpt_option_sys_vote_reactions_display', '_adm_stg_inf_option_sys_vote_reactions_display', 'icon', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:34:"get_options_vote_reactions_display";s:5:"class";s:13:"TemplServices";}', '', '', 5);

--
-- CATEGORY: Sounds
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'sounds', '_adm_stg_cpt_category_sounds', 0, 24);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_sounds_platforms', '_adm_stg_cpt_option_sys_sounds_platforms', '_adm_stg_inf_option_sys_sounds_platforms', 'site,studio,neo_web,ios,android', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:28:"get_options_sounds_platforms";s:5:"class";s:13:"TemplServices";}', '', '', 1),
(@iCategoryId, 'sys_sounds_level', '_adm_stg_cpt_option_sys_sounds_level', '_adm_stg_inf_option_sys_sounds_level', 'full', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_level";s:5:"class";s:13:"TemplServices";}', '', '', 2),
(@iCategoryId, 'sys_sounds_set', '_adm_stg_cpt_option_sys_sounds_set', '_adm_stg_inf_option_sys_sounds_set', 'default', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:22:"get_options_sounds_set";s:5:"class";s:13:"TemplServices";}', '', '', 3),
(@iCategoryId, 'sys_sounds_volume', '_adm_stg_cpt_option_sys_sounds_volume', '_adm_stg_inf_option_sys_sounds_volume', '100', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:25:"get_options_sounds_volume";s:5:"class";s:13:"TemplServices";}', '', '', 4),
(@iCategoryId, 'sys_sounds_guests', '_adm_stg_cpt_option_sys_sounds_guests', '_adm_stg_inf_option_sys_sounds_guests', '', 'checkbox', '', '', '', 5),
(@iCategoryId, 'sys_sounds_buttons', '_adm_stg_cpt_option_sys_sounds_buttons', '_adm_stg_inf_option_sys_sounds_buttons', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 10),
(@iCategoryId, 'sys_sounds_choices', '_adm_stg_cpt_option_sys_sounds_choices', '_adm_stg_inf_option_sys_sounds_choices', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 11),
(@iCategoryId, 'sys_sounds_reactions', '_adm_stg_cpt_option_sys_sounds_reactions', '_adm_stg_inf_option_sys_sounds_reactions', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 12),
(@iCategoryId, 'sys_sounds_menus', '_adm_stg_cpt_option_sys_sounds_menus', '_adm_stg_inf_option_sys_sounds_menus', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 13),
(@iCategoryId, 'sys_sounds_navigation', '_adm_stg_cpt_option_sys_sounds_navigation', '_adm_stg_inf_option_sys_sounds_navigation', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 14),
(@iCategoryId, 'sys_sounds_results', '_adm_stg_cpt_option_sys_sounds_results', '_adm_stg_inf_option_sys_sounds_results', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 15),
(@iCategoryId, 'sys_sounds_notifications', '_adm_stg_cpt_option_sys_sounds_notifications', '_adm_stg_inf_option_sys_sounds_notifications', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_sounds_group";s:5:"class";s:13:"TemplServices";}', '', '', 16);

--
-- CATEGORY (HIDDEN): Audit
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'audit', '_adm_stg_cpt_category_audit', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_audit_enable', '_adm_stg_cpt_option_sys_audit_enable', '', 'checkbox', '', '', '', 1),
(@iCategoryId, 'sys_audit_max_records', '_adm_stg_cpt_option_sys_audit_max_records', '10000', 'digit', '', '', '', 2),
(@iCategoryId, 'sys_audit_days_before_expire', '_adm_stg_cpt_option_sys_audit_days_before_expire', '365', 'digit', '', '', '', 3),
(@iCategoryId, 'sys_audit_acl_levels', '_adm_stg_cpt_option_sys_audit_acl_levels', '7,8', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:15:"get_memberships";s:6:"params";a:0:{}s:5:"class";s:18:"TemplAuditServices";}', '', '', 4);

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_admin_log_enable', '_adm_stg_cpt_option_sys_admin_log_enable', '_adm_stg_inf_option_sys_admin_log_enable', 'on', 'checkbox', '', '', '', 5),
(@iCategoryId, 'sys_admin_log_days_before_expire', '_adm_stg_cpt_option_sys_admin_log_days_before_expire', '', '365', 'digit', '', '', '', 6);


--
-- CATEGORY (HIDDEN): API (general)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'api_general', '_adm_stg_cpt_category_api_general', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_api_enable', '_adm_stg_cpt_option_sys_api_enable', '', 'checkbox', '', '', '', 1),
(@iCategoryId, 'sys_api_access_by_origin', '_adm_stg_cpt_option_sys_api_access_by_origin', '', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_api_access_by_key', '_adm_stg_cpt_option_sys_api_access_by_key', '', 'checkbox', '', '', '', 20),
(@iCategoryId, 'sys_api_access_unsafe_services', '_adm_stg_cpt_option_sys_api_access_unsafe_services', '', 'checkbox', '', '', '', 30),
(@iCategoryId, 'sys_api_cookie_path', '_adm_stg_cpt_option_sys_api_cookie_path', '/', 'digit', '', '', '', 40),
(@iCategoryId, 'sys_api_cookie_secure', '_adm_stg_cpt_option_sys_api_cookie_secure', '', 'checkbox', '', '', '', 42),
(@iCategoryId, 'sys_api_cookie_samesite', '_adm_stg_cpt_option_sys_api_cookie_samesite', 'Lax', 'select', 'None,Lax,Strict', '', '', 44),
(@iCategoryId, 'sys_api_url_root_email', '_adm_stg_cpt_option_sys_api_url_root_email', '', 'digit', '', '', '', 50),
(@iCategoryId, 'sys_api_url_root_push', '_adm_stg_cpt_option_sys_api_url_root_push', '', 'digit', '', '', '', 51);


--
-- CATEGORY (HIDDEN): API (layout)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'api_layout', '_adm_stg_cpt_category_api_layout', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_api_root_page_guest', '_adm_stg_cpt_option_sys_api_root_page_guest', 'splash', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:31:"get_options_api_root_page_guest";s:5:"class";s:13:"TemplServices";}', '', '', 1),
(@iCategoryId, 'sys_api_root_page_member', '_adm_stg_cpt_option_sys_api_root_page_member', 'home', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:32:"get_options_api_root_page_member";s:5:"class";s:13:"TemplServices";}', '', '', 3),
(@iCategoryId, 'sys_api_menu_top', '_adm_stg_cpt_option_sys_api_menu_top', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"get_options_api_menu_top";s:5:"class";s:13:"TemplServices";}', '', '', 5),
(@iCategoryId, 'sys_api_context_switcher', '_adm_stg_cpt_option_sys_api_context_switcher', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:32:"get_options_api_context_switcher";s:5:"class";s:13:"TemplServices";}', '', '', 6),
(@iCategoryId, 'sys_api_context_connection', '_adm_stg_cpt_option_sys_api_context_connection', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:34:"get_options_api_context_connection";s:5:"class";s:13:"TemplServices";}', '', '', 7),
(@iCategoryId, 'sys_api_comments_flat', '_adm_stg_cpt_option_sys_api_comments_flat', '', 'checkbox', '', '', '', 10),
(@iCategoryId, 'sys_api_search_sections', '_adm_stg_cpt_option_sys_api_search_sections', 'bx_posts,bx_persons,bx_groups', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:31:"get_options_api_search_sections";s:5:"class";s:13:"TemplServices";}', '', '', 20),
(@iCategoryId, 'sys_api_extended_units', '_adm_stg_cpt_option_sys_api_extended_units', '', 'checkbox', '', '', '', 30),
(@iCategoryId, 'sys_api_conn_in_prof_units', '_adm_stg_cpt_option_sys_api_conn_in_prof_units', '', 'checkbox', '', '', '', 31);


--
-- CATEGORY (HIDDEN): API (preview): API v2, which is not for production yet
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'api_preview', '_adm_stg_cpt_category_api_preview', 1, 4);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_api_v2_enable', '_adm_stg_cpt_option_sys_api_v2_enable', '', 'checkbox', '', '', '', 59),
(@iCategoryId, 'sys_api_v2_rate_limit', '_adm_stg_cpt_option_sys_api_v2_rate_limit', 'on', 'checkbox', '', '', '', 60),
(@iCategoryId, 'sys_api_v2_rate_limit_general', '_adm_stg_cpt_option_sys_api_v2_rate_limit_general', '600', 'digit', '', '', '', 61),
(@iCategoryId, 'sys_api_v2_rate_limit_write', '_adm_stg_cpt_option_sys_api_v2_rate_limit_write', '120', 'digit', '', '', '', 62),
(@iCategoryId, 'sys_api_v2_rate_limit_search', '_adm_stg_cpt_option_sys_api_v2_rate_limit_search', '120', 'digit', '', '', '', 63),
(@iCategoryId, 'sys_api_v2_rate_limit_preview', '_adm_stg_cpt_option_sys_api_v2_rate_limit_preview', '30', 'digit', '', '', '', 64),
(@iCategoryId, 'sys_api_v2_rate_limit_agent', '_adm_stg_cpt_option_sys_api_v2_rate_limit_agent', '20', 'digit', '', '', '', 65),
(@iCategoryId, 'sys_api_v2_rate_limit_upload', '_adm_stg_cpt_option_sys_api_v2_rate_limit_upload', '120', 'digit', '', '', '', 66);

--
-- CATEGORY (HIDDEN): API (config)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'api_config', '_adm_stg_cpt_category_api_config', 1, 3);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_api_config', '_adm_stg_cpt_option_sys_api_config', '', 'text', '', '', '', 1);

--
-- CATEGORY (HIDDEN): PWA Manifest
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'pwa_manifest', '_adm_stg_cpt_category_pwa_manifest', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_pwa_manifest_name', '_adm_stg_cpt_option_sys_pwa_manifest_name', '', 'digit', '', '', '', 1),
(@iCategoryId, 'sys_pwa_manifest_short_name', '_adm_stg_cpt_option_sys_pwa_manifest_short_name', '', 'digit', '', '', '', 2),
(@iCategoryId, 'sys_pwa_manifest_description', '_adm_stg_cpt_option_sys_pwa_manifest_description', '', 'text', '', '', '', 3), 
(@iCategoryId, 'sys_pwa_manifest_background_color', '_adm_stg_cpt_option_sys_pwa_manifest_background_color', '', 'digit', '', '', '', 4),
(@iCategoryId, 'sys_pwa_manifest_theme_color', '_adm_stg_cpt_option_sys_pwa_manifest_theme_color', '', 'digit', '', '', '', 5);

--
-- CATEGORY (HIDDEN): PWA Service Worker
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'pwa_sw', '_adm_stg_cpt_category_pwa_sw', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_pwa_sw_enable', '_adm_stg_cpt_option_sys_pwa_sw_enable', '', 'checkbox', '', '', '', 1),
(@iCategoryId, 'sys_pwa_sw_cache', '_adm_stg_cpt_option_sys_pwa_sw_cache', '', 'text', '', '', '', 2), 
(@iCategoryId, 'sys_pwa_sw_offline', '_adm_stg_cpt_option_sys_pwa_sw_offline', '', 'digit', '', '', '', 3);

--
-- CATEGORY (HIDDEN): Agents (general)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'agents_general', '_adm_stg_cpt_category_agents_general', 1, 1);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_agents_inspector_key', '_adm_stg_cpt_option_sys_agents_inspector_key', '_adm_stg_cpt_option_sys_agents_inspector_key_info', '', 'digit', '', '', '', 0),
(@iCategoryId, 'sys_agents_operator_agent', '_adm_stg_cpt_option_sys_agents_operator_agent', '_adm_stg_cpt_option_sys_agents_operator_agent_info', '', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:26:"get_options_operator_agent";s:5:"class";s:13:"TemplServices";}', '', '', 1),
(@iCategoryId, 'sys_mcp_enable', '_adm_stg_cpt_option_sys_mcp_enable', '_adm_stg_cpt_option_sys_mcp_enable_info', 'on', 'checkbox', '', '', '', 10);

--
-- CATEGORY (HIDDEN): Agents (usage)
--
INSERT INTO `sys_options_categories`(`type_id`, `name`, `caption`, `hidden`, `order`) VALUES (@iTypeId, 'agents_usage', '_adm_stg_cpt_category_agents_usage', 1, 2);
SET @iCategoryId = LAST_INSERT_ID();

INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`) VALUES
(@iCategoryId, 'sys_agents_asst_chats_trans_del', '_adm_stg_cpt_option_sys_agents_asst_chats_trans_del', 'on', 'checkbox', '', '', '', 1);


--
-- Settings groups
--
-- Studio > Settings groups: the system settings in nine groups instead of one "Global" page, and
-- the live options of the Hidden category in visible categories. Option and category names stay,
-- so getParam, links by category and the Polyglot, Audit, API, Agents and Designer pages keep working.
-- Each move is guarded by the old place, so a site where an admin moved something keeps it.
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system'), `order` = 1 WHERE `name` = 'site_settings' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_updates', '_adm_stg_cpt_category_sys_updates', 0, 2 FROM `sys_options_types` WHERE `name` = 'system';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_updates'), `order` = 101 WHERE `name` = 'sys_autoupdate' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_updates'), `order` = 102 WHERE `name` = 'sys_autoupdate_force_modified_files' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_updates'), `order` = 103 WHERE `name` = 'sys_maintenance_mode' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_updates'), `order` = 104 WHERE `name` = 'sys_maintenance_mode_html' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system'), `order` = 3 WHERE `name` = 'permalinks' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system'), `order` = 4 WHERE `name` = 'sounds' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_app_banner', '_adm_stg_cpt_category_sys_app_banner', 0, 5 FROM `sys_options_types` WHERE `name` = 'system';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_app_banner'), `order` = 101 WHERE `name` = 'smart_app_banner' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_app_banner'), `order` = 102 WHERE `name` = 'smart_app_banner_ios_app_id' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_members', '_adm_stg_cpt_type_system_members', 'mi-set-members.svg', 2);
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_members'), `order` = 1 WHERE `name` = 'account' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account'), `order` = 101 WHERE `name` = 'sys_redirect_after_account_added' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account'), `order` = 102 WHERE `name` = 'sys_redirect_after_email_confirmation' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_members'), `order` = 2 WHERE `name` = 'acl' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_relations', '_adm_stg_cpt_category_sys_relations', 0, 3 FROM `sys_options_types` WHERE `name` = 'system_members';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_relations'), `order` = 101 WHERE `name` = 'sys_relations_enable' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_relations'), `order` = 102 WHERE `name` = 'sys_relations' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_security', '_adm_stg_cpt_type_system_security', 'mi-set-security.svg', 3);
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_sign_in_protection', '_adm_stg_cpt_category_sys_sign_in_protection', 0, 1 FROM `sys_options_types` WHERE `name` = 'system_security';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 101 WHERE `name` = 'sys_account_activation_2fa_enable' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 102 WHERE `name` = 'sys_account_activation_2fa_lifetime' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 103 WHERE `name` = 'sys_account_limit_incorrect_login_attempts' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 104 WHERE `name` = 'sys_account_accounts_password_log_count' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 105 WHERE `name` = 'sys_account_accounts_force_password_change_after_expiration' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 106 WHERE `name` = 'sys_captcha_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 107 WHERE `name` = 'sys_recaptcha_key_public' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'), `order` = 108 WHERE `name` = 'sys_recaptcha_key_private' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_security'), `order` = 2 WHERE `name` = 'security' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_sessions', '_adm_stg_cpt_category_sys_sessions', 0, 3 FROM `sys_options_types` WHERE `name` = 'system_security';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sessions'), `order` = 101 WHERE `name` = 'sys_session_lifetime_in_min' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sessions'), `order` = 102 WHERE `name` = 'sys_session_auth' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sessions'), `order` = 103 WHERE `name` = 'sys_samesite_cookies' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sessions'), `order` = 104 WHERE `name` = 'sys_x_frame_options' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_sessions'), `order` = 105 WHERE `name` = 'sys_csp_frame_ancestors' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_privacy', '_adm_stg_cpt_category_sys_privacy', 0, 4 FROM `sys_options_types` WHERE `name` = 'system_security';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_privacy'), `order` = 101 WHERE `name` = 'sys_lock_from_unauthenticated' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_privacy'), `order` = 102 WHERE `name` = 'sys_lock_from_unauthenticated_exceptions' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_privacy'), `order` = 103 WHERE `name` = 'sys_enable_post_to_context_for_privacy' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_privacy'), `order` = 104 WHERE `name` = 'sys_hide_post_to_context_for_privacy' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_content', '_adm_stg_cpt_type_system_content', 'mi-set-content.svg', 4);
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_posting', '_adm_stg_cpt_category_sys_posting', 0, 1 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_posting'), `order` = 101 WHERE `name` = 'sys_attach_links_max' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_posting'), `order` = 102 WHERE `name` = 'sys_create_post_form_preloading_list' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_posting'), `order` = 103 WHERE `name` = 'sys_treat_cxt_in_cxt_as_cnt' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_posting'), `order` = 104 WHERE `name` = 'sys_check_fan_in_parent_context' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_posting'), `order` = 105 WHERE `name` = 'sys_notify_to_approve_by_role' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_moderation', '_adm_stg_cpt_category_sys_moderation', 0, 2 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 101 WHERE `name` = 'sys_cmts_enable_auto_approve' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 102 WHERE `name` = 'sys_security_block_content_after_n_reports' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 103 WHERE `name` = 'sys_cf_enable' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 104 WHERE `name` = 'sys_cf_enable_comments' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 105 WHERE `name` = 'sys_cf_prohibited' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 106 WHERE `name` = 'sys_cf_unauthenticated' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 107 WHERE `name` = 'sys_add_nofollow' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_moderation'), `order` = 108 WHERE `name` = 'sys_confirmation_before_redirect' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'security');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_hashtags', '_adm_stg_cpt_category_sys_hashtags', 0, 3 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_hashtags'), `order` = 101 WHERE `name` = 'sys_metatags_hashtags_only' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_hashtags'), `order` = 102 WHERE `name` = 'sys_metatags_hashtags_max' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_hashtags'), `order` = 103 WHERE `name` = 'sys_metatags_mentions_max' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_content'), `order` = 4 WHERE `name` = 'reactions' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_search', '_adm_stg_cpt_category_sys_search', 0, 5 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 101 WHERE `name` = 'sys_per_page_search_keyword_single' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 102 WHERE `name` = 'sys_per_page_search_keyword_plural' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 103 WHERE `name` = 'sys_live_search_limit' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 104 WHERE `name` = 'sys_profiles_search_limit' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 105 WHERE `name` = 'sys_per_page_browse_showcase' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 106 WHERE `name` = 'sys_per_page_search_extended' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 107 WHERE `name` = 'sys_per_page_recommendations' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 108 WHERE `name` = 'sys_per_page_recommendations_showcase' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'site_settings');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 109 WHERE `name` = 'useLikeOperator' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_search'), `order` = 110 WHERE `name` = 'sys_search_keyword_min_len' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_embeds', '_adm_stg_cpt_category_sys_embeds', 0, 6 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 101 WHERE `name` = 'sys_embed_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 102 WHERE `name` = 'sys_embed_lifetime' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 103 WHERE `name` = 'sys_embedly_api_key' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 104 WHERE `name` = 'sys_iframely_api_key' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 105 WHERE `name` = 'sys_embed_microlink_key' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_embeds'), `order` = 106 WHERE `name` = 'sys_embed_peekalink_api_key' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_editor', '_adm_stg_cpt_category_sys_editor', 0, 7 FROM `sys_options_types` WHERE `name` = 'system_content';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 101 WHERE `name` = 'sys_editor_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 102 WHERE `name` = 'sys_quill_insert_as_plain_text' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 103 WHERE `name` = 'sys_quill_allow_empty_tags' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 104 WHERE `name` = 'sys_quill_allowed_tags_mini' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 105 WHERE `name` = 'sys_quill_allowed_tags_standard' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 106 WHERE `name` = 'sys_quill_allowed_tags_full' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 107 WHERE `name` = 'sys_quill_toolbar_mini' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 108 WHERE `name` = 'sys_quill_toolbar_standard' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 109 WHERE `name` = 'sys_quill_toolbar_full' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 110 WHERE `name` = 'sys_player_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 111 WHERE `name` = 'sys_player_default_format' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor'), `order` = 112 WHERE `name` = 'sys_form_lpc_enable' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_content'), `order` = 8 WHERE `name` = 'social_settings' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_content'), `order` = 9 WHERE `name` = 'location' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_files', '_adm_stg_cpt_type_system_files', 'mi-set-files.svg', 5);
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_files'), `order` = 1 WHERE `name` = 'storage' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_uploads', '_adm_stg_cpt_category_sys_uploads', 0, 2 FROM `sys_options_types` WHERE `name` = 'system_files';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 101 WHERE `name` = 'client_image_resize_width' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 102 WHERE `name` = 'client_image_resize_height' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 103 WHERE `name` = 'sys_files_ext_images' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 104 WHERE `name` = 'sys_files_ext_video' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 105 WHERE `name` = 'sys_files_ext_audio' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 106 WHERE `name` = 'sys_files_ext_imagevideo' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 107 WHERE `name` = 'sys_files_ext_dangerous' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 108 WHERE `name` = 'enable_gd' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_uploads'), `order` = 109 WHERE `name` = 'sys_transcoder_queue_storage' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_messaging', '_adm_stg_cpt_type_system_messaging', 'mi-set-messaging.svg', 6);
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_messaging'), `order` = 1 WHERE `name` = 'notifications' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'notifications'), `order` = 101 WHERE `name` = 'sys_email_attachable_email_templates' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_messaging'), `order` = 2 WHERE `name` = 'notifications_push' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_messaging'), `order` = 3 WHERE `name` = 'sms' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_messaging'), `order` = 4 WHERE `name` = 'sockets' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sockets'), `order` = 101 WHERE `name` = 'sys_live_updates_interval' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_payments', '_adm_stg_cpt_type_system_payments', 'mi-set-payments.svg', 7);
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_payments', '_adm_stg_cpt_category_sys_payments', 0, 1 FROM `sys_options_types` WHERE `name` = 'system_payments';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_payments'), `order` = 101 WHERE `name` = 'currency_code' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_payments'), `order` = 102 WHERE `name` = 'currency_sign' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_payments'), `order` = 103 WHERE `name` = 'sys_default_payment' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_store_account', '_adm_stg_cpt_category_sys_store_account', 0, 2 FROM `sys_options_types` WHERE `name` = 'system_payments';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_store_account'), `order` = 101 WHERE `name` = 'sys_oauth_key' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_store_account'), `order` = 102 WHERE `name` = 'sys_oauth_secret' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'system_performance', '_adm_stg_cpt_type_system_performance', 'mi-set-performance.svg', 8);
UPDATE `sys_options_categories` SET `type_id` = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'system_performance'), `order` = 1 WHERE `name` = 'cache' AND `type_id` IN (SELECT `id` FROM `sys_options_types` WHERE `name` IN ('system', 'advanced'));
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'cache'), `order` = 101 WHERE `name` = 'sys_template_cache_image_enable' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'cache'), `order` = 102 WHERE `name` = 'sys_template_cache_image_max_size' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_bg_jobs', '_adm_stg_cpt_category_sys_bg_jobs', 0, 2 FROM `sys_options_types` WHERE `name` = 'system_performance';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_bg_jobs'), `order` = 101 WHERE `name` = 'sys_bg_jobs_process_per_run' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_bg_jobs'), `order` = 102 WHERE `name` = 'sys_bg_jobs_workers_limit' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_bg_jobs'), `order` = 103 WHERE `name` = 'sys_bg_jobs_cleanup_timeout' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_connections', '_adm_stg_cpt_category_sys_connections', 0, 3 FROM `sys_options_types` WHERE `name` = 'system_performance';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_connections'), `order` = 101 WHERE `name` = 'sys_default_socket_timeout' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_connections'), `order` = 102 WHERE `name` = 'sys_default_curl_timeout' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_connections'), `order` = 103 WHERE `name` = 'sys_curl_ssl_allow_untrusted' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) VALUES ('system', 'advanced', '_adm_stg_cpt_type_advanced', 'mi-set-advanced.svg', 9);
UPDATE `sys_options_types` SET `icon` = 'mi-set-advanced.svg', `order` = 9 WHERE `name` = 'advanced' AND `icon` = 'mi-server-cog.svg';
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_logs', '_adm_stg_cpt_category_sys_logs', 0, 1 FROM `sys_options_types` WHERE `name` = 'advanced';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_logs'), `order` = 101 WHERE `name` = 'sys_logs_storage_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_logs'), `order` = 102 WHERE `name` = 'sys_logs_level' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_logs'), `order` = 104 WHERE `name` = 'sys_alerts_stats' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_interface', '_adm_stg_cpt_category_sys_interface', 0, 2 FROM `sys_options_types` WHERE `name` = 'advanced';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_interface'), `order` = 101 WHERE `name` = 'sys_fixed_header' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_interface'), `order` = 102 WHERE `name` = 'sys_iconset_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_interface'), `order` = 103 WHERE `name` = 'sys_css_tailwind_default' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_interface'), `order` = 104 WHERE `name` = 'sys_css_media_classes' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_interface'), `order` = 105 WHERE `name` = 'sys_viewport_meta_tag' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_studio', '_adm_stg_cpt_category_sys_studio', 0, 3 FROM `sys_options_types` WHERE `name` = 'advanced';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 101 WHERE `name` = 'sys_std_show_header_left' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 102 WHERE `name` = 'sys_std_show_header_left_search' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 103 WHERE `name` = 'sys_std_show_header_center' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 104 WHERE `name` = 'sys_std_show_header_right' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 105 WHERE `name` = 'sys_std_show_header_right_search' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 106 WHERE `name` = 'sys_std_show_header_right_site' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 107 WHERE `name` = 'sys_std_show_launcher_left' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_studio'), `order` = 108 WHERE `name` = 'sys_std_pgt_etemplates_editor' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_ftp', '_adm_stg_cpt_category_sys_ftp', 0, 4 FROM `sys_options_types` WHERE `name` = 'advanced';
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_ftp'), `order` = 101 WHERE `name` = 'sys_ftp_login' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_ftp'), `order` = 102 WHERE `name` = 'sys_ftp_password' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_ftp'), `order` = 103 WHERE `name` = 'sys_ftp_dir' AND `category_id` = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden');
INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT `id`, 'sys_metrics', '_adm_stg_cpt_category_sys_metrics', 0, 5 FROM `sys_options_types` WHERE `name` = 'advanced';
SET @iCategoryIdMetrics = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_metrics');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`) VALUES
(@iCategoryIdMetrics, 'sys_metrics_enabled', '_adm_stg_cpt_option_sys_metrics_enabled', '_adm_stg_inf_option_sys_metrics_enabled', '', 'checkbox', '', '', '', '', 1),
(@iCategoryIdMetrics, 'sys_metrics_token', '_adm_stg_cpt_option_sys_metrics_token', '_adm_stg_inf_option_sys_metrics_token', '', 'digit', '', '', '', '', 2),
(@iCategoryIdMetrics, 'sys_metrics_active', '_adm_stg_cpt_option_sys_metrics_active', '', 'una_users,una_users_new_today,una_users_online,una_cron_last_success_timestamp_seconds,una_ssl_cert_expiry_timestamp_seconds', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:19:"get_options_metrics";s:6:"params";a:0:{}s:5:"class";s:26:"TemplServicesObservability";}', '', '', '', 3),
(@iCategoryIdMetrics, 'sys_metrics_cache_time', '_adm_stg_cpt_option_sys_metrics_cache_time', '_adm_stg_inf_option_sys_metrics_cache_time', '60', 'digit', '', 'Segment', 'a:2:{s:3:"min";i:0;s:3:"max";i:3600;}', '_adm_stg_cpt_option_sys_metrics_cache_time_err', 4);
UPDATE `sys_options_categories` SET `hidden` = 1 WHERE `name` = 'general' AND `hidden` = 0 AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `category_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'general') AS `c`));


--
-- Table structure for table `sys_options_mixes`
--
CREATE TABLE `sys_options_mixes` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `type` varchar(64) NOT NULL default '',
  `category` varchar(64) NOT NULL default '',
  `name` varchar(64) NOT NULL default '',
  `title` varchar(64) NOT NULL default '',
  `dark` tinyint(1) NOT NULL default '0',
  `active` tinyint(1) NOT NULL default '0',
  `published` tinyint(1) NOT NULL default '0',
  `editable` tinyint(1) NOT NULL default '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name`(`name`)
);

--
-- Table structure for table `sys_options_mixes2options`
--
CREATE TABLE `sys_options_mixes2options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `option` varchar(64) NOT NULL default '',
  `mix_id` int(11) unsigned NOT NULL default '0',
  `value` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `value`(`option`, `mix_id`)
);
