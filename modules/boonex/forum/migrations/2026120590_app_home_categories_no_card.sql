-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Discussions home in the apps: the categories menu in the left column sits on the panel, without a card of its own
-- inside the panel's card. Only while the block still has the shipped config, so an operator's own config stays.
UPDATE `sys_pages_blocks` SET `config_api`='{"use_as_menu": true, "designbox": {"bg": false}}' WHERE `object`='bx_forum_home' AND `module`='bx_forum' AND `title_system`='' AND `title`='_bx_forum_page_block_title_cats' AND `config_api`='{"use_as_menu": true}';
