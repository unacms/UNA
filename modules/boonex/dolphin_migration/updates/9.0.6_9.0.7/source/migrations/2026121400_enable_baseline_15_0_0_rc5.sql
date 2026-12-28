-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112352_transfers_grid_admins_only 2026112530_transfers_filter
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_grid` SET `filter_fields` = 'module' WHERE `object` = 'bx_dolphin_migration_transfers' AND `filter_fields` = 'path';
UPDATE `sys_objects_grid` SET `filter_mode` = 'like' WHERE `object` = 'bx_dolphin_migration_transfers' AND `filter_mode` = 'auto';
UPDATE `sys_objects_grid` SET `visible_for_levels` = '128' WHERE `object` = 'bx_dolphin_migration_transfers' AND `visible_for_levels` = '2147483647';
