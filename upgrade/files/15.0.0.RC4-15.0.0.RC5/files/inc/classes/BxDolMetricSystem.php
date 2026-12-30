<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Metrics of the system module: users, cron and the site certificate.
 */
class BxDolMetricSystem extends BxDolMetric
{
    public function getSamples()
    {
        $oQuery = BxDolMetricsQuery::getInstance();

        switch($this->_aObject['object']) {
            case 'una_users':
                return [['value' => $oQuery->getAccountsCount()]];

            case 'una_users_new_today':
                return [['value' => $oQuery->getAccountsCountSince(strtotime('today'))]];

            case 'una_users_online':
                return [['value' => $oQuery->getOnlineCount()]];

            case 'una_cron_last_success_timestamp_seconds':
                return $this->_getTimestamp('sys_cron_success_time');

            case 'una_ssl_cert_expiry_timestamp_seconds':
                return $this->_getTimestamp('sys_ssl_expiry_time');
        }

        return [];
    }

    /**
     * A time stored in an option. 0 means it was never set, so the metric is left out.
     */
    protected function _getTimestamp($sOption)
    {
        $iTime = (int)getParam($sOption);

        return $iTime > 0 ? [['value' => $iTime]] : [];
    }
}

/** @} */
