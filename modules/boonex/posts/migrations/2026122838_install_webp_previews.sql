-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Match the entire original resize configuration, including the crop and dimensions.
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:3:"300";s:1:"h";s:3:"300";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'bx_posts_miniature_photos' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:3:"300";s:1:"h";s:3:"300";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'bx_posts_gallery_photos' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'bx_posts_gallery_files' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
