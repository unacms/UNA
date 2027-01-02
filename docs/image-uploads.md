# Optimizing new image uploads

Use this only on storage objects where a smaller image may replace the uploaded original. Leave it off for archives and for content where exact pixels, filenames or embedded metadata matter. Turning it off only affects future uploads.

## Configure a destination

In the module's storage registration, add `image_upload` to the existing PHP array serialized in `sys_objects_storage.params`. Keep the other keys, including `fields`. For example, a cover uploader could use the following policy while the attachment uploader keeps its originals.

```php
$aParams['image_upload'] = [
    'max_side' => 2048,
    'quality' => 85,
    'webp' => true,
    'preserve_metadata' => true,
];
```

The policy belongs to the storage object. All upload controls that write to the same destination share it. Use a separate destination when two controls require different limits. For an existing site, apply the module's registration change through its migration and clear the database cache. Core does not enable this policy for any destination.

- `max_side` sets the longest edge in pixels. Zero or omitted keeps the dimensions. Resizing preserves aspect ratio and never enlarges a photo.
- `webp` defaults to false. To enable it, install cwebp on the server and define `BX_SYSTEM_CWEBP` in the local configuration with its absolute executable path. PHP must allow `proc_open`. The destination must allow WebP and recognize its MIME type. Conversion changes the extension to `.webp`.
- `quality` is a 1–100 encoder setting, default 85. PNG stays lossless when resized without conversion.
- `preserve_metadata` defaults to true. cwebp requests EXIF, ICC and XMP. Imagick keeps supported profiles when resizing. Embedded data can include precise location. When false, the encoder can discard metadata and GD can handle resizing. Photos that need EXIF rotation bypass this mode. **This is not a privacy filter.** The original can still be stored.

## Limits and fallback

The normal extension, upload size and quota checks run on the incoming file. Form and XHR uploads, including multipart API uploads, then use the same processing step. Imports by URL, path or storage ID and existing files stay unchanged. Additional fields, storage events and byte accounting use the selected output.

Only matching JPEG and static PNG files up to 32 MiB and 25 megapixels are candidates. CMYK JPEGs and PNGs with animation markers or unusually long headers bypass processing. A WebP attempt that cannot produce a smaller valid file can fall back to a same-format resize when a size limit applies. That requires Imagick with profile preservation or GD when profiles may be discarded. The original stays intact when no candidate qualifies. This makes the dimensions a best-effort target. Use admission checks for mandatory restrictions.
