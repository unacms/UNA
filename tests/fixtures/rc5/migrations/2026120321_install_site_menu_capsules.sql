-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Site menu (the visitors' header menu): its links are small capsules. Only where the menu still has the automatic look.
UPDATE `sys_objects_menu` SET `button_size` = 'small', `button_shape` = 'capsule' WHERE `object` = 'sys_site_visitor' AND `button_size` = '' AND `button_shape` = '';
