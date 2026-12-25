<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Services for site monitoring: the Prometheus metrics endpoint.
 * @see BxDolMetrics
 */
class BxBaseServicesObservability extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services
     * @subsection bx_system_general-observability Observability
     * @subsubsection bx_system_general-observability_metrics metrics
     *
     * `GET /observability/metrics` (a `sys_rewrite_rules` route): site metrics in the Prometheus text
     * format. The token is sent as `Authorization: Bearer <token>`, never in the URL.
     * - 404 while the endpoint is off in Studio > Settings > Metrics, or has no token;
     * - 401 with `WWW-Authenticate: Bearer` for a missing or wrong token;
     * - 405 for a method other than GET and HEAD.
     *
     * @see BxBaseServicesObservability::serviceMetrics
     */
    /**
     * @ref bx_system_general-observability_metrics "metrics"
     */
    public function serviceMetrics()
    {
        $sMethod = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');

        $aResponse = $this->getMetricsResponse($sMethod, BxDolMetrics::getAuthorizationHeader());

        // The same page as for an address the site does not have, so a disabled endpoint cannot be found.
        if($aResponse['code'] == 404) {
            BxDolTemplate::getInstance()->displayPageNotFound();
            exit;
        }

        http_response_code($aResponse['code']);
        foreach($aResponse['headers'] as $sName => $sValue)
            header($sName . ': ' . $sValue);

        if($sMethod != 'HEAD')
            echo $aResponse['body'];

        exit;
    }

    /**
     * What to send for a request, without sending it.
     * @return array code, headers (name => value) and body
     */
    public function getMetricsResponse($sMethod, $sAuthorization)
    {
        $oMetrics = BxDolMetrics::getInstance();

        if(!$oMetrics->isEnabled())
            return ['code' => 404, 'headers' => [], 'body' => ''];

        if(!$oMetrics->checkAuthorization($sAuthorization))
            return [
                'code' => 401,
                'headers' => ['WWW-Authenticate' => 'Bearer realm="metrics"', 'Cache-Control' => 'no-store', 'Content-Type' => 'text/plain; charset=utf-8'],
                'body' => "Unauthorized\n"
            ];

        $sMethod = strtoupper((string)$sMethod);
        if(!in_array($sMethod, ['GET', 'HEAD'], true))
            return [
                'code' => 405,
                'headers' => ['Allow' => 'GET, HEAD', 'Cache-Control' => 'no-store', 'Content-Type' => 'text/plain; charset=utf-8'],
                'body' => "Method Not Allowed\n"
            ];

        return [
            'code' => 200,
            'headers' => ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8', 'Cache-Control' => 'no-store'],
            'body' => $oMetrics->render()
        ];
    }

    /**
     * Choices for the `sys_metrics_active` option: the metrics of the system and of enabled modules.
     */
    public function serviceGetOptionsMetrics()
    {
        return BxDolMetrics::getInstance()->getOptions();
    }
}

/** @} */
