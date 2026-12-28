-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_modules` SET `title` = 'Microsoft Entra' WHERE `name` = 'bx_azrcon' AND `title` = 'Microsoft Connect';
UPDATE `sys_modules` SET `note` = 'Sign in with Microsoft Entra ID or External ID' WHERE `name` = 'bx_azrcon' AND `note` = 'Azure AD login, join with an Azure AD account';
UPDATE `sys_modules` SET `help_url` = 'https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app' WHERE `name` = 'bx_azrcon' AND `help_url` = '';
