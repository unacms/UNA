# Cloudinary storage

Cloudinary is optional. New sites start with Local storage. Installing the update keeps the current engine, credentials and files in place.

## Set up a staging site

1. Use a separate Cloudinary product environment for the site. Check its upload size, allowed file types, bandwidth and delivery restrictions. PHP needs cURL.
2. In Studio → Settings → Storage, enter the cloud name, API key and API secret. Select the API region assigned to the account (US, EU or AP). Save the credentials before selecting Cloudinary as the default. The key and secret are excluded from Studio settings exports.
3. Select Cloudinary as the default and save. UNA applies the change to **empty storage objects**. Objects that already hold files stay on their current engine. Changing the default back follows the same rule.
4. Upload a small public image through an empty storage object. Check that the public URL loads the original, including after reloading the page. Check the content type and the browser preview for each file format the site uses.
5. Upload a private file. Confirm that an authorized reader can download it, an unsigned URL cannot open it and the signed link expires. Test a file larger than 10 MB, both changes of visibility, and deletion. Verify the corresponding assets in Cloudinary.

Keep the original credentials available as long as any storage object uses the environment. Changing the cloud name does not copy files. Moving existing files requires a separate migration.

## Delivery

UNA stores originals as [raw assets](https://cloudinary.com/documentation/upload_parameters#uploading_non_media_files_as_raw_files) under `una/<storage object>/public/` or `una/<storage object>/protected/`. Public assets use the CDN. Private assets use authenticated delivery with [temporary download links](https://cloudinary.com/documentation/control_access_to_media). Anyone with a valid link can use it until expiry. Avoid logging signed URLs or putting them in shared page caches. The lifetime comes from the storage object.

Visibility changes use Cloudinary rename with a change of delivery type. Deletion and rename request CDN invalidation. Previously public copies can persist in caches. If a provider request times out, check both locations before retrying. If a database update fails, UNA attempts to restore the previous delivery type. Investigate any `sys_storage_cloudinary` log entry and reconcile the asset with its UNA record.

Uploads use the [Upload API](https://cloudinary.com/documentation/image_upload_api_reference) and send large files in 10 MB chunks. Transfers are synchronous and provider quotas still apply. UNA keeps its configured transcoding and thumbnail generation.
