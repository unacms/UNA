-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api` = 1
WHERE `module` = 'bx_workspaces' AND `type` = 'service' AND `active` = 1
    AND `active_api` = 0 AND `config_api` = '' AND `deletable` = 0 AND `hidden_on` = '' AND `class` = ''
    AND (
        (`object` = 'bx_workspaces_create_profile' AND `title` = '_bx_workspaces_page_block_title_create_profile'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:13:"entity_create";}') OR
        (`object` = 'bx_workspaces_view_profile' AND `title` = '_bx_workspaces_page_block_title_cover_block'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:12:"entity_cover";}') OR
        (`object` = 'bx_workspaces_view_profile' AND `title` = '_bx_workspaces_page_block_title_profile_friends'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:15:"profile_friends";}') OR
        (`object` = 'bx_workspaces_view_profile' AND `title` = '_bx_workspaces_page_block_title_profile_relations'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:17:"profile_relations";}') OR
        (`object` = 'bx_workspaces_view_profile' AND `title` = '_bx_workspaces_page_block_title_profile_info'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:11:"entity_info";}') OR
        (`object` = 'bx_workspaces_view_profile_closed' AND `title` = '_bx_workspaces_page_block_title_profile_private'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:19:"private_profile_msg";}') OR
        (`object` = 'bx_workspaces_edit_profile' AND `title` = '_bx_workspaces_page_block_title_edit_profile'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:11:"entity_edit";}') OR
        (`object` = 'bx_workspaces_delete_profile' AND `title` = '_bx_workspaces_page_block_title_delete_profile'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:13:"entity_delete";}') OR
        (`object` = 'bx_workspaces_profile_info' AND `title` = '_bx_workspaces_page_block_title_profile_info_link'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:16:"entity_info_full";}') OR
        (`object` = 'bx_workspaces_profile_friends' AND `title` = '_bx_workspaces_page_block_title_profile_friends_link'
            AND `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:17:"connections_table";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_friend_requests' AND `title` = '_bx_workspaces_page_block_title_friend_requests_link'
            AND `content` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:25:"connections_request_table";s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_profile_favorites' AND `title` = '_bx_workspaces_page_block_title_profile_favorites'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:15:"browse_favorite";}') OR
        (`object` = 'bx_workspaces_profile_subscriptions' AND `title` = '_bx_workspaces_page_block_title_profile_subscriptions'
            AND `content` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:19:"subscriptions_table";s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_profile_subscriptions' AND `title` = '_bx_workspaces_page_block_title_profile_subscribed_me'
            AND `content` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:19:"subscribed_me_table";s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_profile_relations' AND `title` = '_bx_workspaces_page_block_title_profile_relations'
            AND `content` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:15:"relations_table";s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_profile_relations' AND `title` = '_bx_workspaces_page_block_title_profile_related_me'
            AND `content` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:16:"related_me_table";s:5:"class";s:23:"TemplServiceConnections";}') OR
        (`object` = 'bx_workspaces_home' AND `title` = '_bx_workspaces_page_block_title_latest_profiles'
            AND `content` = 'a:3:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:22:"browse_recent_profiles";s:6:"params";a:1:{i:0;b:1;}}') OR
        (`object` = 'bx_workspaces_active' AND `title` = '_bx_workspaces_page_block_title_active_profiles'
            AND `content` = 'a:3:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:22:"browse_active_profiles";s:6:"params";a:2:{s:9:"unit_view";s:7:"gallery";s:13:"empty_message";b:1;}}') OR
        (`object` = 'bx_workspaces_online' AND `title` = '_bx_workspaces_page_block_title_online_profiles'
            AND `content` = 'a:3:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:22:"browse_online_profiles";s:6:"params";a:1:{i:0;b:1;}}') OR
        (`object` = 'bx_workspaces_search' AND `title` = '_bx_workspaces_page_block_title_search_results'
            AND `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_results";s:6:"params";a:1:{i:0;a:2:{s:6:"object";s:13:"bx_workspaces";s:10:"show_empty";b:1;}}s:5:"class";s:27:"TemplSearchExtendedServices";}') OR
        (`object` = 'bx_workspaces_manage' AND `title` = '_bx_workspaces_page_block_title_manage'
            AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:12:"manage_tools";}') OR
        (`object` = 'bx_workspaces_administration' AND `title` = '_bx_workspaces_page_block_title_manage'
            AND `content` = 'a:3:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:12:"manage_tools";s:6:"params";a:1:{i:0;s:14:"administration";}}')
    );

UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"use_as_filter":true}'
WHERE `module` = 'bx_workspaces' AND `type` = 'service' AND `active` = 1
    AND `active_api` = 0 AND `config_api` = '' AND `deletable` = 0 AND `hidden_on` = '' AND `class` = ''
    AND (
        (`object` = 'bx_workspaces_search' AND `title` = '_bx_workspaces_page_block_title_search_form'
            AND `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:8:"get_form";s:6:"params";a:1:{i:0;a:1:{s:6:"object";s:13:"bx_workspaces";}}s:5:"class";s:27:"TemplSearchExtendedServices";}')
    );

