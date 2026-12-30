-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
UPDATE `sys_objects_menu`
SET `override_class_name` = 'BxPaymentMenuCartSubmenu',
    `override_class_file` = 'modules/boonex/payment/classes/BxPaymentMenuCartSubmenu.php'
WHERE `object` = 'bx_payment_menu_cart_submenu'
  AND `set_name` = 'bx_payment_menu_cart_submenu' AND `module` = 'bx_payment'
  AND `override_class_name` = '' AND `override_class_file` = '';
