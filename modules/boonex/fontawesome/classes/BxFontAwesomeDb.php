<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    FontAwesome Font Awesome Pro integration
 * @ingroup     UnaModules
 *
 * @{
 */

class BxFontAwesomeDb extends BxDolModuleDb
{
    public const CSS_PRELOADER_PREFIX = 'modules/boonex/fontawesome/template/css/|';

    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    function getActiveFont()
    {
        $sPrefix = self::CSS_PRELOADER_PREFIX;
        $sContent = $this->getOne(
            "SELECT `content` FROM `sys_preloader` WHERE `module` = 'bx_fontawesome' AND `type` = 'css_system' AND `active` = 1 AND `content` IN (:light, :duotone, :all) LIMIT 1",
            array(
                'light' => $sPrefix . 'fonts-light.css',
                'duotone' => $sPrefix . 'fonts-duotone.css',
                'all' => $sPrefix . 'fonts-all.css',
            )
        );
        if (!$sContent)
            return false;

        return bx_ltrim_str($sContent, $sPrefix);
    }

    function switchFont($sFont)
    {
        $sPrefix = self::CSS_PRELOADER_PREFIX;
        $this->query("UPDATE `sys_preloader` SET `active` = :active WHERE `module` = 'bx_fontawesome' AND `type` = 'css_system' AND `content` = :content", array('active' => 'light' == $sFont ? 1 : 0, 'content' => $sPrefix . 'fonts-light.css'));
        $this->query("UPDATE `sys_preloader` SET `active` = :active WHERE `module` = 'bx_fontawesome' AND `type` = 'css_system' AND `content` = :content", array('active' => 'duotone' == $sFont ? 1 : 0, 'content' => $sPrefix . 'fonts-duotone.css'));
        $this->query("UPDATE `sys_preloader` SET `active` = :active WHERE `module` = 'bx_fontawesome' AND `type` = 'css_system' AND `content` = :content", array('active' => 'default' == $sFont ? 1 : 0, 'content' => $sPrefix . 'fonts-all.css'));
    }
}

/** @} */
