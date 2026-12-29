<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseText Base classes for text modules
 * @ingroup     UnaModules
 *
 * @{
 */

class BxBaseModTextAlertsResponse extends BxBaseModGeneralAlertsResponse
{
    public function response($oAlert)
    {
        parent::response($oAlert);

        if ($oAlert->sAction === 'before_file_add' && isset($oAlert->aExtras['file_info']['image_limits'])) {
            $aConfig = &$this->_oModule->_oConfig->CNF;
            if ($oAlert->sUnit === ($aConfig['OBJECT_STORAGE'] ?? '') && isset($aConfig['PARAM_MIN_IMAGE_WIDTH'], $aConfig['PARAM_MIN_IMAGE_HEIGHT'])) {
                $iWidth = (int)getParam($aConfig['PARAM_MIN_IMAGE_WIDTH']);
                $iHeight = (int)getParam($aConfig['PARAM_MIN_IMAGE_HEIGHT']);
                if ($iWidth > 0 || $iHeight > 0)
                    $oAlert->aExtras['file_info']['image_limits'] = ['width' => $iWidth, 'height' => $iHeight];
            }
        }

        if($oAlert->sUnit == 'profile' && $oAlert->sAction == 'delete' && !empty($oAlert->aExtras['delete_with_content']))
            return BxDolService::call($this->MODULE, 'delete_entities_by_author', array($oAlert->iObject));
    }
}

/** @} */
