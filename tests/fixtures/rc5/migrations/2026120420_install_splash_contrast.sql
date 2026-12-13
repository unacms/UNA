-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- The default guest splash moves its text a step with Increase contrast, as the rest of the site and the apps do.
-- Only a splash that is still the previous default changes.
UPDATE `sys_options` SET `value` = REPLACE(`value`,
    '    .bx-landing-art {', CONCAT('    /* Increase contrast (the Accessibility setting, else the system setting) moves the text a step, as on the rest\n       of the site and in the apps. */\n    [data-contrast="more"] .bx-landing {\n        --bx-landing-text: #27272a;\n        --bx-landing-accent-fg: #1e40af;\n    }\n    [data-contrast="more"]:is(.dark, [data-theme="dark"]) .bx-landing {\n        --bx-landing-title: #ffffff;\n        --bx-landing-text: #e4e4e7;\n        --bx-landing-accent-fg: #bfdbfe;\n    }\n    @media (prefers-contrast: more) {\n        :root:not([data-contrast="less"]) .bx-landing {\n            --bx-landing-text: #27272a;\n            --bx-landing-accent-fg: #1e40af;\n        }\n        :root:not([data-contrast="less"]):is(.dark, [data-theme="dark"]) .bx-landing {\n            --bx-landing-title: #ffffff;\n            --bx-landing-text: #e4e4e7;\n            --bx-landing-accent-fg: #bfdbfe;\n        }\n    }\n', '    .bx-landing-art {'))
WHERE `name` = 'sys_site_splash_code' AND MD5(REPLACE(`value`, '\r', '')) = '908e95be1dcbbfc94fb805b2ad7f9f33';
