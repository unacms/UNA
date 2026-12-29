# Optional JPEG optimization

UNA can run [MozJPEG](https://github.com/mozilla/mozjpeg)'s `jpegtran` once on the local JPEG copy after image filters finish. For example, a profile cover still uses the size and crop from its configured transcoder. The extra step reorganizes the JPEG into progressive scans and preserves the metadata remaining after the filters. It adds CPU time when a copy is first generated.

## Enable on a Unix server

Install MozJPEG on each host that generates images. Check the executable with `/opt/mozjpeg/bin/jpegtran -version`. The version should identify MozJPEG. Keep the executable and its parent directories outside the site and writable only by the server administrator. Make sure the web server and cron workers can execute it and that PHP allows process creation.

In `inc/header.inc.php` set the absolute path for this site, without flags or shell syntax. For example, for the installation above use

```php
define('BX_SYSTEM_MOZJPEG', '/opt/mozjpeg/bin/jpegtran');
```

Leave the constant undefined to turn off optimization. No binary is bundled. Enabling or disabling this step leaves existing cached copies and uploads alone.

## Verify with a new upload

Upload a new JPEG profile cover, open its resized copy and check that it displays at the expected size. Compare the generated copy with a second upload of the same photo with the option off. The optimizer may keep the original filtered copy.

UNA skips non-JPEG output and working copies above 16 MiB or 16,777,216 pixels. If the process is unavailable, takes over three seconds or exits unsuccessfully, UNA keeps the filtered image. It accepts a replacement only when it is smaller, has the same JPEG dimensions and ends with a JPEG end marker. Cached responses do not launch a process.
