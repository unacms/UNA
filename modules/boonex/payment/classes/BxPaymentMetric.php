<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxPaymentMetric extends BxDolMetric
{
    public function getSamples()
    {
        $oModule = BxDolModule::getInstance($this->_aObject['module']);
        if (!$oModule)
            return [];

        $iToday = strtotime('today');
        $iCount = $oModule->_oDb->getMetricCount($this->_aObject['object'], $iToday, strtotime('tomorrow', $iToday));
        return [['value' => $iCount]];
    }
}
