-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app

UPDATE `sys_menu_items` SET `active_api`=1
WHERE `set_name`='bx_jobs_view_submenu' AND `module`='bx_reviews' AND `name`='reviews-context'
    AND `active`=1 AND `active_api`=0 AND `config_api`='' AND `hidden_on`=''
    AND `visible_for_levels`=2147483647 AND `title`='_bx_reviews_menu_item_title_view_entries_in_context'
    AND `link`='page.php?i=reviews-context&profile_id={profile_id}';
