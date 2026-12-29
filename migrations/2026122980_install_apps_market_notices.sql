-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Use only the stock Apps Market widget with no existing notice provider.
UPDATE `sys_std_widgets` SET `cnt_notices` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:18:"get_widget_notices";s:6:"params";a:0:{}s:5:"class";s:23:"DolStudioInstallerUtils";}'
WHERE `module` = 'system' AND `url` = '{url_studio}store.php' AND `caption` = '_adm_wgt_cpt_store' AND `cnt_notices` = '';
