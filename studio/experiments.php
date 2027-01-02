<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

require_once './../inc/header.inc.php';
require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';
require_once BX_DOL_DIR_STUDIO_INC . 'utils.inc.php';

bx_require_authentication(true);

$oPage = new BxDolStudioExperiments();
BxDolStudioTemplate::getInstance()->displayPage($oPage);
