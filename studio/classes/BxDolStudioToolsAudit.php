<?php defined('BX_DOL') or defined('BX_DOL_INSTALL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

define('BX_DOL_AUDIT_FAIL', 'fail');
define('BX_DOL_AUDIT_WARN', 'warn');
define('BX_DOL_AUDIT_UNDEF', 'undef');
define('BX_DOL_AUDIT_OK', 'ok');

class BxDolStudioToolsAudit extends BxDol
{
    protected $aType2ClassCSS;
    protected $aType2Title;

    protected $sMinPhpVer;
    protected $sLatestPhpVersion = null;
    protected $aPhpSettings;
    protected $iPhpErrorReporting;

    protected $sMinMysqlVer;
    protected $sMinMariaDbVer;
    protected $aMysqlOptimizationSettings;

    protected $aOptimizationSettings;

    protected $aRequiredApacheModules;
    protected $_sAuditStaticAsset;

    function __construct()
    {
        parent::__construct();

        $this->aType2ClassCSS = array (
            BX_DOL_AUDIT_FAIL => 'fail',
            BX_DOL_AUDIT_WARN => 'warn',
            BX_DOL_AUDIT_UNDEF => 'undef',
            BX_DOL_AUDIT_OK => 'ok',
        );

        $this->aType2Title = array (
            BX_DOL_AUDIT_FAIL => _t('_sys_audit_title_fail'),
            BX_DOL_AUDIT_WARN => _t('_sys_audit_title_warn'),
            BX_DOL_AUDIT_UNDEF => _t('_sys_audit_title_undef'),
            BX_DOL_AUDIT_OK => _t('_sys_audit_title_ok'),
        );

        // the requirements in AGENTS.md
        $this->sMinPhpVer = '8.3.0';
        $this->aPhpSettings = array (
            'allow_url_fopen' => array('op' => '=', 'val' => true, 'type' => 'bool'),
            'allow_url_include' => array('op' => '=', 'val' => false, 'type' => 'bool'),
            'memory_limit' => array('op' => '>=', 'val' => 128*1024*1024, 'type' => 'bytes', 'unlimited' => -1),
            'post_max_size' => array('op' => '>=', 'val' => 2*1024*1024, 'type' => 'bytes', 'warn' => 1),
            'upload_max_filesize' => array('op' => '>=', 'val' => 2*1024*1024, 'type' => 'bytes', 'warn' => 1),
            'disable_functions' => array('op' => 'without', 'val' => 'shell_exec,eval,assert,phpinfo,getenv,ini_set,fsockopen,chmod,parse_ini_file,readfile,escapeshellcmd,fput,popen'),
            'php module: pdo_mysql' => array('op' => 'module', 'val' => 'pdo_mysql'),
            'php module: curl' => array('op' => 'module', 'val' => 'curl'),
            'php module: gd' => array('op' => 'module', 'val' => 'gd'),
            'php module: mbstring' => array('op' => 'module', 'val' => 'mbstring'),
            'php module: json' => array('op' => 'module', 'val' => 'json'),
            'php module: fileinfo' => array('op' => 'module', 'val' => 'fileinfo'),
            'php module: zip' => array('op' => 'module', 'val' => 'zip'),
            'php module: openssl' => array('op' => 'module', 'val' => 'openssl'),
            'php module: exif' => array('op' => 'module', 'val' => 'exif'),
        );

        $this->sMinMysqlVer = '5.7.8';
        $this->sMinMariaDbVer = '10.2.3';
        $this->aMysqlOptimizationSettings = array (
            'key_buffer_size' => array('op' => '>=', 'val' => 128*1024, 'type' => 'bytes'),
            'max_heap_table_size' => array('op' => '>=', 'val' => 16*1024*1024, 'type' => 'bytes'),
            'tmp_table_size' => array('op' => '>=', 'val' => 16*1024*1024, 'type' => 'bytes'),
            'thread_cache_size' => array('op' => '>', 'val' => 0),
        );

        $this->aOptimizationSettings = array (
            'DB cache' => array('enabled' => 'sys_db_cache_enable', 'cache_engine' => 'sys_db_cache_engine', 'check_accel' => true),
            'Pages cache' => array('enabled' => 'sys_page_cache_enable', 'cache_engine' => 'sys_page_cache_engine', 'check_accel' => true),
            'Page blocks cache' => array('enabled' => 'sys_pb_cache_enable', 'cache_engine' => 'sys_pb_cache_engine', 'check_accel' => true),
            'Templates Cache' => array('enabled' => 'sys_template_cache_enable', 'cache_engine' => 'sys_template_cache_engine', 'check_accel' => true),
            'CSS files cache' => array('enabled' => 'sys_template_cache_css_enable', 'cache_engine' => '', 'check_accel' => false),
            'JS files cache' => array('enabled' => 'sys_template_cache_js_enable', 'cache_engine' => '', 'check_accel' => false),
            'Compression for CSS/JS cache' => array('enabled' => 'sys_template_cache_compress_enable', 'cache_engine' => '', 'check_accel' => false),
        );

        $this->aRequiredApacheModules = array (
            'rewrite_module' => 'mod_rewrite',
        );
    }

    /**
     * The links in the report (send a test email, phpinfo) come back to the page that shows it with ?action=...: answer
     * them here and stop, so the page rendering them calls this before it renders anything.
     */
    public function processRequest()
    {
        if (isset($_GET['action'])) {
            $sOutput = null;
            switch ($_GET['action']) {
                case 'audit_send_test_email':
                    $sOutput = $this->sendTestEmail();
                    break;
                case 'phpinfo':
                    ob_start();
                    phpinfo();
                    $sOutput = ob_get_clean();
                    break;
                case 'phpinfo_popup':
                    $sUrlSelf = bx_js_string($_SERVER['PHP_SELF'], BX_ESCAPE_STR_APOS);
                    $sUrlSelf = bx_append_url_params($sUrlSelf, array('action' => 'phpinfo'));
                    $sOutput = '<iframe width="640" height="480" src="' . $sUrlSelf . '"></iframe>';
                    break;
            }
            if ($sOutput) {
                header('Content-type: text/html; charset=utf-8');
                echo $sOutput;
                exit;
            }
        }
    }

    public function generate()
    {
        ob_start();

        $this->setErrorReporting();

        $this->generateStyles();
        $this->generateJs();

        $this->requirements();

        if (!defined('BX_DOL_INSTALL'))
            $this->siteSetup();

        $this->optimization();

        $this->manualCheck();

        $this->restoreErrorReporting();

        return ob_get_clean();
    }

    public function generateStyles($bReturn = false)
    {
    	ob_start();
        ?>
<style>
    .ok {
        color:green;
    }
    .fail {
        color:red;
    }
    .warn {
        color:orange;
    }
    .undef {
        color:gray;
    }
</style>
        <?php
        $sStyles = ob_get_clean();

        if($bReturn)
			return $sStyles;

		echo $sStyles;
    }

    public function generateJs()
    {
        $sUrlSelf = bx_js_string($_SERVER['PHP_SELF'], BX_ESCAPE_STR_APOS);
        ?>
        <script language="javascript">
            function bx_sys_adm_audit_test_email()
            {
            	bx_prompt('<?php echo _t('_Email'); ?>', '<?php echo class_exists('BxDolDb') && BxDolDb::getInstance() ? BxDolDb::getInstance()->getParam('site_email') : ''; ?>', function(oPopup) {
        			var sEmail = oPopup.getValue();
                    if (null == sEmail || ('string' == (typeof sEmail) && !sEmail.length))
                        return;

                    $('#bx-sys-adm-audit-test-email').html('Sending...');
                    $.post('<?php echo bx_append_url_params($sUrlSelf, array('action' => 'audit_send_test_email')); ?>&email=' + sEmail, function(data) {
                        $('#bx-sys-adm-audit-test-email').html(data);
                    });
				});

            	return false;
            }

            function bx_sys_adm_audit_phpinfo()
            {
                $(window).dolPopupAjax({url: '<?php echo bx_append_url_params($sUrlSelf, array('action' => 'phpinfo_popup')); ?>'});
            }
        </script>
        <?php
    }

    /**
     * Check minimal requirements
     * @param $sType - BX_DOL_AUDIT_FAIL, BX_DOL_AUDIT_WARN, BX_DOL_AUDIT_UNDEF or BX_DOL_AUDIT_OK
     * @param $sFunc - requirementsPHP, requirementsMySQL or requirementsWebServer
     * @return array of FAIL, WARN, UNDEF or OK items, if array is empty then no specified items are found
     */
    public function checkRequirements($sType = BX_DOL_AUDIT_FAIL, $sFunc = 'requirementsPHP')
    {
        $this->setErrorReporting();

        $aRet = array ();        
        $aMessages = array ();  

        $this->$sFunc(false, $aMessages);

        foreach ($aMessages as $sName => $r) {
            if ($sType != $r['type'])
                continue;

            $aSetting = isset($this->aPhpSettings[$sName]) ? $this->aPhpSettings[$sName] : array();
            $sLabel = (!empty($aSetting['op']) && $aSetting['op'] === 'module') ? $aSetting['val'] : $sName;
            $sValue = (!empty($aSetting['op']) && $aSetting['op'] === 'module') ? '' : $this->format_output($r['params']['real_val'], $aSetting);
            $s = $sLabel;
            if ($sValue !== '' && $sValue !== null)
                $s .= ' = ' . $sValue;
            if ($s !== '')
                $s .= ' ';
            $aRet[] = trim($s . $this->getMsgHTML($sName, $r));
        }

        $this->restoreErrorReporting();

        return $aRet;
    }

    public function typeToTitle ($sType) 
    {
        return $this->aType2Title[$sType];
    }

    protected function requirements()
    {
        echo '<h1>' . _t('_sys_audit_header_requirements') . '</h1>';
        $this->requirementsPHP();
        if (!defined('BX_DOL_INSTALL'))
            $this->requirementsMySQL();
        $this->requirementsWebServer();
        $this->requirementsOS();
        $this->requirementsHardware();
    }

    protected function requirementsPHP($bEcho = true, &$aOutputMessages = null)
    {
        // php.net is asked once per audit, however many sections need the latest version
        if($this->sLatestPhpVersion === null) {
            $sHttpCode = null;
            $s = bx_file_get_contents('http://php.net/releases/index.php?serialize=1', array(), 'get', array(), $sHttpCode, array(), 20, array(CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4));
            $this->sLatestPhpVersion = $s && ($a = unserialize($s)) ? $a[5]['version'] : '';
        }
        $sLatestPhpVersion = $this->sLatestPhpVersion;

        $aMessages = array ();

        // the minimum doesn't need php.net, so an offline server still fails on an old PHP
        $sPhpVer = PHP_VERSION;
        if (version_compare($sPhpVer, $this->sMinPhpVer, '<'))
            $aVer = array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_version_is_incompatible', $this->sMinPhpVer), 'params' => array ('real_val' => $sPhpVer));
        elseif (empty($sLatestPhpVersion))
            $aVer = array('type' => BX_DOL_AUDIT_UNDEF, 'msg' => _t('_sys_audit_msg_value_checking_failed'), 'params' => array ('real_val' => $sPhpVer));
        elseif (self::isPhpBranchOutdated($sPhpVer, $sLatestPhpVersion))
            $aVer = array('type' => BX_DOL_AUDIT_WARN, 'msg' => _t('_sys_audit_msg_version_is_outdated', $sLatestPhpVersion), 'params' => array ('real_val' => $sPhpVer));
        else
            $aVer = array('type' => BX_DOL_AUDIT_OK, 'params' => array ('real_val' => $sPhpVer));

        $aMessages[_t('_sys_audit_version')] = $aVer;

        foreach ($this->aPhpSettings as $sName => $r) {
            $a = $this->checkPhpSetting($sName, $r);
            if ($a['res'])
                $aMessages[$sName] = array('type' => BX_DOL_AUDIT_OK, 'params' => $a);
            elseif (isset($r['warn']) && $r['warn'])
                $aMessages[$sName] = array('type' => BX_DOL_AUDIT_WARN, 'msg' => _t('_sys_audit_msg_should_be', $r['op'], $this->format_output($r['val'], $r)), 'params' => $a);
            else
                $aMessages[$sName] = array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_must_be', $r['op'], $this->format_output($r['val'], $r)), 'params' => $a);
        }

        if (null !== $aOutputMessages)
            $aOutputMessages = $aMessages;

        if ($bEcho) {
            $s = '';
            foreach ($aMessages as $sName => $r) {
                $aSetting = isset($this->aPhpSettings[$sName]) ? $this->aPhpSettings[$sName] : array();
                $sLabel = (!empty($aSetting['op']) && $aSetting['op'] === 'module') ? $aSetting['val'] : $sName;
                $sValue = (!empty($aSetting['op']) && $aSetting['op'] === 'module') ? '' : $this->format_output($r['params']['real_val'], $aSetting);
                $s .= $this->getBlock($sLabel, $sValue, $this->getMsgHTML($sName, $r));
            }
            echo $this->getSection('PHP', '', $s);
        }
    }

    protected function requirementsMySQL($bEcho = true, &$aOutputMessages = null)
    {
        $sServerInfo = BxDolDb::getInstance()->getServerInfo();
        $sMysqlVer = $sServerInfo;
        if (preg_match ('/^(\d+)\.(\d+)\.(\d+)/', $sMysqlVer, $m)) {
            $sMysqlVer = "{$m[1]}.{$m[2]}.{$m[3]}";
            $sMinVer = self::getMinDbVersion($sServerInfo, $this->sMinMysqlVer, $this->sMinMariaDbVer);
            $bOld = version_compare($sMysqlVer, $sMinVer, '<');
            if (false !== stripos($sServerInfo, 'mariadb'))
                $sMysqlVer .= ' MariaDB';
            if ($bOld)
                $aMessage = array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_version_is_incompatible', $sMinVer), 'params' => array('real_val' => $sMysqlVer));
            else
                $aMessage = array('type' => BX_DOL_AUDIT_OK, 'params' => array('real_val' => $sMysqlVer));
        } else {
            $aMessage = array('type' => BX_DOL_AUDIT_UNDEF, 'msg' => _t('_sys_audit_msg_value_checking_failed'), 'params' => array('real_val' => $sMysqlVer));
        }

        if (null !== $aOutputMessages)
            $aOutputMessages['mysql'] = array($aMessage);

        if ($bEcho) {
            $s = $this->getBlock(_t('_sys_audit_version'), $sMysqlVer, $this->getMsgHTML(_t('_sys_audit_version'), $aMessage));
            echo $this->getSection('MySQL', '', $s);
        }
    }

    protected function requirementsWebServer($bEcho = true, &$aOutputMessages = null)
    {
        $aMessages = array();
        if ($this->isApache()) {
            foreach ($this->aRequiredApacheModules as $sName => $sNameCompiledName)
                $aMessages[$sName] = $this->checkApacheModule($sName, $sNameCompiledName);
        }
        else {
            // other servers (nginx) have no modules to list: ask the site for a page only a rewrite rule serves
            $aMessages[_t('_sys_audit_url_rewriting')] = $this->checkRewriteByRequest();
        }

        if (null !== $aOutputMessages)
            $aOutputMessages = $aMessages;

        if ($bEcho) {
            $s = '';
            foreach ($aMessages as $sName => $r) {
                $s .= $this->getBlock($sName, '', $this->getBlock('', '', $this->getMsgHTML($sName, $r), false));
            }
            echo $this->getSection(_t('_sys_audit_section_webserver'), $_SERVER['SERVER_SOFTWARE'], $s);
        }
    }

    protected function requirementsOS()
    {
        echo $this->getSection(_t('_sys_audit_section_os'), '', $this->rowsToBlocks($this->getRowsOs()));
    }

    protected function requirementsHardware()
    {
        echo $this->getSection(_t('_sys_audit_section_hardware'), '', $this->rowsToBlocks($this->getRowsHardware()));
    }

    protected function siteSetup()
    {
        echo '<h1>' . _t('_sys_audit_header_site_setup') . '</h1>';
        echo '<ul>' . $this->rowsToBlocks($this->getRowsSiteSetup()) . '</ul>';
    }

    protected function optimization()
    {
        echo '<h1>' . _t('_sys_audit_header_site_optimization') . '</h1>';

        echo $this->getSection('PHP', '', $this->rowsToBlocks($this->getRowsOptimizationPhp()));

        if (!defined('BX_DOL_INSTALL'))
            echo $this->getSection('MySQL', '', $this->rowsToBlocks($this->getRowsOptimizationMysql()));

        echo $this->getSection(_t('_sys_audit_section_webserver'), '', $this->rowsToBlocks($this->getRowsOptimizationWebServer()));

        if (!defined('BX_DOL_INSTALL')) {
            echo $this->getSection('UNA', '', $this->rowsToBlocks($this->getRowsOptimizationScript()));
            echo $this->getSection(_t('_sys_audit_section_cache_engines'), '', $this->rowsToBlocks($this->getRowsOptimizationCache()));
        }
    }

    protected function manualCheck()
    {
        echo '<a name="manual_audit"></a>';
        echo '<h1>' . _t('_sys_audit_header_manual_audit') . '</h1>';
        echo _t('_sys_audit_msg_manual_audit');
    }

    /**
     * The whole audit as data, for the Studio Dashboard (which stores it as the last audit): when it ran and eight sections,
     * each with a name, title, Lucide icon, headline value (a version; '' when the section is a plain check-list) and rows.
     * A row is name, value, type (BX_DOL_AUDIT_*) and msg, a short note that may carry HTML.
     */
    public function getReport()
    {
        $this->setErrorReporting();

        $aRowsMysql = $this->getRowsMysql();
        $aRowCron = $this->getRowCron();

        $aSections = array(
            array('name' => 'php', 'title' => 'PHP', 'icon' => 'code', 'value' => PHP_VERSION, 'rows' => array_merge($this->getRowsPhp(), $this->getRowsPhpExtensions(), $this->getRowsOptimizationPhp())),
            array('name' => 'database', 'title' => _t('_adm_dbd_txt_su_database'), 'icon' => 'database', 'value' => $aRowsMysql[0]['value'], 'rows' => array_merge($aRowsMysql, $this->getRowsOptimizationMysql())),
            array('name' => 'webserver', 'title' => _t('_sys_audit_section_webserver'), 'icon' => 'globe', 'value' => isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '', 'rows' => array_merge($this->getRowsWebServer(), $this->getRowsOptimizationWebServer())),
            array('name' => 'system', 'title' => _t('_adm_dbd_txt_ht_system'), 'icon' => 'cpu', 'value' => php_uname('s'), 'rows' => array_merge($this->getRowsOs(), $this->getRowsHardware())),
            array('name' => 'permissions', 'title' => _t('_adm_dbd_txt_ht_permissions'), 'icon' => 'folder-lock', 'value' => '', 'rows' => $this->getRowsPermissions()),
            array('name' => 'security', 'title' => _t('_adm_dbd_txt_ht_security'), 'icon' => 'shield-check', 'value' => '', 'rows' => $this->getRowsSecurity()),
            array('name' => 'cron', 'title' => _t('_sys_audit_cron_jobs'), 'icon' => 'clock', 'value' => $aRowCron['value'], 'rows' => array($aRowCron)),
            array('name' => 'services', 'title' => _t('_adm_dbd_txt_ht_services'), 'icon' => 'plug', 'value' => '', 'rows' => array($this->getRowFfmpeg(), $this->getRowMail())),
            array('name' => 'caching', 'title' => _t('_adm_dbd_txt_ht_caching'), 'icon' => 'layers', 'value' => '', 'rows' => array_merge($this->getRowsOptimizationScript(), $this->getRowsOptimizationCache())),
        );

        $this->restoreErrorReporting();

        return array('time' => time(), 'sections' => $aSections);
    }

    protected function getRow($sName, $sValue, $sType, $sMsg = '')
    {
        return array('name' => $sName, 'value' => (string)$sValue, 'type' => $sType, 'msg' => (string)$sMsg);
    }

    protected function rowsToBlocks($aRows)
    {
        $s = '';
        foreach ($aRows as $aRow)
            $s .= $this->getBlock($aRow['name'], $aRow['value'], $this->getMsgHTML($aRow['name'], $aRow));
        return $s;
    }

    /**
     * PHP version and ini settings (extensions are listed separately).
     */
    protected function getRowsPhp()
    {
        return $this->getRowsFromPhpMessages(false);
    }

    protected function getRowsPhpExtensions()
    {
        return $this->getRowsFromPhpMessages(true);
    }

    protected function getRowsFromPhpMessages($bExtensions)
    {
        $aMessages = array();
        $this->requirementsPHP(false, $aMessages);

        $aRows = array();
        foreach ($aMessages as $sName => $r) {
            $aSetting = isset($this->aPhpSettings[$sName]) ? $this->aPhpSettings[$sName] : array();
            $bExtension = !empty($aSetting['op']) && $aSetting['op'] === 'module';
            if ($bExtension != $bExtensions)
                continue;

            $aRows[] = $this->getRow(
                $bExtension ? $aSetting['val'] : $sName,
                $bExtension ? '' : $this->format_output($r['params']['real_val'], $aSetting),
                $r['type'],
                isset($r['msg']) ? $r['msg'] : ''
            );
        }
        return $aRows;
    }

    protected function getRowsMysql()
    {
        $aMessages = array();
        $this->requirementsMySQL(false, $aMessages);
        $r = $aMessages['mysql'][0];

        return array($this->getRow(_t('_sys_audit_version'), $r['params']['real_val'], $r['type'], isset($r['msg']) ? $r['msg'] : ''));
    }

    protected function getRowsWebServer()
    {
        $aMessages = array();
        $this->requirementsWebServer(false, $aMessages);

        $aRows = array();
        foreach ($aMessages as $sName => $r)
            $aRows[] = $this->getRow($sName, '', $r['type'], isset($r['msg']) ? $r['msg'] : '');
        return $aRows;
    }

    protected function getRowsOs()
    {
        return array($this->getRow(php_uname('s'), trim(php_uname('r') . ' ' . php_uname('m')), BX_DOL_AUDIT_OK));
    }

    protected function getRowsHardware()
    {
        return array($this->getRow(_t('_sys_audit_section_hardware'), '', BX_DOL_AUDIT_UNDEF, _t('_sys_audit_msg_hardware_requirements')));
    }

    protected function getRowsSiteSetup()
    {
        $aRows = array();

        $oUpgrader = new BxDolUpgrader();
        if (!($sLatestVer = $oUpgrader->getLatestVersionNumber()))
            $sLatestVer = 'undefined';
        $sVer = bx_get_ver();
        if (version_compare($sVer, $sLatestVer, '>='))
            $aRows[] = $this->getRow(_t('_sys_audit_version_script'), $sVer, BX_DOL_AUDIT_OK);
        else
            $aRows[] = $this->getRow(_t('_sys_audit_version_script'), $sVer, BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_version_is_outdated', $sLatestVer));

        $aRows[] = $this->getRowPermissions();
        $aRows[] = $this->getRowFfmpeg();
        $aRows[] = $this->getRowMail();
        $aRows[] = $this->getRowCron();

        return $aRows;
    }

    /**
     * Security: the hardening a live site should have. Every miss is a warning, since the site works without it.
     */
    protected function getRowsSecurity()
    {
        $aRows = array();

        $bHttps = strncasecmp(BX_DOL_URL_ROOT, 'https://', 8) === 0;
        $aRows[] = $this->getRow(_t('_sys_audit_https'), $bHttps ? 'https' : 'http', $bHttps ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_WARN, $bHttps ? '' : _t('_sys_audit_msg_https'));

        $bInstallDir = file_exists(BX_DIRECTORY_PATH_ROOT . 'install');
        $aRows[] = $this->getRow(_t('_sys_audit_install_dir'), _t($bInstallDir ? '_sys_audit_present' : '_sys_audit_removed'), $bInstallDir ? BX_DOL_AUDIT_WARN : BX_DOL_AUDIT_OK, $bInstallDir ? _t('_sys_audit_msg_install_dir') : '');

        // display_errors also accepts stdout/stderr, which filter_var would read as off
        foreach (array('display_errors' => '_sys_audit_display_errors', 'expose_php' => '_sys_audit_expose_php') as $sSetting => $sTitle) {
            $sValue = strtolower(trim((string)ini_get($sSetting)));
            $bOn = filter_var($sValue, FILTER_VALIDATE_BOOLEAN) || in_array($sValue, array('stdout', 'stderr'));
            $aRows[] = $this->getRow(_t($sTitle), _t($bOn ? '_sys_audit_on' : '_sys_audit_off'), $bOn ? BX_DOL_AUDIT_WARN : BX_DOL_AUDIT_OK, $bOn ? _t('_sys_audit_msg_' . $sSetting) : '');
        }

        // the configuration file holds the database password: nobody but the owner should be able to write it
        $iMode = @fileperms(BX_DIRECTORY_PATH_ROOT . 'inc/header.inc.php');
        if ($iMode === false)
            $aRows[] = $this->getRow(_t('_sys_audit_config_file'), '', BX_DOL_AUDIT_UNDEF, _t('_sys_audit_msg_value_checking_failed'));
        else {
            $bOwnerOnly = ($iMode & 0022) == 0;
            $aRows[] = $this->getRow(_t('_sys_audit_config_file'), sprintf('%04o', $iMode & 0777), $bOwnerOnly ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_WARN, $bOwnerOnly ? '' : _t('_sys_audit_msg_config_file'));
        }

        return $aRows;
    }

    /**
     * Single checks that the Studio Dashboard's Status tab shows on their own as well.
     */
    public function getRowPermissions()
    {
        $sType = BX_DOL_AUDIT_UNDEF;
        if (class_exists('BxDolStudioTools')) {
            $oTools = new BxDolStudioTools();
            $sType = $oTools->checkPermissions(false, false) ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_FAIL;
        }
        return $this->getRow(_t('_sys_audit_permissions'), '', $sType, $sType == BX_DOL_AUDIT_OK ? '' : _t('_sys_audit_msg_permissions'));
    }

    public function getRowFfmpeg()
    {
        $sFfmpegPath = defined('BX_SYSTEM_FFMPEG') ? BX_SYSTEM_FFMPEG : BX_DIRECTORY_PATH_PLUGINS . 'ffmpeg/ffmpeg.exe';
        $sFfmpegOut = (string)@shell_exec(escapeshellarg($sFfmpegPath) . ' -version 2>&1');
        if (preg_match('/ffmpeg version (\S+)/', $sFfmpegOut, $m))
            return $this->getRow('ffmpeg', $m[1], BX_DOL_AUDIT_OK);

        // A build for another CPU, for example the x64 one of a release package on an arm64 server.
        if (is_file($sFfmpegPath)) {
            return $this->getRow('ffmpeg', '', BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_ffmpeg_not_runnable', $sFfmpegPath, php_uname('m')));
        }

        return $this->getRow('ffmpeg', '', BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_ffmpeg', $sFfmpegPath));
    }

    public function getRowCron()
    {
        $iCronTime = (int)getParam('sys_cron_time');
        if ($iCronTime && time() - $iCronTime < 3600)
            return $this->getRow(_t('_sys_audit_cron_jobs'), bx_time_js($iCronTime, BX_FORMAT_DATE_TIME), BX_DOL_AUDIT_OK);

        return $this->getRow(_t('_sys_audit_cron_jobs'), $iCronTime ? bx_time_js($iCronTime, BX_FORMAT_DATE_TIME) : _t('_None'), BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_cron_jobs'));
    }

    /**
     * Email delivery cannot be checked automatically: the row carries the "send a test email" link.
     */
    public function getRowMail()
    {
        return $this->getRow(_t('_sys_audit_mail_sending'), '', BX_DOL_AUDIT_UNDEF, _t('_sys_audit_msg_mail_sending'));
    }

    /**
     * A row per checked path (BxDolStudioTools): its current state as the value, the desired one as the note when it fails.
     */
    protected function getRowsPermissions()
    {
        if (!class_exists('BxDolStudioTools'))
            return array($this->getRowPermissions());

        $oTools = new BxDolStudioTools();

        $aRows = array();
        foreach ($oTools->getPermissionsReport() as $aPerm)
            $aRows[] = $this->getRow($aPerm['path'], $aPerm['current'], $aPerm['ok'] ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_FAIL, $aPerm['ok'] ? '' : _t('_adm_admtools_Desired_level') . ': ' . $aPerm['desired']);
        return $aRows;
    }

    public function getRowPhpAccelerator()
    {
        $sAccel = $this->getPhpAccelerator();
        if ($sAccel)
            return $this->getRow(_t('_sys_audit_php_accelerator'), $sAccel, BX_DOL_AUDIT_OK);

        return $this->getRow(_t('_sys_audit_php_accelerator'), '', BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_php_accelerator_missing'));
    }

    protected function getRowsOptimizationPhp()
    {
        $aRows = array();

        $aRows[] = $this->getRowPhpAccelerator();

        $sSapi = php_sapi_name();
        if (0 === strcasecmp('cgi', $sSapi))
            $aRows[] = $this->getRow(_t('_sys_audit_php_setup'), $sSapi, BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_php_setup_inefficient'));
        else
            $aRows[] = $this->getRow(_t('_sys_audit_php_setup'), $sSapi, BX_DOL_AUDIT_OK);

        return $aRows;
    }

    protected function getRowsOptimizationMysql()
    {
        $aRows = array();
        $oDb = BxDolDb::getInstance();
        foreach ($this->aMysqlOptimizationSettings as $sName => $r) {
            $a = $this->checkMysqlSetting($sName, $r, $oDb);
            if ($a['res'])
                $aRows[] = $this->getRow($sName, $this->format_output($a['real_val'], $r), BX_DOL_AUDIT_OK);
            else
                $aRows[] = $this->getRow($sName, $this->format_output($a['real_val'], $r), BX_DOL_AUDIT_FAIL, _t('_sys_audit_msg_must_be', $r['op'], $this->format_output($r['val'], $r)));
        }
        return $aRows;
    }

    /**
     * Browser caching and response compression: the Apache module check gives the status; on other servers it stays unknown.
     */
    protected function getRowsOptimizationWebServer()
    {
        if (!$this->isApache()) {
            // other servers (nginx): read the headers of a static file the server sends itself
            $aResponse = $this->requestOwnUrl('template/css/common.css', array('Accept-Encoding: gzip'));
            if (!$aResponse) {
                $sMsg = $this->getMsgRequestFailed();
                return array(
                    $this->getRow(_t('_sys_audit_userside_caching'), '', BX_DOL_AUDIT_UNDEF, $sMsg),
                    $this->getRow(_t('_sys_audit_serverside_compression'), '', BX_DOL_AUDIT_UNDEF, $sMsg),
                );
            }

            $bCaching = isset($aResponse['headers']['expires']) || (isset($aResponse['headers']['cache-control']) && preg_match('/max-age=[1-9]/', $aResponse['headers']['cache-control']));
            $bCompression = isset($aResponse['headers']['content-encoding']) && false !== stripos($aResponse['headers']['content-encoding'], 'gzip');
            return array(
                $this->getRow(_t('_sys_audit_userside_caching'), 'Cache-Control', $bCaching ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_WARN, $bCaching ? '' : _t('_sys_audit_msg_userside_caching', $this->getUrlForGooglePageSpeed('LeverageBrowserCaching'))),
                $this->getRow(_t('_sys_audit_serverside_compression'), 'gzip', $bCompression ? BX_DOL_AUDIT_OK : BX_DOL_AUDIT_WARN),
            );
        }

        $aExpires = $this->checkApacheModule('expires_module');
        $aDeflate = $this->checkApacheModule('deflate_module');

        return array(
            $this->getRow(_t('_sys_audit_userside_caching'), 'mod_expires', $aExpires['type'], _t('_sys_audit_msg_userside_caching', $this->getUrlForGooglePageSpeed('LeverageBrowserCaching'))),
            $this->getRow(_t('_sys_audit_serverside_compression'), 'mod_deflate', $aDeflate['type']),
        );
    }

    /**
     * Apache, where the module checks apply; nginx and others are checked by requests to the site.
     */
    protected function isApache()
    {
        if (function_exists('apache_get_modules'))
            return true;

        $sSoftware = isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '';
        return '' === $sSoftware || false !== stripos($sSoftware, 'apache') || false !== stripos($sSoftware, 'litespeed');
    }

    /**
     * Why a check that requests the site has no result: before the site is installed it isn't requested at all.
     */
    protected function getMsgRequestFailed()
    {
        return _t(defined('BX_DOL_URL_ROOT') ? '_sys_audit_msg_webserver_request_failed' : '_sys_audit_msg_webserver_after_install');
    }

    /**
     * Rewrite rules route /page/... to page.php; without them the server answers 404.
     */
    protected function checkRewriteByRequest()
    {
        $aResponse = $this->requestOwnUrl('page/bx-audit-rewrite-check');
        if (!$aResponse)
            return array('type' => BX_DOL_AUDIT_UNDEF, 'msg' => $this->getMsgRequestFailed());

        if (404 == $aResponse['code'])
            return array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_url_rewriting_fail'));

        return array('type' => BX_DOL_AUDIT_OK);
    }

    /**
     * Request a path of this site, without following redirects.
     * @return array 'code' and 'headers' (lower case names), or false when the site can't be reached
     */
    protected function requestOwnUrl($sPath, $aHeaders = array())
    {
        // only the configured site URL: before the site is installed the host would come from the request
        if (!function_exists('curl_init') || !defined('BX_DOL_URL_ROOT'))
            return false;

        $r = curl_init(BX_DOL_URL_ROOT . $sPath);
        curl_setopt_array($r, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => $aHeaders,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ));
        $s = curl_exec($r);
        $iCode = (int)curl_getinfo($r, CURLINFO_RESPONSE_CODE);
        $iHeaderSize = (int)curl_getinfo($r, CURLINFO_HEADER_SIZE);
        curl_close($r);
        if (false === $s || !$iCode)
            return false;

        $aResponseHeaders = array();
        foreach (explode("\n", substr($s, 0, $iHeaderSize)) as $sLine) {
            $a = explode(':', $sLine, 2);
            if (2 == count($a))
                $aResponseHeaders[strtolower(trim($a[0]))] = trim($a[1]);
        }

        return array('code' => $iCode, 'headers' => $aResponseHeaders);
    }

    /**
     * The minimum version of the database server: MariaDB numbers its versions apart from MySQL.
     */
    public static function getMinDbVersion($sServerInfo, $sMinMysql, $sMinMariaDb)
    {
        return false !== stripos((string)$sServerInfo, 'mariadb') ? $sMinMariaDb : $sMinMysql;
    }

    /**
     * A PHP branch two or more minor releases behind the newest one is outdated.
     */
    public static function isPhpBranchOutdated($sVersion, $sLatest)
    {
        if (!preg_match('/^(\d+)\.(\d+)/', (string)$sVersion, $m) || !preg_match('/^(\d+)\.(\d+)/', (string)$sLatest, $l))
            return false;
        if ((int)$m[1] != (int)$l[1])
            return (int)$m[1] < (int)$l[1];
        return (int)$l[2] - (int)$m[2] >= 2;
    }

    /**
     * A size in bytes the way people read it: 192 MB, not 201326592.
     */
    public static function formatBytes($iBytes)
    {
        $iBytes = (float)$iBytes;
        if ($iBytes < 0)
            return (string)$iBytes;
        foreach (array('B', 'KB', 'MB', 'GB') as $i => $sUnit) {
            if ($iBytes < 1024 || 'GB' == $sUnit)
                return (0 == $i || floor($iBytes) == $iBytes ? (string)(float)round($iBytes) : (string)round($iBytes, 1)) . ' ' . $sUnit;
            $iBytes /= 1024;
        }
        return (string)$iBytes;
    }

    protected function getRowsOptimizationScript()
    {
        $aRows = array();
        foreach ($this->aOptimizationSettings as $sName => $a) {
            $sVal = ('always_on' == $a['enabled'] || getParam($a['enabled'])) ? 'On' : 'Off';
            if ($a['cache_engine'])
                $sVal .= _t('_sys_audit_msg_x_based_cache_engine', getParam($a['cache_engine']));

            if ('always_on' != $a['enabled'] && !getParam($a['enabled']))
                $aRows[] = $this->getRow($sName, $sVal, BX_DOL_AUDIT_FAIL, _t('_sys_audit_msg_optimization_fail'));
            elseif ($a['check_accel'] && !$this->getPhpAccelerator() && 'File' == getParam($a['cache_engine']))
                $aRows[] = $this->getRow($sName, $sVal, BX_DOL_AUDIT_WARN, _t('_sys_audit_msg_optimization_warn'));
            else
                $aRows[] = $this->getRow($sName, $sVal, BX_DOL_AUDIT_OK);
        }
        return $aRows;
    }

    /**
     * Which cache engines the server offers. File is always there, so the section never fails; an in-memory engine
     * (APC, Memcache, Memcached, Redis) is a bonus, listed as information when it is missing rather than as a failure.
     */
    protected function getRowsOptimizationCache()
    {
        $aRows = array();
        foreach (explode(',', 'File,APC,Memcache,Memcached,Redis') as $sName) {
            $sClass = 'BxDolCache' . $sName;
            $o = class_exists($sClass) ? new $sClass() : null;
            $bAvailable = $o && $o->isInstalled() && $o->isAvailable();
            $sValue = $this->format_output($bAvailable, array('type' => 'bool'));
            if ($bAvailable || 'File' == $sName)
                $aRows[] = $this->getRow($sName, $sValue, BX_DOL_AUDIT_OK);
            else
                $aRows[] = $this->getRow($sName, $sValue, BX_DOL_AUDIT_UNDEF, _t('_sys_audit_msg_cache_engine_optional'));
        }
        return $aRows;
    }

    protected function checkPhpSetting($sName, $a)
    {
        $mixedVal = ini_get($sName);
        $mixedVal = $this->format_input ($mixedVal, $a);

        switch ($a['op']) {
            case 'without':
                $aFuncsDisabled = explode(',', $mixedVal);
                array_walk($aFuncsDisabled, function (&$sVal, $sKey) {
                    $sVal = trim($sVal);
                });
                $aFuncsMustBeEnabled = explode(',', $a['val']);
                $a = array_intersect($aFuncsDisabled, $aFuncsMustBeEnabled);
                $bResult = !$a;
                break;
            case 'module':
                $bResult = extension_loaded($a['val']);
                $mixedVal = $bResult ? $a['val'] : '';
                break;
            case '>':
                $bResult = (isset($a['unlimited']) && $mixedVal == $a['unlimited']) ? true : ($mixedVal > $a['val']);
                break;
            case '>=':
                $bResult = (isset($a['unlimited']) && $mixedVal == $a['unlimited']) ? true : ($mixedVal >= $a['val']);
                break;
            case '=':
            default:
                $bResult = ($mixedVal == $a['val']);
        }
        return array ('res' => $bResult, 'real_val' => $mixedVal);
    }

    protected function checkMysqlSetting($sName, $a, $oDb)
    {
        $mixedVal = $oDb->getOption($sName);
        $mixedVal = $this->format_input ($mixedVal, $a);

        switch ($a['op']) {
            case '>':
                $bResult = ($mixedVal > $a['val']);
                break;
            case '>=':
                $bResult = ($mixedVal >= $a['val']);
                break;
            case 'strcasecmp':
                $bResult = 0 === strcasecmp($mixedVal, $a['val']);
                break;
            case '=':
            default:
                $bResult = ($mixedVal == $a['val']);
        }
        return array ('res' => $bResult, 'real_val' => $mixedVal);
    }

    protected function format_output ($mixedVal, $a)
    {
        if (isset($a['type']) && 'bytes' == $a['type'])
            return -1 == $mixedVal ? _t('_sys_audit_unlimited') : self::formatBytes($mixedVal);
        if (isset($a['type']) && 'bool' == $a['type'])
            return $mixedVal ? 'On' : 'Off';
        else
            return $mixedVal;
    }

    protected function format_input ($mixedVal, $a)
    {
        if (isset($a['type']) && 'bytes' == $a['type'])
            return $this->format_bytes ($mixedVal);
        else
            return $mixedVal;
    }

    protected function format_bytes($val)
    {
        return return_bytes($val);
    }

    protected function checkApacheModule ($sModule, $sNameCompiledName = '')
    {
        $a = array (
            'deflate_module' => 'mod_deflate',
            'expires_module' => 'mod_expires',
        );
        if (!$sNameCompiledName && isset($a[$sModule]))
            $sNameCompiledName = $a[$sModule];

        if (function_exists('apache_get_modules')) {

            $aModules = apache_get_modules();
            $ret = in_array($sNameCompiledName, $aModules);

        } else {

            $sApachectlPath = trim((string)shell_exec("which apachectl"));
            if (!$sApachectlPath)
                $sApachectlPath = trim((string)shell_exec("which apache2ctl"));
            if (!$sApachectlPath)
                $sApachectlPath = trim((string)shell_exec("which /usr/local/apache/bin/apachectl"));
            if (!$sApachectlPath)
                $sApachectlPath = trim((string)shell_exec("which /usr/local/apache/bin/apache2ctl"));
            // No control binary: leave $ret unset and let the HTTP probe below answer.
            $sOutputM = (string)shell_exec("$sApachectlPath -M 2>&1");
            $sOutputL = (string)shell_exec("$sApachectlPath -l 2>&1");

            // -M prints "name_module (shared)" and -l prints "mod_name.c". An unsupported option, a
            // wrapper's error line or empty output is not an answer, so $ret stays unset and the
            // status is reported as undetermined instead of as a failure that was never tested.
            $bListing = preg_match('/\b\w+_module\b/', $sOutputM) || preg_match('/\bmod_\w+\.c\b/', $sOutputL);
            if ($bListing) {
                $ret = ($sModule !== '' && stripos($sOutputM, $sModule) !== false)
                    || ($sNameCompiledName !== '' && stripos($sOutputM, $sNameCompiledName) !== false)
                    || ($sNameCompiledName !== '' && stripos($sOutputL, $sNameCompiledName) !== false);
            }
        }

        if (isset($ret)) {
            $aMessage = array('type' => BX_DOL_AUDIT_OK);
            if (!$ret)
                $aMessage = array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_apache_module_fail', $sModule));
            
            return $aMessage;
        }

        return $this->_probeApacheModule($sModule);
    }

    /**
     * Ask the site itself when the server's module list cannot be read, which is the normal case when
     * PHP runs as php-fpm and there is no mod_php. Every path here may answer "undetermined", never a
     * verdict it did not measure, so on a host that blocks requests to its own address the audit
     * reports what it did before instead of inventing a failure.
     */
    protected function _probeApacheModule ($sModule)
    {
        if (!defined('BX_DOL_URL_ROOT')) {
            return array('type' => BX_DOL_AUDIT_UNDEF);
        }

        if ('rewrite_module' == $sModule) {
            $aResponse = $this->_auditRequest(BX_DOL_URL_ROOT . 'audit-probe-' . random_int(100000, 999999) . '.css');
            if (false === $aResponse) {
                return array('type' => BX_DOL_AUDIT_UNDEF);
            }

            // An unhandled path answered by the application carries its markup. Apache's own 404 does
            // not, which is how the two are told apart without relying on expose_php being on.
            if (preg_match('/bx-|sys-|BxDol|bx_/i', $aResponse['body'])) {
                return array('type' => BX_DOL_AUDIT_OK);
            }

            return 404 == $aResponse['code']
                ? array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_apache_module_fail', $sModule))
                : array('type' => BX_DOL_AUDIT_UNDEF);
        }

        if ('deflate_module' == $sModule || 'expires_module' == $sModule) {
            $sAsset = $this->_getAuditStaticAsset();
            if (!$sAsset) {
                return array('type' => BX_DOL_AUDIT_UNDEF);
            }

            $aResponse = 'deflate_module' == $sModule
                ? $this->_auditRequest($sAsset, array('Accept-Encoding: gzip, deflate'))
                : $this->_auditRequest($sAsset);
            if (false === $aResponse) {
                return array('type' => BX_DOL_AUDIT_UNDEF);
            }

            $bPresent = 'deflate_module' == $sModule
                ? (false !== stripos($aResponse['head'], 'content-encoding: gzip') || false !== stripos($aResponse['head'], 'content-encoding: deflate'))
                : (false !== stripos($aResponse['head'], 'expires:') || false !== stripos($aResponse['head'], 'cache-control:'));

            return $bPresent
                ? array('type' => BX_DOL_AUDIT_OK)
                : array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_apache_module_fail', $sModule));
        }

        return array('type' => BX_DOL_AUDIT_UNDEF);
    }

    /**
     * A stylesheet the site itself references and serves, discovered rather than assumed: a fixed path
     * does not exist on another theme and would make the checks below report a failure of their own.
     */
    protected function _getAuditStaticAsset ()
    {
        if (isset($this->_sAuditStaticAsset)) {
            return $this->_sAuditStaticAsset;
        }

        $this->_sAuditStaticAsset = false;

        $aResponse = $this->_auditRequest(BX_DOL_URL_ROOT);
        if (false === $aResponse) {
            return false;
        }

        if (!preg_match_all('/<link[^>]+href=["\']([^"\']+\.css[^"\']*)["\']/i', $aResponse['body'], $aMatches)) {
            return false;
        }

        foreach (array_slice($aMatches[1], 0, 5) as $sHref) {
            $sUrl = 0 === strpos($sHref, 'http') ? $sHref : BX_DOL_URL_ROOT . ltrim($sHref, '/');
            $aAsset = $this->_auditRequest($sUrl);
            if (false !== $aAsset && 200 == $aAsset['code']) {
                $this->_sAuditStaticAsset = $sUrl;
                break;
            }
        }

        return $this->_sAuditStaticAsset;
    }

    /**
     * A single request, split into headers and body. False means the request did not happen at all,
     * which is the only thing the callers treat differently from a response they did not like.
     */
    protected function _auditRequest ($sUrl, $aHeaders = array())
    {
        if (!function_exists('curl_init')) {
            return false;
        }

        $rConnect = curl_init($sUrl);
        curl_setopt_array($rConnect, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => $aHeaders,
            CURLOPT_USERAGENT => 'UNA ' . (defined('BX_DOL_VERSION') ? constant('BX_DOL_VERSION') : ''),
        ));
        $sResponse = curl_exec($rConnect);
        $iErrno = curl_errno($rConnect);
        $iCode = (int)curl_getinfo($rConnect, CURLINFO_HTTP_CODE);
        $iHeaderSize = (int)curl_getinfo($rConnect, CURLINFO_HEADER_SIZE);
        curl_close($rConnect);

        if (false === $sResponse || $iErrno) {
            return false;
        }

        return array(
            'code' => $iCode,
            'head' => substr($sResponse, 0, $iHeaderSize),
            'body' => substr($sResponse, $iHeaderSize),
        );
    }

    protected function getPhpAccelerator ()
    {
        $aAccelerators = array (
            'APC' => array('op' => 'module', 'val' => 'apc'),
            'XCache' => array('op' => 'module', 'val' => 'xcache'),
        	'ZendOPcache' => array('op' => 'module', 'val' => 'Zend OPcache'),
        );
        foreach ($aAccelerators as $sName => $r) {
            $a = $this->checkPhpSetting($sName, $r);
            if ($a['res'])
                return $sName;
        }
        return false;
    }

    protected function getUrlForGooglePageSpeed ($sRule)
    {
        $sUrl = defined('BX_DOL_URL_ROOT') ? BX_DOL_URL_ROOT : $this->getUrlRootFromRequest();
        return 'https://pagespeed.web.dev/report?url=' . $sUrl;
    }

    /**
     * The site URL before the site is installed, from the installer's own request.
     */
    protected function getUrlRootFromRequest ()
    {
        $sUrl = 'http://';
        if  (
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']) || 
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && 'https' == strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'])) || 
            getenv('UNA_HTTPS')
        )
            $sUrl = 'https://';
        return $sUrl . $_SERVER['HTTP_HOST'] . str_replace('install/index.php', '', $_SERVER['PHP_SELF']);
    }

    protected function sendTestEmail ()
    {
        $sEmailToCkeckMailSending = isset($_GET['email']) ? $_GET['email'] : getParam('site_email');
        $mixedRet = sendMail($sEmailToCkeckMailSending, 'Audit Test Email', 'Sample text for testing<br /><u><b>Sample text for testing</b></u>', '', array(), BX_EMAIL_SYSTEM);
        if (!$mixedRet) {
            $aMessage = array('type' => BX_DOL_AUDIT_FAIL, 'msg' => _t('_sys_audit_msg_mail_send_failed'));
            return $this->getBlock('', '', $this->getMsgHTML(_t('_sys_audit_mail_sending'), $aMessage), false);
        } else {
            return _t('_sys_audit_msg_mail_sent', $sEmailToCkeckMailSending);
        }
    }

    protected function setErrorReporting ()
    {
        if (version_compare(phpversion(), "5.3.0", ">=") == 1)
            $this->iPhpErrorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
        else
            $this->iPhpErrorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    }

    protected function restoreErrorReporting ()
    {
        error_reporting($this->iPhpErrorReporting);
    }

    protected function getSection($sTitle, $sTitleAddon, $sContent)
    {
        $s = '<div class="bx-audit-section-head">';
        if ($sTitle !== '')
            $s .= '<b>' . $sTitle . '</b>';
        if ($sTitleAddon !== '')
            $s .= ($sTitle !== '' ? ': ' : '') . $sTitleAddon;
        $s .= '</div>';
        $s .= '<ul>';
        $s .= $sContent;
        $s .= '</ul>';
        return $s;
    }

    protected function getBlock($sName, $sValue = '', $sMsg = '', $bWrapAsListItem = true)
    {
        $s = $bWrapAsListItem ? '<li>'  : '';
        if ($sName !== '')
            $s .= $sName;
        if ($sValue !== '')
            $s .= ' = ' . $sValue;
        if ($sMsg) {
            if ($sName !== '' || $sValue !== '')
                $s .= ' ';
            $s .= $sMsg;
        }
        return $s . ($bWrapAsListItem ? '</li>' : '') . "\n";
    }

    protected function getMsgHTML($sName, $a)
    {
        $s = '';
        $s .= '<b class="' . $this->aType2ClassCSS[$a['type']]. '">' . $this->aType2Title[$a['type']]. '</b> ';
        if (!empty($a['msg']))
            $s .= '(' . $a['msg'] . ')';
        return $s;
    }
}

/** @} */
