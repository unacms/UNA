<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

define('BX_DOL_STUDIO_DSG_TYPE_GENERAL', 'general');
define('BX_DOL_STUDIO_DSG_TYPE_LOGO', 'logo');
define('BX_DOL_STUDIO_DSG_TYPE_ICON', 'icon');
define('BX_DOL_STUDIO_DSG_TYPE_COVER', 'cover');
define('BX_DOL_STUDIO_DSG_TYPE_SPLASH', 'splash');
define('BX_DOL_STUDIO_DSG_TYPE_INJECTIONS', 'injections');
define('BX_DOL_STUDIO_DSG_TYPE_PWA', 'pwa');
define('BX_DOL_STUDIO_DSG_TYPE_SETTINGS', 'settings');

define('BX_DOL_STUDIO_DSG_TYPE_DEFAULT', 'general');

class BxDolStudioDesigner extends BxTemplStudioWidget
{
    protected $sPage;

    protected $sManageUrl;
    protected $sParamPrefix;

    protected $sParamLogo;
    protected $sParamLogoDark;
    protected $sParamLogoInline;
    protected $sParamMark;
    protected $sParamMarkDark;
    protected $sParamMarkInline;
    protected $sParamLogoAlt;
    protected $sParamLogoEmail;
    protected $sParamLogoEmailDark;
    protected $sLogoTemplate; // the template module whose own logo settings this page edits, '' for Designer's (every template's)

    protected $aLogos;
    protected $aIcons;
    protected $aCovers;

