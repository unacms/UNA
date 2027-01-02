<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    ElasticSearch ElasticSearch
 * @ingroup     UnaModules
 *
 * @{
 */

class BxElsInstaller extends BxDolStudioInstaller
{
    function __construct($aConfig)
    {
        parent::__construct($aConfig);

        $this->_aActions = array_merge($this->_aActions, array(
        	'process_content_alerts' => array(
				'title' => 'Process content alerts',
            ),
        ));
    }

    public function actionProcessContentAlerts($sOperation)
    {
        if($sOperation != 'enable')
            return BX_DOL_STUDIO_INSTALLER_SUCCESS;

        $oModule = BxDolModule::getInstance($this->_aConfig['name']);
        if(!$oModule || $oModule->_oDb->registerContentAlerts() === false)
            return BX_DOL_STUDIO_INSTALLER_FAILED;

        BxDolAlerts::cacheInvalidate();
        return BX_DOL_STUDIO_INSTALLER_SUCCESS;
    }
}

/** @} */
