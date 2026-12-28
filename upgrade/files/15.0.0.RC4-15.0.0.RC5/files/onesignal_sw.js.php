<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Service worker of the OneSignal Web SDK v16, it is registered by `BxDolPushOneSignal.js`.
 * The site can be in a subfolder, the header allows to register the worker for the root scope.
 */

header('Service-Worker-Allowed: /');
header('Content-Type: application/javascript; charset=utf-8');
header('X-Robots-Tag: none');
header('Cache-Control: no-cache');

?>
importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");
<?php

/** @} */
