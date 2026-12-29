<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    GoogleTagMan Google Tag Manager
 * @ingroup     UnaModules
 *
 * @{
 */

class BxGoogleTagManDb extends BxDolModuleDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getRegistrationBlockId()
    {
        return (int)$this->getOne("SELECT `b`.`id` FROM `sys_pages_blocks` AS `b`
            INNER JOIN `sys_objects_page` AS `p` ON `p`.`object` = `b`.`object`
            INNER JOIN `sys_pages_layouts` AS `l` ON `l`.`id` = `p`.`layout_id`
            WHERE `b`.`object` = 'sys_account_profile_switcher' AND `b`.`module` = 'bx_googletagman'
              AND `b`.`type` = 'service' AND `b`.`active` = 1 AND `b`.`cell_id` BETWEEN 1 AND `l`.`cells_number`
              AND `b`.`content` = :content LIMIT 1", [
                'content' => serialize(['module' => 'bx_googletagman', 'method' => 'tracking_code_register']),
            ]);
    }
}

/** @} */
