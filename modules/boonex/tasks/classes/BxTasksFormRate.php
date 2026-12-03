<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

class BxTasksFormRate extends BxTemplFormView
{
    protected $_sModule;
    protected $_oModule;

    protected $_iContextPid;

    public function __construct($aInfo, $oTemplate = false)
    {
        $this->_sModule = 'bx_tasks';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($aInfo, $oTemplate);
    }

    public function setContextPid($iContextPid)
    {
        $this->_iContextPid = (int)$iContextPid;
    }

    protected function genCustomInputProfileId ($aInput)
    {
        if($this->_bIsApi) {
            $aInput['ajax_get_suggestions'] = $this->_sModule . '/get_initial_members&params[]=' . $this->_iContextPid . '&params[]=';

            $aInput['value_data'] = [];
            if(!empty($aInput['value'])) {
                $aProfileIds = $aInput['value'];
                if(!is_array($aProfileIds))
                    $aProfileIds = [$aProfileIds];

                foreach($aProfileIds as $iProfileId)
                    $aInput['value_data'][] = BxDolProfile::getData($iProfileId);
            }
        }
        else
            $aInput['ajax_get_suggestions'] = BX_DOL_URL_ROOT . "modules/?r=" . $this->_oModule->_oConfig->getUri() . "/ajax_get_initial_members/" . $this->_iContextPid;

        $aInput['custom']['only_once'] = 1;
        return $this->genCustomInputUsernamesSuggestions($aInput);
    }
}

/** @} */
