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

## Optional audio and video conversion

Storage and conversion have separate controls. To use Cloudinary for conversion while keeping files on Local or S3, configure the Cloudinary credentials and region in Studio → Settings → Storage. Leave the default storage engine as it is. Enable **Send public audio and video files to Cloudinary for conversion** only after reviewing provider charges and the site's privacy policy. This checkbox starts off on both new and upgraded sites.

The setting applies when UNA processes a single standard MP3, MP4 or WebM filter. **Public refers to the original file's UNA storage flag.** A file with a public storage URL can appear in content with a more restrictive audience. Keep the setting off if storage visibility alone does not authorize sharing with a processor.

A private original, private output, custom encoder, custom FFmpeg option, multi-filter conversion, poster, folder source or remote queue worker uses the local encoder. Keep FFmpeg installed. Changing the setting affects subsequent conversions and does not regenerate existing files.

UNA sends the source once per eligible output. A 480p and a 720p copy can therefore incur two transfers and two conversions. The worker requests an [incoming transformation](https://cloudinary.com/documentation/eager_and_incoming_transformations) on a temporary authenticated asset. It uses the filter's dimensions and [bitrate settings](https://cloudinary.com/documentation/transformation_reference#br_bitrate), downloads the result to a separate file and checks the media type and byte count before replacing the working copy. The usual UNA queue stores the result.

If the conversion fails, UNA runs the local filter on the original working copy. The worker requests removal of the temporary asset even on a failed transfer. If removal fails, use the asset ID in the transcoder log to check the provider. After a worker interruption, check for remaining assets under `una/transcode/` before retrying.

For staging, check a public video with two resolutions and an audio upload. Verify playback, provider usage and removal of temporary assets. Confirm a private upload produces no provider request. Disable the setting to return all new conversion work to the local encoder.
