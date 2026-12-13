-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Visitor toolbar: small buttons (36px), as the visitors' Site menu. A size an admin already chose stays.
UPDATE `sys_objects_menu` SET `button_size` = 'small' WHERE `object` = 'sys_toolbar_visitor' AND `button_size` = '';
