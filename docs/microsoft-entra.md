# Microsoft Entra sign-in

Microsoft Entra lets members sign in to UNA with a workforce account or a customer account from an External ID tenant. A site uses one authority at a time. The existing Microsoft Connect module ID, callback and workforce profile links stay in place.

## Configure a site

1. Open Microsoft Entra in Studio. Copy the redirect URI shown there. Register a [web application](https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app) with that exact URI.
2. Grant delegated Microsoft Graph [User.Read](https://learn.microsoft.com/en-us/entra/external-id/customers/reference-user-permissions) for the signed-in member. Enter the application ID, client secret value and directory ID in Studio.
3. For workforce accounts, leave the External ID subdomain empty. Use the directory ID or an authority that matches the account types allowed by your app.
4. For [External ID](https://learn.microsoft.com/en-us/entra/external-id/customers/overview-customers-ciam), enter the directory GUID and the tenant subdomain alone. For example, enter `contoso` for `contoso.ciamlogin.com`. Add the application to a sign-up and sign-in user flow. A new customer profile needs an email address in Graph. UNA does not treat that address as verified.
5. Test in a separate browser session and keep an independent operator login available. Signing out ends the UNA session. A Microsoft browser session can remain active.

## Move an existing Azure B2C site

Leave Azure B2C enabled until members have verified their new sign-in. Its configuration and linked profiles stay in place on upgrade. New sites use Microsoft Entra.

Share the Microsoft Entra link page with existing B2C members. With standard UNA routes it is `m/azrcon/link` relative to the site root. Without rewrites use `modules/?r=azrcon/link`. A member signs in with B2C, chooses their own profile, selects **Link this account to Microsoft Entra**, then chooses their Microsoft account. Test the new sign-in in a separate browser before retiring the old provider.

A matching email alone cannot migrate a B2C link. If either end of the new link is already in use, verify the account ownership before making any changes. Switching tenant settings does not transfer identifiers between directories.
