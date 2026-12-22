-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

-- Rotate just the stock range. Preserve Studio order, visibility and edit displays.
SET @bx_posts_stock_fields = (
    SELECT GROUP_CONCAT(`input_name` ORDER BY `order`) = 'title,cat,abstract,text,attachments,link,pictures,videos,sounds,files,polls,covers'
        AND COUNT(DISTINCT `order`) = 12
    FROM `sys_form_display_inputs`
    WHERE `display_name` = 'bx_posts_entry_add' AND `order` BETWEEN 2 AND 13
);
UPDATE `sys_form_display_inputs` SET `order` = IF(`input_name` = 'covers', 2, `order` + 1)
WHERE `display_name` = 'bx_posts_entry_add' AND `order` BETWEEN 2 AND 13 AND @bx_posts_stock_fields;
