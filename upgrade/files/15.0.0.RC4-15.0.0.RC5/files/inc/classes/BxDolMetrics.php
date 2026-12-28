<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Site metrics in the Prometheus text format, served at `/observability/metrics`.
 *
 * - The endpoint is on when `sys_metrics_enabled` is checked and `sys_metrics_token` is not empty;
 *   a request must send the token as `Authorization: Bearer <token>`.
 * - The metrics come from the `sys_objects_metrics` table. Those listed in the `sys_metrics_active`
 *   option are served. A module adds its own in `enable.sql`.
 * - The text is cached for `sys_metrics_cache_time` seconds.
 *
 * @see BxDolMetric, BxTemplServicesObservability
 */
class BxDolMetrics extends BxDol implements iBxDolSingleton
{
    const CACHE_KEY = 'sys_metrics_';

    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error ('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();
    }

    /**
     * Prevent cloning the instance
     */
    public function __clone()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error('Clone is not allowed for the class: ' . get_class($this), E_USER_ERROR);
    }

    /**
     * Get singleton instance of the class
     */
    static function getInstance()
    {
        if(!isset($GLOBALS['bxDolClasses'][__CLASS__]))
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolMetrics();

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    /**
     * The endpoint is on when it is enabled and has a token.
     */
    public function isEnabled()
    {
        return getParam('sys_metrics_enabled') == 'on' && trim((string)getParam('sys_metrics_token')) !== '';
    }

    public function getEndpointUrl()
    {
        return BX_DOL_URL_ROOT . 'observability/metrics';
    }

    /**
     * The token, made when there is none yet. It is plain text, so an admin can copy it.
     */
    public function ensureToken()
    {
        $sToken = trim((string)getParam('sys_metrics_token'));
        if($sToken === '') {
            $sToken = bin2hex(random_bytes(16));
            setParam('sys_metrics_token', $sToken);
        }

        return $sToken;
    }

    /**
     * Whether the Authorization header carries the site's token.
     */
    public function checkAuthorization($sHeader)
    {
        $sToken = trim((string)getParam('sys_metrics_token'));
        $sGiven = self::parseBearer($sHeader);

        return $sToken !== '' && $sGiven !== '' && hash_equals($sToken, $sGiven);
    }

    /**
     * The token from an `Authorization: Bearer <token>` header, or an empty string.
     */
    public static function parseBearer($sHeader)
    {
        return preg_match('/^\s*Bearer\s+(\S+)\s*$/i', (string)$sHeader, $aMatches) ? $aMatches[1] : '';
    }

    /**
     * The Authorization header of the current request. Apache can pass it as a redirect variable
     * or leave it out of $_SERVER.
     */
    public static function getAuthorizationHeader()
    {
        foreach(['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $sKey)
            if(!empty($_SERVER[$sKey]))
                return (string)$_SERVER[$sKey];

        if(function_exists('getallheaders'))
            foreach((array)getallheaders() as $sName => $sValue)
                if(strcasecmp($sName, 'Authorization') === 0)
                    return (string)$sValue;

        return '';
    }

    /**
     * Names of the metrics selected in Studio.
     */
    public function getSelected()
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)getParam('sys_metrics_active'))), 'strlen'));
    }

    /**
     * Metric objects a module can offer: the system's and those of enabled modules.
     * @return array object name => object row
     */
    public function getAvailableObjects()
    {
        $aResult = [];
        foreach(BxDolMetricsQuery::getInstance()->getObjects() as $aObject) {
            if($aObject['module'] != 'system' && !BxDolModuleQuery::getInstance()->isEnabledByName($aObject['module']))
                continue;

            $aResult[$aObject['object']] = $aObject;
        }

        return $aResult;
    }

    /**
     * Choices for the `sys_metrics_active` option.
     * @return array object name => title
     */
    public function getOptions()
    {
        $aResult = [];
        foreach($this->getAvailableObjects() as $sName => $aObject)
            $aResult[$sName] = _t($aObject['title']);

        return $aResult;
    }

    /**
     * The metrics text, from the cache while it is fresh.
     */
    public function render()
    {
        $aSelected = $this->getSelected();
        $iTtl = max(0, (int)getParam('sys_metrics_cache_time'));

        $oCache = null;
        $sKey = '';
        if($iTtl > 0) {
            $oCache = BxDolDb::getInstance()->getDbCacheObject();
            $sKey = $this->getCacheKey($aSelected);

            $sCached = $oCache->getData($sKey, $iTtl);
            if(is_string($sCached) && $sCached !== '')
                return $sCached;
        }

        $sText = $this->build($aSelected);

        if($oCache)
            $oCache->setData($sKey, $sText, $iTtl);

        return $sText;
    }

    /**
     * Cache key of the text for a list of selected metrics.
     */
    public function getCacheKey($aSelected)
    {
        return BxDolDb::getInstance()->genDbCacheKey(self::CACHE_KEY . md5(implode(',', $aSelected)));
    }

    /**
     * Collect and format the selected metrics, without the cache.
     */
    public function build($aSelected)
    {
        $sText = self::formatMetric('una_up', 'Whether the site answers metrics requests.', 'gauge', [['value' => 1]]);
        $sText .= self::formatMetric('una_build_info', 'Version of UNA.', 'gauge', [['labels' => ['version' => bx_get_ver()], 'value' => 1]]);

        $aObjects = $this->getAvailableObjects();
        foreach($aSelected as $sName) {
            if(!isset($aObjects[$sName]))
                continue;

            $aSamples = $this->getSamples($aObjects[$sName]);
            if(empty($aSamples))
                continue;

            $sText .= self::formatMetric($sName, $aObjects[$sName]['help'], $aObjects[$sName]['type'], $aSamples);
        }

        return $sText;
    }

    protected function getSamples($aObject)
    {
        $sClass = $aObject['class_name'];
        if(!empty($aObject['class_file'])) {
            $sFile = BX_DIRECTORY_PATH_ROOT . $aObject['class_file'];
            if(!file_exists($sFile))
                return [];

            require_once($sFile);
        }

        // A system class is autoloaded, and the autoloader dies on a class it has no file for: a row of
        // the registry naming a class that is gone must only drop its own metric.
        if(!class_exists($sClass, false) && (!is_file(BX_DIRECTORY_PATH_CLASSES . $sClass . '.php') || !class_exists($sClass)))
            return [];

        $oMetric = new $sClass($aObject);

        return $oMetric->getSamples();
    }

    /**
     * One metric in the Prometheus text format: HELP and TYPE lines, then a line per sample.
     * A sample with a null value is NaN. A name that is not valid is left out.
     */
    public static function formatMetric($sName, $sHelp, $sType, $aSamples)
    {
        if(!preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:]*$/', (string)$sName))
            return '';

        $sType = $sType == 'counter' ? 'counter' : 'gauge';

        $sText = '# HELP ' . $sName . ' ' . self::escapeHelp($sHelp) . "\n";
        $sText .= '# TYPE ' . $sName . ' ' . $sType . "\n";

        foreach($aSamples as $aSample) {
            $sLabels = '';
            if(!empty($aSample['labels']) && is_array($aSample['labels'])) {
                $aLabels = [];
                foreach($aSample['labels'] as $sLabel => $sValue)
                    if(preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string)$sLabel))
                        $aLabels[] = $sLabel . '="' . self::escapeLabelValue($sValue) . '"';

                if($aLabels)
                    $sLabels = '{' . implode(',', $aLabels) . '}';
            }

            $sText .= $sName . $sLabels . ' ' . self::formatValue($aSample['value'] ?? null) . "\n";
        }

        return $sText;
    }

    public static function formatValue($mixedValue)
    {
        if($mixedValue === null || !is_numeric($mixedValue) || is_nan((float)$mixedValue))
            return 'NaN';

        $fValue = (float)$mixedValue;
        if(is_infinite($fValue))
            return $fValue > 0 ? '+Inf' : '-Inf';

        if(floor($fValue) == $fValue && abs($fValue) < 1e15)
            return (string)(int)$fValue;

        return sprintf('%.10g', $fValue);
    }

    /**
     * A label value is quoted: backslash, double quote and line feed are escaped.
     */
    public static function escapeLabelValue($sValue)
    {
        return str_replace(['\\', '"', "\r\n", "\n", "\r"], ['\\\\', '\\"', '\\n', '\\n', '\\n'], (string)$sValue);
    }

    /**
     * HELP text is one line: backslash and line feed are escaped.
     */
    public static function escapeHelp($sHelp)
    {
        return str_replace(['\\', "\r\n", "\n", "\r"], ['\\\\', '\\n', '\\n', '\\n'], (string)$sHelp);
    }
}

/** @} */
