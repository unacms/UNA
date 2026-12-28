-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
UPDATE `bx_reputation_levels` SET `icon`='sprout' WHERE `name`='newcomer' AND `title`='_bx_reputation_txt_level_newcomer' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='compass' WHERE `name`='explorer' AND `title`='_bx_reputation_txt_level_explorer' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='pencil' WHERE `name`='contributor' AND `title`='_bx_reputation_txt_level_contributor' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='users' WHERE `name`='collaborator' AND `title`='_bx_reputation_txt_level_collaborator' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='flame' WHERE `name`='enthusiast' AND `title`='_bx_reputation_txt_level_enthusiast' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='megaphone' WHERE `name`='advocate' AND `title`='_bx_reputation_txt_level_advocate' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='lightbulb' WHERE `name`='visionary' AND `title`='_bx_reputation_txt_level_visionary' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='sun' WHERE `name`='luminary' AND `title`='_bx_reputation_txt_level_luminary' AND `icon`='';
UPDATE `bx_reputation_levels` SET `icon`='crown' WHERE `name`='origin' AND `title`='_bx_reputation_txt_level_origin' AND `icon`='';
