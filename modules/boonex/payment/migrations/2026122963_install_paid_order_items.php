<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addIndex('bx_payment_transactions', 'paid_order_items', ['pending_id', 'module_id', 'item_id', 'amount']);
