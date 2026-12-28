-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

INSERT IGNORE INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `active`, `class_name`, `class_file`) VALUES
('bx_workspaces', 'bx_workspaces', 'bx_workspaces', '_bx_workspaces_search_extended', 1, '', ''),
('bx_workspaces_cmts', 'bx_workspaces_cmts', 'bx_workspaces', '_bx_workspaces_search_extended_cmts', 1, 'BxTemplSearchExtendedCmts', '');