UPDATE `sys_menu_items` SET `active_api` = 1
WHERE `module` = 'bx_workspaces' AND `active` = 1
    AND `active_api` = 0 AND `config_api` = '' AND `hidden_on` = ''
    AND (
        (`set_name` = 'bx_workspaces_menu_manage_tools'
            AND (`name`, `link`) IN (('clear-reports', 'javascript:void(0)'), ('manage-cf', 'javascript:void(0)'), ('delete-with-content', 'javascript:void(0)'))) OR
        (`set_name` = 'bx_workspaces_snippet_meta'
            AND (`name`, `link`) IN (('befriend', ''), ('subscribe', ''))) OR
        (`set_name` = 'bx_workspaces_submenu'
            AND (`name`, `link`) IN (('workspaces-home', 'page.php?i=workspaces-home'), ('workspaces-active', 'page.php?i=workspaces-active'), ('workspaces-online', 'page.php?i=workspaces-online'), ('workspaces-manage', 'page.php?i=workspaces-manage'))) OR
        (`set_name` = 'bx_workspaces_view_actions'
            AND (`name`, `link`) IN (('profile-friend-add', 'javascript:void(0)'), ('profile-subscribe-add', 'javascript:void(0)'), ('profile-set-acl-level', 'javascript:void(0)'), ('profile-set-badges', 'javascript:void(0)'), ('profile-actions-more', 'javascript:void(0)'))) OR
        (`set_name` = 'bx_workspaces_view_actions_all'
            AND (`name`, `link`) IN (('profile-friend-add', ''), ('profile-friend-remove', ''), ('profile-subscribe-add', ''), ('profile-subscribe-remove', ''), ('profile-set-acl-level', ''), ('profile-set-badges', ''), ('feature', ''))) OR
        (`set_name` = 'bx_workspaces_view_actions_more'
            AND (`name`, `link`) IN (('edit-workspaces-profile', 'page.php?i=edit-workspaces-profile&id={content_id}'), ('delete-workspaces-profile', 'page.php?i=delete-workspaces-profile&id={content_id}'), ('delete-workspaces-account', 'page.php?i=account-settings-delete&id={account_id}&content=0'))) OR
        (`set_name` = 'bx_workspaces_view_meta'
            AND (`name`, `link`) IN (('membership', ''), ('badges', ''), ('friends', ''), ('subscribers', ''), ('views', ''), ('votes', ''), ('comments', ''))) OR
        (`set_name` = 'bx_workspaces_view_submenu'
            AND (`name`, `link`) IN (('view-workspaces-profile', 'page.php?i=view-workspaces-profile&id={content_id}'), ('workspaces-profile-info', 'page.php?i=workspaces-profile-info&id={content_id}'), ('workspaces-profile-friends', 'page.php?i=workspaces-profile-friends&profile_id={profile_id}'), ('workspaces-profile-subscriptions', 'page.php?i=workspaces-profile-subscriptions&profile_id={profile_id}'))) OR
        (`set_name` = 'sys_add_profile_links'
            AND (`name`, `link`) IN (('create-workspaces-profile', 'page.php?i=create-workspaces-profile'))) OR
        (`set_name` = 'sys_homepage'
            AND (`name`, `link`) IN (('workspaces-home', 'page.php?i=workspaces-home'))) OR
        (`set_name` = 'sys_profile_followings'
            AND (`name`, `link`) IN (('workspaces', 'javascript:void(0)'))) OR
        (`set_name` = 'sys_profile_stats'
            AND (`name`, `link`) IN (('profile-stats-manage-profiles', 'page.php?i=workspaces-manage'), ('profile-stats-favorite-workspaces', 'page.php?i=workspaces-profile-favorites&profile_id={member_id}'), ('profile-stats-relations', 'page.php?i=workspaces-profile-relations&profile_id={member_id}#relations'), ('profile-stats-related-me', 'page.php?i=workspaces-profile-relations&profile_id={member_id}#related-me'))) OR
        (`set_name` = 'sys_site'
            AND (`name`, `link`) IN (('workspaces-home', 'page.php?i=workspaces-home')))
    );
