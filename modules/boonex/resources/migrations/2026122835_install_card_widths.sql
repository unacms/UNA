-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Only opt in the stock, uncropped gallery resize.
UPDATE `sys_transcoder_filters`
SET `filter_params` = 'a:2:{s:1:"w";s:3:"500";s:11:"card_widths";a:3:{i:0;i:360;i:1;i:640;i:2;i:960;}}'
WHERE `transcoder_object` = 'bx_resources_gallery' AND `filter` = 'Resize' AND `order` = 0
  AND `filter_params` = 'a:1:{s:1:"w";s:3:"500";}';
