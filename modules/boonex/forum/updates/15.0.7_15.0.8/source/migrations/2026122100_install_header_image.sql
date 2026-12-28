-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

-- Keep the Edit display and any custom Create layout intact.
SET @bx_forum_stock_fields = (
    SELECT GROUP_CONCAT(`input_name` ORDER BY `order`) = 'title,cat,text,attachments,link,pictures,videos,files,polls,covers'
        AND COUNT(DISTINCT `order`) = 10
    FROM `sys_form_display_inputs`
    WHERE `display_name` = 'bx_forum_entry_add' AND `order` BETWEEN 1 AND 10
);
UPDATE `sys_form_display_inputs` SET `order` = IF(`input_name` = 'covers', 1, `order` + 1)
WHERE `display_name` = 'bx_forum_entry_add' AND `order` BETWEEN 1 AND 10 AND @bx_forum_stock_fields;
