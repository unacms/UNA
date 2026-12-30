<?php defined('BX_DOL') or defined('BX_DOL_INSTALL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolLogsStorageFolder extends BxDolFactory implements iBxDolSingleton
{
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
    public static function getInstance()
    {
        if(!isset($GLOBALS['bxDolClasses'][__CLASS__]))
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolLogsStorageFolder();

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    /**
     * Write to log 
     * @param $oObject logs object 
     * @param $mixed string or array to log
     * @return true on success or false on error
     */
    public function add($oObject, $mixed, $iLevel)
    {
        if (!$mixed)
            return true;

        $sFile = BX_DIRECTORY_PATH_LOGS . $oObject->getObjectName() . '.log';

        $s = $this->formatLogString($oObject, $mixed, false, $iLevel);

        $bNewFile = !file_exists($sFile);
        $bRet = file_put_contents($sFile, $s, FILE_APPEND) ? true : false;
        if ($bNewFile && $bRet)
            chmod($sFile, BX_DOL_FILE_RIGHTS);
        return $bRet;
    }

    protected function formatLogString($oObject, $mixed, $bIncludeObjectName = false, $iLevel = BX_LOG_DEBUG)
    {
        $aLevelNames = BxDolLogs::getLevel2NameMap();

        $s = date('M d H:i:s');

        $s .= " [" . $aLevelNames[$iLevel] . "]";

        if ($bIncludeObjectName)
            $s .= ' ' . $oObject->getObjectName();

        if (!function_exists('bx_get_logged_profile_id'))
            require_once(BX_DIRECTORY_PATH_INC . "profiles.inc.php");

        $s .= ' [' . (int)bx_get_logged_profile_id() . '] ';

        if (!empty($_SERVER['REQUEST_URI']))
            $s .= $_SERVER['REQUEST_URI'];
        elseif (defined('BX_DOL_CRON_EXECUTE'))
            $s .= 'CRON';
        else
            $s .= 'EMPTY';

        $s .= ' ' . trim(is_array($mixed) ? print_r($mixed, true) : $mixed);

        $s .= "\n";

        return $s;
    }

    /**
     * Metadata only. Never return the profile, request URI, message or continuation lines.
     * Read a bounded tail even if a single entry is very large. A partial record at either
     * edge is ignored. A log may rotate between checking it and opening it.
     */
    public function getRecentHeaders($sObject)
    {
        if (!is_string($sObject) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $sObject))
            return [];

        $sFile = BX_DIRECTORY_PATH_LOGS . $sObject . '.log';
        if (is_link($sFile) || !is_file($sFile) || !($rFile = @fopen($sFile, 'rb')))
            return [];

        try {
            $aStat = fstat($rFile);
            if (!$aStat || !$aStat['size'])
                return [];

            $iLimit = 65536;
            $iOffset = max(0, $aStat['size'] - $iLimit);
            if (fseek($rFile, $iOffset) !== 0)
                return [];

            $sTail = fread($rFile, $iLimit);
        } finally {
            fclose($rFile);
        }

        if (empty($sTail))
            return [];

        $aLines = explode("\n", $sTail);
        array_pop($aLines);
        if ($iOffset)
            array_shift($aLines);

        $aHeaders = [];
        $aLevels = BxDolLogs::getLevel2NameMap();
        while ($aLines && count($aHeaders) < 20) {
            if (!preg_match('/^([A-Z][a-z]{2} [0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}) \[([A-Z]+)\] \[[0-9]+\] /', array_pop($aLines), $aMatch))
                continue;

            if (in_array($aMatch[2], $aLevels, true))
                $aHeaders[] = ['time' => $aMatch[1], 'level' => $aMatch[2]];
        }
        return $aHeaders;
    }

    /**
     * Get logs
     * @param $oObject logs object
     * @param $iLines number of lines from the tail
     * @param $sFilter filter lines which include this phrase
     * @return array of strings
     */
    public function get($oObject, $iLines, $sFilter = false)
    {
        $sFile = BX_DIRECTORY_PATH_LOGS . $oObject->getObjectName() . '.log';
        $iSize = filesize($sFile);
        if (!($fd = fopen($sFile, 'r+')))
            return false;
        $iPos = $iSize;
        $n = 0;
        while ($n < $iLines+1 && $iPos > 0) {
            if (-1 == fseek($fd, $iPos))
                break;
            if (false === ($s = fread($fd, 1)))
                break;
            if ($s === "\n")
                ++$n;
            $iPos--;
        }
        $a = array();
        for ($i = 0; $i < $iLines; $i++) {
            if (false === ($s = fgets($fd)))
                break;
            if (!$sFilter || false !== stripos($s, $sFilter))
                array_push($a, $s);
        }
        fclose($fd);
        return $a;
    }

    /**
     * Check if filtering supported in `get` method
     */
    public function isFilterAvail()
    {
        return true;
    }

    /**
     * Check if `get` method available
     */
    public function isGetAvail()
    {
        return true;
    }
}

/** @} */
