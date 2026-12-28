-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Match the entire original resize configuration, including the crop and dimensions.
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:3:{s:1:"w";s:3:"120";s:1:"h";s:2:"45";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'sys_cover_preview' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:3:{s:1:"w";s:3:"120";s:1:"h";s:2:"45";s:10:"force_type";s:3:"jpg";}';
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:3:"128";s:1:"h";s:3:"128";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'sys_builder_page_preview' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:3:"128";s:1:"h";s:3:"128";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:3:"100";s:1:"h";s:3:"100";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'sys_cmts_images_preview' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:3:"100";s:1:"h";s:3:"100";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:4:{s:1:"w";s:2:"52";s:1:"h";s:2:"52";s:13:"square_resize";s:1:"1";s:10:"force_type";s:4:"webp";}'
WHERE `transcoder_object` = 'sys_wiki_images_preview' AND `filter` = 'Resize' AND `order` = 0
  AND BINARY `filter_params` = 'a:4:{s:1:"w";s:2:"52";s:1:"h";s:2:"52";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}';
