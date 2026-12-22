-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

INSERT IGNORE INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_podcasts', 'bx_podcasts', 'source', 'manual', '', 0, 'select', '_bx_podcasts_form_entry_input_sys_source', '_bx_podcasts_form_entry_input_source', '_bx_podcasts_form_entry_input_source_info', 1, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'external_url', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_external_url', '_bx_podcasts_form_entry_input_external_url', '_bx_podcasts_form_entry_input_external_url_info', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'text', '', '', 0, 'textarea', '_bx_podcasts_form_media_input_sys_text', '_bx_podcasts_form_media_input_text', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0);
