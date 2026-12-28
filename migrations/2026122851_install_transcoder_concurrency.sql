-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Preserve the one-worker default and any existing site choice.
INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`) SELECT `id`, 'sys_transcoder_concurrency', '_adm_stg_cpt_option_sys_transcoder_concurrency', '', '1', 'digit', '', '', '', '', 110 FROM `sys_options_categories` WHERE `name`='sys_uploads';
