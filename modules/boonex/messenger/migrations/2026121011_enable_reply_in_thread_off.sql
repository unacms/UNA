-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- "Reply in thread" made a separate conversation for a message's thread. Replies now make the thread
-- (a message's "N replies"), so the item is off; the conversations it made stay in Threads.
UPDATE `sys_menu_items` SET `active` = 0 WHERE `set_name` = 'bx_messenger_jot_menu' AND `name` = 'thread' AND `active` = 1;
