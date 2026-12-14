-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- The default guest splash (sys_site_splash_code) keeps the page's sides, as the centered layouts of the sign-up and
-- login pages do: 0, 8px and 32px inside the page's 16px (phone, tablet, desktop), instead of 16px, 24px and 48px.
-- Only where a site still has the default code unchanged (its MD5, whatever its line endings: a save in Studio may store
-- them without the carriage returns). A splash an operator edited is left as it is. After the update the MD5 no longer
-- matches, so a second run changes nothing.
UPDATE `sys_options` SET `value` = REPLACE(REPLACE(REPLACE(`value`,
    'padding: 1rem;', 'padding: 1rem 0;'),
    'padding: 1.5rem;', 'padding: 1.5rem 0.5rem;'),
    'padding: 3rem;', 'padding: 3rem 2rem;')
WHERE `name` = 'sys_site_splash_code' AND MD5(REPLACE(`value`, '\r', '')) = 'de8041daefd0e304b7b98ebc60bb7819';
