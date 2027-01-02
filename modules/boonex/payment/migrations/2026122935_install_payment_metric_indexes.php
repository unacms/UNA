<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addIndex('bx_payment_transactions_pending', 'order_date', ['date']);
BxDolMigrationsHelper::addIndex('bx_payment_transactions', 'registration_date', ['date', 'pending_id', 'license', 'amount']);
