-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Email header: the site name on the right ({site_name}) repeated the site title that {site_logo} shows when there is
-- no image logo. {site_logo_caption} is the site name next to an image logo and nothing otherwise. Only a header that
-- still has the default cell is changed.
UPDATE `sys_options` SET `value` = REPLACE(`value`, 'text-align:right;">{site_name}</td>', 'text-align:right;">{site_logo_caption}</td>') WHERE `name` = 'site_email_html_template_header' AND `value` LIKE '%text-align:right;">{site_name}</td>%';
