<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Daily check of the site certificate for the `una_ssl_cert_expiry_timestamp_seconds` metric.
 *
 * It runs only when the site is on https and the metrics endpoint is enabled. It connects to the
 * host of the site's own URL (`BX_DOL_URL_ROOT`), never to an address taken from a request or a user,
 * and stores the expiry time of the certificate it is shown in `sys_ssl_expiry_time`.
 * A failed check is logged and leaves the previous value; it does not fail the cron run.
 *
 * @see BxDolMetricSystem
 */
class BxDolCronMetrics extends BxDolCron
{
    public function processing()
    {
        if(getParam('sys_metrics_enabled') != 'on')
            return;

        $aUrl = parse_url(BX_DOL_URL_ROOT);
        if(empty($aUrl['host']) || strcasecmp((string)($aUrl['scheme'] ?? ''), 'https') != 0)
            return;

        $iTime = static::getCertificateExpiry($aUrl['host'], (int)($aUrl['port'] ?? 443));
        if($iTime > 0)
            setParam('sys_ssl_expiry_time', $iTime);
        else
            bx_log('sys_cron_jobs', 'Metrics: cannot read the certificate of ' . $aUrl['host'], BX_LOG_WARN);
    }

    /**
     * Expiry time of the certificate a TLS server shows.
     * The chain is not verified: an expired or self-signed certificate is what the metric must report.
     * @return integer Unix time, 0 when the certificate cannot be read
     */
    public static function getCertificateExpiry($sHost, $iPort = 443, $iTimeout = 5)
    {
        $rContext = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'SNI_enabled' => true,
            'peer_name' => $sHost,
        ]]);

        $iErrNo = 0;
        $sErrStr = '';
        $rStream = @stream_socket_client('ssl://' . $sHost . ':' . (int)$iPort, $iErrNo, $sErrStr, max(1, (int)$iTimeout), STREAM_CLIENT_CONNECT, $rContext);
        if(!$rStream)
            return 0;

        stream_set_timeout($rStream, max(1, (int)$iTimeout));

        $aParams = stream_context_get_params($rStream);
        fclose($rStream);

        if(empty($aParams['options']['ssl']['peer_certificate']))
            return 0;

        $aCert = openssl_x509_parse($aParams['options']['ssl']['peer_certificate']);

        return !empty($aCert['validTo_time_t']) ? (int)$aCert['validTo_time_t'] : 0;
    }
}

/** @} */