    function __construct($sPage = "")
    {
        parent::__construct('designer');

        $this->oDb = new BxDolStudioDesignerQuery();

        $this->sPage = BX_DOL_STUDIO_DSG_TYPE_DEFAULT;
        if(is_string($sPage) && !empty($sPage))
            $this->sPage = $sPage;

        $this->sManageUrl = BX_DOL_URL_STUDIO . 'designer.php';
        $this->sParamPrefix = 'dsg';

        $this->sParamLogo = 'sys_site_logo';
        $this->sParamLogoDark = 'sys_site_logo_dark';
        $this->sParamLogoInline = 'sys_site_logo_inline';
        $this->sParamMark = 'sys_site_mark';
        $this->sParamMarkDark = 'sys_site_mark_dark';
        $this->sParamMarkInline = 'sys_site_mark_inline';
        $this->sParamLogoAlt = 'sys_site_logo_alt';
        $this->sParamLogoEmail = 'sys_site_logo_email';
        $this->sParamLogoEmailDark = 'sys_site_logo_email_dark';
        $this->sLogoTemplate = '';

        $this->aLogos = [
            'logo' => [
                'param' => 'sParamLogo',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
            'logo_dark' => [
                'param' => 'sParamLogoDark',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
            'logo_inline' => [
                'param' => 'sParamLogoInline',
            ],
            'mark' => [
                'param' => 'sParamMark',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
            'mark_dark' => [
                'param' => 'sParamMarkDark',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
            'mark_inline' => [
                'param' => 'sParamMarkInline',
            ],
            'logo_email' => [
                'param' => 'sParamLogoEmail',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
            'logo_email_dark' => [
                'param' => 'sParamLogoEmailDark',
                'storage' => 'sys_images_custom',
                'transcoder' => 'sys_custom_images'
            ],
        ];

        $this->aIcons = [
            'icon' => [
                'storage' => BX_DOL_STORAGE_OBJ_FILES
            ],
            'icon_svg' => [
                'storage' => BX_DOL_STORAGE_OBJ_IMAGES
            ],
            // Browser tabs in a dark browser/OS colour scheme: Chrome ignores an SVG favicon's own prefers-color-scheme style.
            'icon_dark' => [
                'storage' => BX_DOL_STORAGE_OBJ_IMAGES
            ],
            'icon_apple' => [
                'storage' => BX_DOL_STORAGE_OBJ_IMAGES,
                'transcoder' => BX_DOL_TRANSCODER_OBJ_ICON_APPLE
            ],
            'icon_android' => [
                'storage' => BX_DOL_STORAGE_OBJ_IMAGES,
                'transcoder' => BX_DOL_TRANSCODER_OBJ_ICON_ANDROID
            ],
            'icon_android_splash' => [
                'storage' => BX_DOL_STORAGE_OBJ_IMAGES,
                'transcoder' => BX_DOL_TRANSCODER_OBJ_ICON_ANDROID_SPLASH
            ]
        ];

        $this->aCovers = array(
            'cover_common' => array(
                'setting' => 'sys_site_cover_common',
                'transcoder' => BX_DOL_TRANSCODER_OBJ_COVER,
                'title' => '_adm_dsg_txt_cover_common'
            ),
            'cover_unit_profile' => array(
                'setting' => 'sys_unit_cover_profile',
                'transcoder' => BX_DOL_TRANSCODER_OBJ_COVER_UNIT_PROFILE, 
                'title' => '_adm_dsg_txt_cover_unit_profile'
            )
        );
    }

    function checkAction()
    {
    	$sAction = bx_get($this->sParamPrefix . '_action');
    	if($sAction === false)
            return false;

    	$sAction = bx_process_input($sAction);

        $aResult = array('code' => 1, 'message' => _t('_adm_dsg_err_cannot_process_action'));
        switch($sAction) {
            case 'delete_logo':
                // Deletes a file: a POST from the logo form only, with its CSRF token (kept, so the form can still be saved).
                $sToken = isset($_POST['csrf_token']) ? bx_process_input($_POST['csrf_token']) : '';
                if(!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] != 'POST' || !BxDolForm::isCsrfTokenValid($sToken, false)) {
                    $aResult = ['code' => 3, 'message' => _t('_sys_txt_form_submission_error_csrf_expired')];
                    break;
                }

                $sValue = bx_process_input(bx_get($this->sParamPrefix . '_value'));

                $aResult = ['code' => 0, 'message' => ''];
                if(empty($sValue) || !isset($this->aLogos[$sValue]['storage']) || empty($this->{$this->aLogos[$sValue]['param']}) || !$this->deleteLogo($sValue))
                    $aResult = ['code' => 2, 'message' => _t('_adm_dsg_err_logo_remove')];
                break;

            case 'delete_icon':
                // Deletes a file: a POST with the form's CSRF token, as the logo's.
                if(!self::isWriteRequest()) {
                    $aResult = self::getWriteRequestError();
                    break;
                }

                $sValue = bx_process_input(bx_get($this->sParamPrefix . '_value'));

                $aResult = ['code' => 0, 'message' => ''];
                if(empty($sValue) || !$this->deleteIcon($sValue))
                    $aResult = ['code' => 2, 'message' => _t('_adm_dsg_err_remove_old_icon')];
                break;

            case 'delete_cover':
                if(!self::isWriteRequest()) {
                    $aResult = self::getWriteRequestError();
                    break;
                }

                $sValue = bx_process_input(bx_get($this->sParamPrefix . '_value'));

                $aResult = array('code' => 0, 'message' => '');
                if(empty($sValue) || !$this->deleteCover($sValue))
                    $aResult = array('code' => 2, 'message' => _t('_adm_dsg_err_remove_old_cover'));
                break;

            case 'make_default':
                // Changes the site's template: a POST from the Template page only, with its form's CSRF token.
                $sToken = isset($_POST['csrf_token']) ? bx_process_input($_POST['csrf_token']) : '';
                if(!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] != 'POST' || !BxDolForm::isCsrfTokenValid($sToken, false)) {
                    $aResult = ['code' => 3, 'message' => _t('_sys_txt_form_submission_error_csrf_expired')];
                    break;
                }

                $aResult = array('code' => 0, 'message' => '');
                if(!$this->makeDefault())
                    $aResult = array('code' => 2, 'message' => _t('_adm_dsg_err_make_default'));
                break;

            case 'get-page-by-type':
                $sValue = bx_process_input(bx_get($this->sParamPrefix . '_value'));
                if(empty($sValue))
                    break;

                $this->sPage = $sValue;
                $aResult = array('code' => 0, 'content' => $this->getPageCode());
                break;
        }

        return $aResult;
    }

    function setManageUrl($sUrl)
    {
        $this->sManageUrl = $sUrl;
    }

    function setParamPrefix($sPrefix)
    {
        $this->sParamPrefix = $sPrefix;
    }

    /**
     * Points the page at a template's own logo options (its config's getLogoParams()). A slot the
     * template doesn't declare is cleared, so the page never edits Designer's site-wide option for it
     * (the email logos are Designer's alone).
     * @param array $aParams option names by slot (logo, logo_dark, logo_inline, mark, mark_dark, mark_inline, logo_alt, logo_email, logo_email_dark)
     */
    public function setLogoParams($aParams)
    {
        $aSlots = [
            'logo' => 'sParamLogo',
            'logo_dark' => 'sParamLogoDark',
            'logo_inline' => 'sParamLogoInline',
            'mark' => 'sParamMark',
            'mark_dark' => 'sParamMarkDark',
            'mark_inline' => 'sParamMarkInline',
            'logo_alt' => 'sParamLogoAlt',
            'logo_email' => 'sParamLogoEmail',
            'logo_email_dark' => 'sParamLogoEmailDark',
        ];

        foreach($aSlots as $sSlot => $sProperty)
            $this->$sProperty = !empty($aParams[$sSlot]) ? $aParams[$sSlot] : '';
    }

    /**
     * Makes the page edit a template's own logo settings rather than Designer's.
     * @param string $sModule the template module name
     */
    public function setLogoTemplate($sModule)
    {
        $this->sLogoTemplate = $sModule;
    }

    /**
     * The template module the logo previews are drawn for: this page's template, or on Designer's page the site's default one.
     * @return array module row, [] if there is none
     */
    protected function getLogoTemplateModule()
    {
        $oModuleQuery = BxDolModuleQuery::getInstance();
        $aModule = !empty($this->sLogoTemplate) ? $oModuleQuery->getModuleByName($this->sLogoTemplate) : $oModuleQuery->getModuleByUri(getParam('template'));

        return !empty($aModule) && is_array($aModule) ? $aModule : [];
    }

    /**
     * The previewed template's logo option names (its config's getLogoParams()), [] when it has no logo settings.
     * @return array
     */
    protected function getLogoTemplateParams()
    {
        if(!($aModule = $this->getLogoTemplateModule()))
            return [];

        $oModule = BxDolModule::getInstance($aModule['name']);
        return $oModule && method_exists($oModule->_oConfig, 'getLogoParams') ? $oModule->_oConfig->getLogoParams() : [];
    }

    /**
     * Whether the previewed template has a logo of its own: any of its logo options (getLogoParams()) is set. Those come
     * before Designer's in the logo chain (BxDolDesigns::getLogoSources). An image option holds a file id, 0 when empty.
     * @return bool
     */
    public function isLogoTemplateSet()
    {
        foreach($this->getLogoTemplateParams() as $sOption) {
            if(!in_array(trim((string)getParam($sOption)), ['', '0'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the previewed template's header draws an image. Templates with a dark logo setting (Artificer) draw all four;
     * the others (Lucid, Ocean, Decorous, Protean) draw the base header, the logo alone, at every size and in both modes.
     */
    protected function isLogoDrawn($sType)
    {
        if($sType == 'logo')
            return true;

        $aParams = $this->getLogoTemplateParams();
        return empty($aParams) || isset($aParams['logo_dark']);
    }

    /**
     * Where the logo images of the previewed template come from, as BxDolDesigns::getLogoSources describes.
     * @return array
     */
    protected function getLogoSources()
    {
        return BxDolDesigns::getLogoSources($this->getLogoTemplateParams(), function($sFile) {
            return $this->getLogoBuiltinUrl($sFile);
        });
    }

    /**
     * The URL of a default logo image as the site finds it: the template's own copy, else the system's in template/images.
     * @return string, '' when there is neither
     */
    protected function getLogoBuiltinUrl($sFile)
    {
        if($this->isLogoBuiltinOwn($sFile)) {
            $aModule = $this->getLogoTemplateModule();
            return BX_DOL_URL_MODULES . $aModule['path'] . 'data/template/system/images/' . $sFile;
        }

        return file_exists(BX_DIRECTORY_PATH_ROOT . 'template/images/' . $sFile) ? BX_DOL_URL_ROOT . 'template/images/' . $sFile : '';
    }

    /**
     * Near-black or white for text on a color (#rgb, #rrggbb, rgb() or rgba()), whichever contrasts more (WCAG luminance).
     */
    protected function getInkFor($sColor)
    {
        if(preg_match('/^#([0-9a-f]{6}|[0-9a-f]{3})$/i', $sColor, $aMatch)) {
            $sHex = strlen($aMatch[1]) == 3 ? preg_replace('/(.)/', '$1$1', $aMatch[1]) : $aMatch[1];
            $aRgb = [hexdec(substr($sHex, 0, 2)), hexdec(substr($sHex, 2, 2)), hexdec(substr($sHex, 4, 2))];
        }
        else if(preg_match('/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i', $sColor, $aMatch))
            $aRgb = [(int)$aMatch[1], (int)$aMatch[2], (int)$aMatch[3]];
        else
            return '#18181b';

        $fLuminance = 0;
        foreach([0.2126, 0.7152, 0.0722] as $i => $fWeight) {
            $fChannel = min(255, $aRgb[$i]) / 255;
            $fChannel = $fChannel <= 0.03928 ? $fChannel / 12.92 : pow(($fChannel + 0.055) / 1.055, 2.4);
            $fLuminance += $fWeight * $fChannel;
        }

        return ($fLuminance + 0.05) / (0.0099 + 0.05) > 1.05 / ($fLuminance + 0.05) ? '#18181b' : '#ffffff';
    }

    /**
     * The URL of a default icon as the site finds it: the site template's own copy in its images/icons, else the system's.
     * @return string, '' when there is neither
     */
    protected function getIconDefaultUrl($sFile)
    {
        return $this->getSiteImageUrl('images/icons/', $sFile);
    }

    /**
     * The URL of a site image as the site template finds it: its own copy (data/template/system/<folder>), else the system's
     * (template/<folder>) unless $bSystem is false.
     * @return string, '' when there is none
     */
    protected function getSiteImageUrl($sFolder, $sFile, $bSystem = true)
    {
        $aModule = $this->getLogoTemplateModule();
        if(!empty($aModule) && file_exists(BX_DIRECTORY_PATH_MODULES . $aModule['path'] . 'data/template/system/' . $sFolder . $sFile))
            return BX_DOL_URL_MODULES . $aModule['path'] . 'data/template/system/' . $sFolder . $sFile;

        if(!$bSystem || !file_exists(BX_DIRECTORY_PATH_ROOT . 'template/' . $sFolder . $sFile))
            return '';

        return BX_DOL_URL_ROOT . 'template/' . $sFolder . $sFile;
    }

    /**
     * Whether the previewed template ships its own copy of a default logo image.
     */
    protected function isLogoBuiltinOwn($sFile)
    {
        $aModule = $this->getLogoTemplateModule();
        return !empty($aModule) && file_exists(BX_DIRECTORY_PATH_MODULES . $aModule['path'] . 'data/template/system/images/' . $sFile);
    }

    /**
     * Designer > Template: makes an enabled template the site's template. It is set there only; Designer > Settings
     * links to it.
     */
    function makeDefault()
    {
        $sValue = bx_get($this->sParamPrefix . '_value');
        if($sValue === false)
            return false;

        $sValue = bx_process_input($sValue);
        if(!array_key_exists($sValue, $this->getSettingsTemplateList())) {
            return false;
        }

        $this->saveSettingValues(['template' => $sValue]);
        return true;
    }

    public function submitLogo(&$oForm)
    {
        $iProfileId = bx_get_logged_profile_id();

        foreach($this->aLogos as $sLogo => $aLogo) {
            if(empty($this->{$aLogo['param']}))
                continue;

            $mixedValue = $mixedValuePrior = false;
            if(isset($aLogo['storage'])) {
                $bValue = bx_get($sLogo) !== false;
                $bFile = isset($_FILES[$sLogo]) && !empty($_FILES[$sLogo]['tmp_name']);

                if(!$bValue && !$bFile)
                    continue;

                $oStorage = BxDolStorage::getObjectInstance($aLogo['storage']);

                $iId = 0;
                if($bValue)
                    $iId = (int)bx_get($sLogo);
                else if($bFile) {
                    $iId = $oStorage->storeFileFromForm($_FILES[$sLogo], true, $iProfileId);
                    if($iId === false)
                        continue;
                }

                $mixedValue = $iId;
                $mixedValuePrior = (int)getParam($this->{$aLogo['param']});
                if($mixedValue != 0 && $mixedValue != $mixedValuePrior)
                    $this->deleteLogo($sLogo);
            }
            else {
                $mixedValue = $oForm->getCleanValue($sLogo);
                $mixedValuePrior = getParam($this->{$aLogo['param']});
            }

            setParam($this->{$aLogo['param']}, $mixedValue);

            bx_alert('system', 'change_' . $sLogo, 0, 0, [
                'option' => $aLogo['param'], 
                'value' => $mixedValue,
                'value_prior' => $mixedValuePrior
            ]);
        }

        setParam($this->sParamLogoAlt, $oForm->getCleanValue('alt'));
        return $this->getJsToast('_adm_dsg_scs_save', bx_append_url_params($this->sManageUrl, array('page' => BX_DOL_STUDIO_DSG_TYPE_LOGO)));
    }

    public function deleteLogo($sLogo)
    {
        $iProfileId = getLoggedId();

        $sParamByType = $this->aLogos[$sLogo]['param'];
        $oStorage = BxDolStorage::getObjectInstance($this->aLogos[$sLogo]['storage']);

        // A file that is already gone (removed in the uploader) only needs its setting cleared.
        $iId = (int)getParam($this->$sParamByType);
        if($iId != 0 && $oStorage->getFile($iId) && !$oStorage->deleteFile($iId, $iProfileId))
            return false;

        setParam($this->$sParamByType, 0);

        bx_alert('system', 'change_' . $sLogo, 0, 0, [
            'option' => $this->$sParamByType, 
            'value' => 0,
            'value_prior' => $iId
        ]);

        return true;
    }

    function submitIcon(&$oForm)
    {
        $iProfileId = bx_get_logged_profile_id();

        foreach($this->aIcons as $sIcon => $aIcon) {
            $bValue = bx_get($sIcon) !== false;
            $bFile = isset($_FILES[$sIcon]) && !empty($_FILES[$sIcon]['tmp_name']);

            if(!$bValue && !$bFile)
                continue;

            $sSetting = 'sys_site_' . $sIcon;
            $oStorage = BxDolStorage::getObjectInstance($aIcon['storage']);

            if(($bValue || $bFile) && (int)getParam($sSetting) != 0)
                $this->deleteIcon($sIcon);

            $iId = 0;
            if($bValue)
                $iId = (int)bx_get($sIcon);
            else if($bFile) {
                $iId = $oStorage->storeFileFromForm($_FILES[$sIcon], false, $iProfileId);
                if($iId === false)
                    continue;
            }

            $oStorage->afterUploadCleanup($iId, $iProfileId);
            setParam($sSetting, $iId);
        }

        return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_ICON);
    }

    function deleteIcon($sIcon)
    {
        $iProfile = bx_get_logged_profile_id();

        $sSetting = 'sys_site_' . $sIcon;
        $oStorage = BxDolStorage::getObjectInstance($this->aIcons[$sIcon]['storage']);

        $iId = (int)getParam($sSetting);
        if($iId != 0 && !$oStorage->deleteFile($iId, $iProfile) && $oStorage->getErrorCode() != BX_DOL_STORAGE_ERR_FILE_NOT_FOUND)
            return false;

        setParam($sSetting, 0);
        return true;
    }

    function submitCover(&$oForm)
    {
        $iProfile = bx_get_logged_profile_id();
        $oStorage = BxDolStorage::getObjectInstance($this->sCoverStorage);

        foreach($this->aCovers as $sCover => $aCover) {
            $iIdNew = $oForm->getCleanValue($sCover);
            if(empty($iIdNew))
                continue;

            $iIdOld = (int)getParam($aCover['setting']);
            if(!$this->deleteCover($sCover))
                    return $this->getJsResult('_adm_dsg_err_remove_old_cover');

            setParam($aCover['setting'], $iIdNew);
            $oStorage->afterUploadCleanup($iIdNew, $iProfile);
        }

        // The form asks whether to show covers; the option stores whether they are off.
        setParam('sys_site_cover_disabled', $oForm->getCleanValue('show') == 'on' ? '' : 'on');

        return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_COVER);
    }

    function deleteCover($sCover)
    {
        $iProfile = bx_get_logged_profile_id();
        $oStorage = BxDolStorage::getObjectInstance($this->sCoverStorage);

        $iId = (int)getParam($this->aCovers[$sCover]['setting']);
        if($iId != 0 && !$oStorage->deleteFile($iId, $iProfile) && $oStorage->getErrorCode() != BX_DOL_STORAGE_ERR_FILE_NOT_FOUND)
            return false;

        setParam($this->aCovers[$sCover]['setting'], 0);
        return true;
    }

    function submitSplash(&$oForm)
    {
    	setParam('sys_site_splash_code', $oForm->getCleanValue('code'));
        setParam('sys_site_splash_enabled', $oForm->getCleanValue('enabled') == 'on' ? 'on' : '');

        // The apps' switches are saved as 'on' or 'off': '' means never saved, which follows sys_api_root_page_guest.
        foreach(BxDolSplash::PLATFORMS as $sPlatform) {
            setParam(BxDolSplash::getOptionEnabled($sPlatform), $oForm->getCleanValue('enabled_' . $sPlatform) == 'on' ? 'on' : 'off');
            setParam(BxDolSplash::getOptionCode($sPlatform), (string)$oForm->getCleanValue('code_' . $sPlatform));
        }

        return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_SPLASH);
    }

    /**
     * Designer > Settings: the default page layouts, the header and the footer per layout, each only from what can be chosen. The
     * site template is chosen in Designer > Template (makeDefault).
     */
    public function submitSettings()
    {
        $aValues = [];

        $aLayouts = $this->getSettingsLayoutList();
        foreach(['sys_pt_default_visitor', 'sys_pt_default_member'] as $sName) {
            $iType = (int)bx_get($sName);
            if(isset($aLayouts[$iType]))
                $aValues[$sName] = $iType;
        }

        // The header per layout and audience: only the widths and places there are.
        foreach(BxDolTemplate::HEADER_LAYOUTS as $sLayout)
            foreach(BxDolTemplate::HEADER_AUDIENCES as $sWho)
                foreach(['width' => BxDolTemplate::HEADER_WIDTHS, 'align' => BxDolTemplate::HEADER_ALIGNS] as $sKind => $aAllowed) {
                    $sName = 'sys_header_' . $sKind . '_' . $sLayout . '_' . $sWho;
                    $sValue = bx_process_input(bx_get($sName));
                    if(in_array($sValue, $aAllowed, true))
                        $aValues[$sName] = $sValue;
                }

        // The Standard header's main menu per audience: only the menus there are.
        foreach(BxDolTemplate::HEADER_AUDIENCES as $sWho) {
            $sName = 'sys_header_menu_standard_' . $sWho;
            $sValue = bx_process_input(bx_get($sName));
            if(isset(BxDolTemplate::HEADER_MENUS[$sValue])) {
                $aValues[$sName] = $sValue;
            }
        }

        // A visitor's toolbar per layout: only the toolbars there are.
        foreach(BxDolTemplate::HEADER_LAYOUTS as $sLayout) {
            $sName = 'sys_header_toolbar_' . $sLayout . '_visitor';
            $sValue = bx_process_input(bx_get($sName));
            if(isset(BxDolTemplate::HEADER_TOOLBARS[$sValue])) {
                $aValues[$sName] = $sValue;
            }
        }

        // The footer per layout and audience: only the widths there are.
        foreach(BxDolTemplate::HEADER_LAYOUTS as $sLayout)
            foreach(BxDolTemplate::HEADER_AUDIENCES as $sWho) {
                $sName = 'sys_footer_width_' . $sLayout . '_' . $sWho;
                $sValue = bx_process_input(bx_get($sName));
                if(in_array($sValue, BxDolTemplate::FOOTER_WIDTHS, true))
                    $aValues[$sName] = $sValue;
            }

        // The page width per layout and audience: Full width, or whole pixels brought into Designer's range.
        foreach(BxDolTemplate::HEADER_LAYOUTS as $sLayout)
            foreach(BxDolTemplate::HEADER_AUDIENCES as $sWho) {
                $sSuffix = $sLayout . '_' . $sWho;
                $sKind = bx_process_input(bx_get('sys_page_width_kind_' . $sSuffix));
                if($sKind == 'full')
                    $aValues['sys_page_width_' . $sSuffix] = 'full';
                else if($sKind == 'limited' && preg_match('/^\s*\d{1,6}\s*$/', (string)bx_get('sys_page_width_' . $sSuffix)))
                    $aValues['sys_page_width_' . $sSuffix] = (string)min(BxDolTemplate::PAGE_WIDTH_MAX, max(BxDolTemplate::PAGE_WIDTH_MIN, (int)bx_get('sys_page_width_' . $sSuffix)));
            }

        $sLabelStyle = bx_process_input(bx_get('sys_form_label_style'));
        if(array_key_exists($sLabelStyle, $this->getSettingsLabelStyleList()))
            $aValues['sys_form_label_style'] = $sLabelStyle;

        $sRadius = bx_process_input(bx_get('sys_design_radius'));
        if(array_key_exists($sRadius, $this->getSettingsRadiusList())) {
            $aValues['sys_design_radius'] = $sRadius;
        }

        $aValues['sys_design_radius_smooth'] = bx_get('sys_design_radius_smooth') == 'on' ? 'on' : '';

        $sFactor = str_replace(',', '.', trim((string)bx_process_input(bx_get('sys_design_radius_smooth_factor'))));
        if(is_numeric($sFactor)) {
            $aValues['sys_design_radius_smooth_factor'] = (string)min(2, max(1, round((float)$sFactor, 2)));
        }

        $sAccent = bx_process_input(bx_get('sys_design_accent'));
        if(array_key_exists($sAccent, $this->getSettingsAccentList()))
            $aValues['sys_design_accent'] = $sAccent;

        $sGlassPreset = bx_get('sys_design_glass_web_preset');
        if($sGlassPreset !== false) {
            $aGlassInput = ['preset' => bx_process_input($sGlassPreset)];
            foreach(array_keys(BxDolDesigns::getWebGlassSliders()) as $sKey) {
                $mixedVal = bx_get('sys_design_glass_web_' . $sKey);
                if($mixedVal !== false)
                    $aGlassInput[$sKey] = bx_process_input($mixedVal);
            }
            $aValues['sys_design_glass_web'] = BxDolDesigns::encodeWebGlassSettings($aGlassInput);
        }

        $this->saveSettingValues($aValues);

        return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_SETTINGS);
    }

    /**
     * Saves options of the templates category as Studio's settings forms do (BxDolStudioOptions::saveChanges): an alert
     * per changed option, then fresh caches.
     */
    protected function saveSettingValues($aValues)
    {
        $aCategory = [];
        (new BxDolStudioOptionsQuery())->getCategories(['type' => 'by_name', 'value' => 'templates'], $aCategory, false); // BX_DOL_STUDIO_STG_CATEGORY_TEMPLATES, defined with BxDolStudioOptions, which this page doesn't load
        $bChanged = false;
        foreach($aValues as $sName => $mixedValue) {
            $mixedPrior = getParam($sName);
            if((string)$mixedPrior === (string)$mixedValue)
                continue;

            if(!setParam($sName, $mixedValue))
                continue;

            $bChanged = true;
            bx_alert('system', 'save_setting', 0, 0, [
                'category' => $aCategory,
                'option' => $sName,
                'value' => $mixedValue,
                'value_prior' => $mixedPrior
            ]);
        }

        if($bChanged)
            $this->clearSettingsCache();
    }

    /**
     * The label styles a form can use, by value.
     */
    public function getSettingsLabelStyleList()
    {
        return [
            BxDolForm::LABEL_STYLE_REGULAR => _t('_adm_dsg_txt_settings_label_style_regular'),
            BxDolForm::LABEL_STYLE_ADAPTIVE => _t('_adm_dsg_txt_settings_label_style_adaptive'),
        ];
    }

    /**
     * Corner sizes of the site and Studio: the design's own radii (large), half of them (small), square (none).
     */
    public function getSettingsRadiusList()
    {
        return [
            'large' => _t('_adm_dsg_txt_settings_radius_large'),
            'small' => _t('_adm_dsg_txt_settings_radius_small'),
            'none' => _t('_adm_dsg_txt_settings_radius_none'),
        ];
    }

    /**
     * The accent presets by name (BxDolDesigns::getAccentPresets), with their titles.
     */
    public function getSettingsAccentList()
    {
        $aResult = [];
        foreach(array_keys(BxDolDesigns::getAccentPresets()) as $sName)
            $aResult[$sName] = _t('_adm_dsg_txt_settings_accent_' . $sName);

        return $aResult;
    }

    /**
     * The Web Liquid Glass presets by name (BxDolDesigns::getWebGlassPresets), with their titles.
     */
    public function getSettingsGlassPresetList()
    {
        $aResult = [];
        foreach(array_keys(BxDolDesigns::getWebGlassPresets()) as $sName)
            $aResult[$sName] = _t('_adm_dsg_txt_settings_glass_preset_' . $sName);

        return $aResult;
    }

    public function getSettingsRadius()
    {
        $sValue = (string)getParam('sys_design_radius');
        return array_key_exists($sValue, $this->getSettingsRadiusList()) ? $sValue : 'large';
    }

    /**
     * The smooth corners' multiplier, between 1 and 3 (1.75 unless another is saved).
     */
    public function getSettingsRadiusSmoothFactor()
    {
        $fValue = (float)getParam('sys_design_radius_smooth_factor');
        return (string)($fValue >= 1 && $fValue <= 3 ? $fValue : 1.75);
    }

    /**
     * The site's label style; regular unless adaptive is saved.
     */
    public function getSettingsLabelStyle()
    {
        return getParam('sys_form_label_style') == BxDolForm::LABEL_STYLE_ADAPTIVE ? BxDolForm::LABEL_STYLE_ADAPTIVE : BxDolForm::LABEL_STYLE_REGULAR;
    }

    /**
     * What Studio's settings forms clear after saving (BxDolStudioOptions::clearCache). Clearing the CSS cache also bumps
     * sys_revision, which names the service worker's cache, so installed apps drop files no longer listed.
     */
    protected function clearSettingsCache()
    {
        BxDolDb::getInstance()->cacheParams(true, true);

        $oCacheUtilities = BxDolCacheUtilities::getInstance();
        $oCacheUtilities->clear('db');
        $oCacheUtilities->clearAndRefresh('css');
    }

    /**
     * The templates the site can use: the enabled ones, by URI.
     */
    protected function getSettingsTemplateList()
    {
        return get_templates_array(true, false);
    }

    /**
     * The page layouts a default can be: every page type but Default itself, by id, with a slug from its template file
     * (pt_standard.html is 'standard'). Standard and Application come first, Without header/footer last.
     */
    protected function getSettingsLayoutList()
    {
        $aOrder = [BX_PAGE_TYPE_STANDARD => 1, BX_PAGE_TYPE_APPLICATION => 2, BX_PAGE_TYPE_DEFAULT_WO_HF => 4];

        $aResult = [];
        foreach(BxDolPageQuery::getPageTypes() as $aType) {
            $iType = (int)$aType['id'];
            if($iType == BX_PAGE_TYPE_DEFAULT)
                continue;

            $aResult[$iType] = [
                'title' => $aType['title'],
                'slug' => preg_replace('/(^pt_)|(\.html$)/', '', $aType['template']),
            ];
        }

        uksort($aResult, function($iA, $iB) use ($aOrder) {
            return (isset($aOrder[$iA]) ? $aOrder[$iA] : 3) <=> (isset($aOrder[$iB]) ? $aOrder[$iB] : 3);
        });

        return $aResult;
    }

    public function submitPwa(&$oForm)
    {
        $aValues = [];
        foreach(['name', 'short_name', 'description', 'background_color', 'theme_color'] as $sKey) {
            $sValue = trim($oForm->getCleanValue('sys_pwa_manifest_' . $sKey));
            // The color picker gives rgb(); a typed #hex works too. Anything else leaves the default in use.
            if(in_array($sKey, ['background_color', 'theme_color']) && !preg_match('/^(#[0-9a-fA-F]{3}|#[0-9a-fA-F]{6}|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*[\d.]+\s*)?\))$/', $sValue))
                $sValue = '';

            $aValues['sys_pwa_manifest_' . $sKey] = $sValue;
        }

        $aValues['sys_pwa_sw_enable'] = $oForm->getCleanValue('sys_pwa_sw_enable') == 'on' ? 'on' : '';
        $aValues['sys_pwa_sw_offline'] = ltrim(trim($oForm->getCleanValue('sys_pwa_sw_offline')), '/');
        $aValues['sys_pwa_sw_cache'] = trim($oForm->getCleanValue('sys_pwa_sw_cache'));

        $bChanged = false;
        foreach($aValues as $sName => $sValue)
            if((string)getParam($sName) !== $sValue && setParam($sName, $sValue))
                $bChanged = true;

        if($bChanged) {
            $this->clearSettingsCache();
            // The service worker names its cache by revision even when CSS bundling is disabled.
            BxDolCacheUtilities::getInstance()->refreshAssetRevision();
        }

        return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_PWA);
    }

    function submitInjections(&$oForm)
    {
        $sResult = '_adm_dsg_err_save_changes';

        $bResult = $this->oDb->updateInjection('sys_head', $oForm->getCleanValue('sys_head'));
        $bResult |= $this->oDb->updateInjection('sys_body', $oForm->getCleanValue('sys_body'));
        if($bResult) {
            if(getParam('sys_db_cache_enable'))
                $this->oDb->cleanCache('sys_injections.inc');

            return $this->getJsToast('_adm_dsg_scs_save', BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_INJECTIONS);
        }

        return $this->getJsResult($sResult, true, true, BX_DOL_URL_STUDIO . 'designer.php?page=' . BX_DOL_STUDIO_DSG_TYPE_INJECTIONS);
    }
}

/** @} */
