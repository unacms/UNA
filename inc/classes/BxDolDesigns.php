<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolDesigns extends BxDolFactory implements iBxDolSingleton
{
    /**
     * Where a logo image comes from (BxDolDesigns::getLogoSources).
     */
    const LOGO_SOURCE_TEMPLATE = 'template'; // uploaded in the template's own logo settings
    const LOGO_SOURCE_SYSTEM = 'system'; // uploaded in Studio > Designer > Logo
    const LOGO_SOURCE_INLINE = 'inline'; // SVG code, in place of the built-in image
    const LOGO_SOURCE_BUILTIN = 'builtin'; // the image the template ships with
    const LOGO_SOURCE_NONE = 'none'; // nothing: another image stands in, or the site name as text

    /**
     * The aspect ratio of a logo image that can't be measured: 0 = unknown, the image gets a height only
     * and the browser takes the width from the file. A ratio below 0 is stored for an image that was measured
     * and gave no size, so it isn't measured on every page.
     */
    public static $fLogoAspectRatioDefault = 0.0;
    public static $fMarkAspectRatioDefault = 0.0;

    /**
     * Built-in images, by logo type, that a template can ship in its images folder.
     */
    public static $aLogoBuiltins = [
        'logo' => 'logo-generic.svg',
        'logo_dark' => 'logo-dark-generic.svg',
        'mark' => 'mark-generic.svg',
        'mark_dark' => 'mark-dark-generic.svg',
    ];

    /**
     * The accent color the site has unless Studio > Designer > Settings > Accent color picks another preset.
     */
    const ACCENT_DEFAULT = 'blue';

    /**
     * Default preset for Web Liquid Glass buttons (Studio > Designer > Settings > Glass buttons (web)).
     * Must stay in sync with NEO's `packages/app/lib/web-glass-config.ts`.
     */
    const GLASS_WEB_DEFAULT_PRESET = 'liquid';

    protected static $_aWebGlassPresets = [
        'liquid' => [
            'preset' => 'liquid',
            'blur' => 0.0,
            'tint' => 0.6,
            'highlight' => 1.0,
            'border' => 0.0,
            'refraction' => 1.0,
            'shadow' => 1.0,
            'shadow_softness' => 1.0,
        ],
        'ios27' => [
            'preset' => 'ios27',
            'blur' => 3.5,
            'tint' => 0.72,
            'highlight' => 0.85,
            'border' => 0.16,
            'refraction' => 0.9,
            'shadow' => 0.85,
            'shadow_softness' => 0.7,
        ],
        'frosted' => [
            'preset' => 'frosted',
            'blur' => 3.5,
            'tint' => 0.74,
            'highlight' => 0.35,
            'border' => 0.14,
            'refraction' => 1.0,
            'shadow' => 0.9,
            'shadow_softness' => 0.7,
        ],
        'crisp' => [
            'preset' => 'crisp',
            'blur' => 0.0,
            'tint' => 0.5,
            'highlight' => 0.75,
            'border' => 0.28,
            'refraction' => 1.0,
            'shadow' => 0.7,
            'shadow_softness' => 0.45,
        ],
        'standard' => [
            'preset' => 'standard',
            'blur' => 0.0,
            'tint' => 0.6,
            'highlight' => 1.0,
            'border' => 0.0,
            'refraction' => 1.0,
            'shadow' => 1.0,
            'shadow_softness' => 1.0,
        ],
    ];

    protected static $_aWebGlassSliders = [
        'blur' => ['min' => 0.0, 'max' => 8.0, 'step' => 0.1, 'unit' => 'px'],
        'tint' => ['min' => 0.1, 'max' => 0.95, 'step' => 0.02, 'unit' => ''],
        'highlight' => ['min' => 0.0, 'max' => 1.0, 'step' => 0.05, 'unit' => ''],
        'border' => ['min' => 0.0, 'max' => 0.5, 'step' => 0.02, 'unit' => ''],
        'refraction' => ['min' => 0.0, 'max' => 1.8, 'step' => 0.05, 'unit' => ''],
        'shadow' => ['min' => 0.0, 'max' => 1.5, 'step' => 0.05, 'unit' => ''],
        'shadow_softness' => ['min' => 0.2, 'max' => 1.5, 'step' => 0.05, 'unit' => ''],
    ];

    /**
     * Accent presets (sys_design_accent): a scale of 11 steps each, as "r g b", that every blue-* class of the site and
     * Studio reads (--bx-accent-*, template/css/tailwind.css) and that NEO gets as its --accent-* (`accent` of the page
     * JSON). Tailwind's own scales, except Orange, Green and Teal, whose 500-950 are one step darker: their 600 is too
     * light for white text. Every preset keeps AA: white on 600, 700 on white, 50 and 100, 400 on the dark page and cards
     * (tests/units/designs/AccentPresetsTest.php).
     */
    protected static $_aAccentPresets = [
        'blue' => [50 => '239 246 255', 100 => '219 234 254', 200 => '191 219 254', 300 => '147 197 253', 400 => '96 165 250', 500 => '59 130 246', 600 => '37 99 235', 700 => '29 78 216', 800 => '30 64 175', 900 => '30 58 138', 950 => '23 37 84'],
        'indigo' => [50 => '238 242 255', 100 => '224 231 255', 200 => '199 210 254', 300 => '165 180 252', 400 => '129 140 248', 500 => '99 102 241', 600 => '79 70 229', 700 => '67 56 202', 800 => '55 48 163', 900 => '49 46 129', 950 => '30 27 75'],
        'violet' => [50 => '245 243 255', 100 => '237 233 254', 200 => '221 214 254', 300 => '196 181 253', 400 => '167 139 250', 500 => '139 92 246', 600 => '124 58 237', 700 => '109 40 217', 800 => '91 33 182', 900 => '76 29 149', 950 => '46 16 101'],
        'rose' => [50 => '255 241 242', 100 => '255 228 230', 200 => '254 205 211', 300 => '253 164 175', 400 => '251 113 133', 500 => '244 63 94', 600 => '225 29 72', 700 => '190 18 60', 800 => '159 18 57', 900 => '136 19 55', 950 => '76 5 25'],
        'orange' => [50 => '255 247 237', 100 => '255 237 213', 200 => '254 215 170', 300 => '253 186 116', 400 => '251 146 60', 500 => '234 88 12', 600 => '194 65 12', 700 => '154 52 18', 800 => '124 45 18', 900 => '67 20 7', 950 => '67 20 7'],
        'green' => [50 => '236 253 245', 100 => '209 250 229', 200 => '167 243 208', 300 => '110 231 183', 400 => '52 211 153', 500 => '5 150 105', 600 => '4 120 87', 700 => '6 95 70', 800 => '6 78 59', 900 => '2 44 34', 950 => '2 44 34'],
        'teal' => [50 => '240 253 250', 100 => '204 251 241', 200 => '153 246 228', 300 => '94 234 212', 400 => '45 212 191', 500 => '13 148 136', 600 => '15 118 110', 700 => '17 94 89', 800 => '19 78 74', 900 => '4 47 46', 950 => '4 47 46'],
        'graphite' => [50 => '248 250 252', 100 => '241 245 249', 200 => '226 232 240', 300 => '203 213 225', 400 => '148 163 184', 500 => '100 116 139', 600 => '71 85 105', 700 => '51 65 85', 800 => '30 41 59', 900 => '15 23 42', 950 => '2 6 23'],
    ];

    protected $sDesign;
    protected $oDesign;

    protected $aParams;
    protected $aValues;

    protected $sLogoStorage;
    protected $sLogoTranscoder;

    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error ('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();

        $this->sLogoStorage = 'sys_images_custom';
        $this->sLogoTranscoder = 'sys_custom_images';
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
        if(!isset($GLOBALS['bxDolClasses'][__CLASS__])) {
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolDesigns();
            $GLOBALS['bxDolClasses'][__CLASS__]->init();
        }

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    protected function init()
    {
    	$this->sDesign = BxDolTemplate::getInstance()->getCode();

    	$aDesign = BxDolModuleQuery::getInstance()->getModuleByUri($this->sDesign);
    	if(!empty($aDesign) && is_array($aDesign))
            $this->oDesign = BxDolModule::getInstance($aDesign['name']);

    	//--- Init site's logo params.
    	if($this->oDesign instanceof BxDolModule && method_exists($this->oDesign->_oConfig, 'getLogoParams')) {
            $this->aParams = $this->oDesign->_oConfig->getLogoParams();

            $this->aValues = $this->oDesign->_oConfig->getLogoValues('logo', $this->getSiteLogoUrl(), $this->getSiteLogoInfo());
            if(isset($this->aParams['logo_dark']))
                $this->aValues += $this->oDesign->_oConfig->getLogoValues('logo_dark', $this->getSiteLogoDarkUrl(), $this->getSiteLogoDarkInfo());

            $this->aValues += $this->oDesign->_oConfig->getLogoValues('mark', $this->getSiteMarkUrl(), $this->getSiteMarkInfo());
            if(isset($this->aParams['mark_dark']))
                $this->aValues += $this->oDesign->_oConfig->getLogoValues('mark_dark', $this->getSiteMarkDarkUrl(), $this->getSiteMarkDarkInfo());
        }
    }

    /**
     * The accent presets: name => scale (step => "r g b").
     */
    public static function getAccentPresets()
    {
        return self::$_aAccentPresets;
    }

    /**
     * The site's accent preset: Designer's choice, or ACCENT_DEFAULT.
     */
    public static function getAccent()
    {
        $sAccent = (string)getParam('sys_design_accent');
        return isset(self::$_aAccentPresets[$sAccent]) ? $sAccent : self::ACCENT_DEFAULT;
    }

    /**
     * The scale of the site's accent when it isn't the default (step => "r g b"), else an empty array: the default
     * is in the stylesheets already (the site's tailwind.css, NEO's palette.css), so nothing needs to replace it.
     */
    public static function getAccentScale()
    {
        $sAccent = self::getAccent();
        return $sAccent != self::ACCENT_DEFAULT ? self::$_aAccentPresets[$sAccent] : [];
    }

    /**
     * Preset definitions for Web Liquid Glass buttons (Studio > Designer > Settings > Glass buttons (web)).
     */
    public static function getWebGlassPresets()
    {
        return self::$_aWebGlassPresets;
    }

    /**
     * Slider bounds and steps for Web Liquid Glass optics.
     */
    public static function getWebGlassSliders()
    {
        return self::$_aWebGlassSliders;
    }

    /**
     * Default Web Liquid Glass optics (iOS 27 vertical frosted).
     */
    public static function getWebGlassDefaults()
    {
        return self::$_aWebGlassPresets[self::GLASS_WEB_DEFAULT_PRESET];
    }

    /**
     * Validate and clamp a Web Liquid Glass config array. Unknown presets fall back to GLASS_WEB_DEFAULT_PRESET.
     */
    public static function sanitizeWebGlassSettings($aInput)
    {
        $aInput = is_array($aInput) ? $aInput : [];
        $sPreset = isset($aInput['preset']) && is_string($aInput['preset']) ? trim($aInput['preset']) : self::GLASS_WEB_DEFAULT_PRESET;
        if(!isset(self::$_aWebGlassPresets[$sPreset]))
            $sPreset = self::GLASS_WEB_DEFAULT_PRESET;

        $aBase = self::$_aWebGlassPresets[$sPreset];
        $aResult = ['preset' => $sPreset];

        foreach(self::$_aWebGlassSliders as $sKey => $aBounds) {
            $mixedRaw = $aInput[$sKey] ?? null;
            if(is_string($mixedRaw))
                $mixedRaw = str_replace(',', '.', trim($mixedRaw));

            $fVal = is_numeric($mixedRaw) ? (float)$mixedRaw : (float)$aBase[$sKey];
            $fVal = max($aBounds['min'], min($aBounds['max'], $fVal));
            $aResult[$sKey] = round($fVal, 2);
        }

        return $aResult;
    }

    /**
     * Full normalized Web Liquid Glass config (for Studio Designer controls).
     */
    public static function getWebGlassConfig()
    {
        $sRaw = trim((string)getParam('sys_design_glass_web'));
        if($sRaw === '')
            return self::getWebGlassDefaults();

        $aDecoded = json_decode($sRaw, true);
        if(!is_array($aDecoded))
            return self::getWebGlassDefaults();

        return self::sanitizeWebGlassSettings($aDecoded);
    }

    /**
     * Custom Web Liquid Glass config for the page API (`glass`), or an empty array when defaults apply so the
     * payload carries `null` for uncustomized sites.
     */
    public static function getWebGlassSettings()
    {
        $sRaw = trim((string)getParam('sys_design_glass_web'));
        if($sRaw === '')
            return [];

        $aDecoded = json_decode($sRaw, true);
        if(!is_array($aDecoded))
            return [];

        $aConfig = self::sanitizeWebGlassSettings($aDecoded);
        return $aConfig == self::getWebGlassDefaults() ? [] : $aConfig;
    }

    /**
     * Encode sanitized Web Liquid Glass config for `sys_design_glass_web` ('' when matching defaults).
     */
    public static function encodeWebGlassSettings($aInput)
    {
        $aConfig = self::sanitizeWebGlassSettings($aInput);
        if($aConfig == self::getWebGlassDefaults())
            return '';

        return json_encode($aConfig);
    }

    public static function getAspectRatioDefault($sType)
    {
        return in_array($sType, ['logo', 'logo_dark']) ? self::$fLogoAspectRatioDefault : self::$fMarkAspectRatioDefault;
    }

    public function getSiteLogo()
    {
    	return $this->getSiteLogoParam('logo');
    }
    
    public function getSiteLogoDark()
    {
    	return $this->getSiteLogoParam('logo_dark');
    }

    public function getSiteLogoUrl($iFileId = 0, $bOriginal = true)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteLogo()))
            return false;

        if($bOriginal)
            return BxDolStorage::getObjectInstance($this->sLogoStorage)->getFileUrlById($iFileId);

        $aParams = [];
        if(($iLogoWidth = (int)$this->getSiteLogoWidth()) > 0)
            $aParams['x'] = $iLogoWidth;

        if(($iLogoHeight = (int)$this->getSiteLogoHeight()) > 0)
            $aParams['y'] = $iLogoHeight;

        $oTranscoder = BxDolTranscoder::getObjectInstance($this->sLogoTranscoder);
        if(!$oTranscoder)
            return false;

        if(!empty($aParams))
            $sFileUrl = BX_DOL_URL_ROOT . bx_append_url_params('image_transcoder.php', array_merge(array('o' => $this->sLogoTranscoder, 'h' => $iFileId), $aParams, array('s' => $oTranscoder->getHandlerSignature($iFileId))));
        else
            $sFileUrl = $oTranscoder->getFileUrl($iFileId);

        return !empty($sFileUrl) ? $sFileUrl : false;
    }
    
    /**
     * Public, signed URL of a logo image scaled to a height, for places a private file's link
     * would expire (emails): Designer stores the originals as private files.
     * @param $iFileId logo file id
     * @param $iHeight height in pixels, the width follows
     * @return string|false
     */
    public function getSiteLogoUrlScaled($iFileId, $iHeight)
    {
        $oTranscoder = BxDolTranscoder::getObjectInstance($this->sLogoTranscoder);
        if(!$iFileId || !$oTranscoder)
            return false;

        return BX_DOL_URL_ROOT . bx_append_url_params('image_transcoder.php', [
            'o' => $this->sLogoTranscoder,
            'h' => (int)$iFileId,
            'y' => (int)$iHeight,
            's' => $oTranscoder->getHandlerSignature($iFileId)
        ]);
    }

    public function getSiteLogoDarkUrl($iFileId = 0, $bOriginal = true)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteLogoDark()))
            return false;

        return $this->getSiteLogoUrl($iFileId, $bOriginal);
    }

    public function getSiteMark()
    {
    	return $this->getSiteLogoParam('mark');
    }

    public function getSiteMarkDark()
    {
    	return $this->getSiteLogoParam('mark_dark');
    }

    public function getSiteMarkUrl($iFileId = 0, $bOriginal = true)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteMark()))
            return false;

        return $this->getSiteLogoUrl($iFileId, $bOriginal);
    }

    public function getSiteMarkDarkUrl($iFileId = 0, $bOriginal = true)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteMarkDark()))
            return false;

        return $this->getSiteLogoUrl($iFileId, $bOriginal);
    }

    public function getSiteLogoInfo($iFileId = 0)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteLogo())) 
            return false;

        return BxDolStorage::getObjectInstance($this->sLogoStorage)->getFile($iFileId);
    }

    public function getSiteLogoDarkInfo($iFileId = 0)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteLogoDark()))
            return false;

        return $this->getSiteLogoInfo($iFileId);
    }

    public function getSiteMarkInfo($iFileId = 0)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteMark()))
            return false;

        return $this->getSiteLogoInfo($iFileId);
    }

    public function getSiteMarkDarkInfo($iFileId = 0)
    {
        if(!$iFileId && !($iFileId = (int)$this->getSiteMarkDark()))
            return false;

        return $this->getSiteLogoInfo($iFileId);
    }

    public function getSiteLogoAlt()
    {
    	return $this->getSiteLogoParam('logo_alt');
    }

    public function getSiteLogoWidth()
    {
    	return ($iResult = $this->getSiteLogoValue('logo_width')) !== false ? $iResult : 0;
    }

    public function getSiteLogoDarkWidth()
    {
        return ($iResult = $this->getSiteLogoValue('logo_dark_width')) !== false ? $iResult : 0;
    }

    public function getSiteLogoHeight()
    {
        return ($iResult = $this->getSiteLogoValue('logo_height')) !== false ? $iResult : 0;
    }
    
    public function getSiteLogoDarkHeight()
    {
        return ($iResult = $this->getSiteLogoValue('logo_dark_height')) !== false ? $iResult : 0;
    }

    /**
     * Width / height of an uploaded logo image (logo, logo_dark, mark, mark_dark), 0 when it isn't known.
     */
    public function getSiteLogoAspectRatio($sType = 'logo')
    {
        $fResult = (float)$this->getSiteLogoValue($sType . '_aspect_ratio');
        return $fResult > 0 ? $fResult : 0.0;
    }

    public function getSiteMarkWidth()
    {
    	return ($iResult = $this->getSiteLogoValue('mark_width')) !== false ? $iResult : 0;
    }

    public function getSiteMarkDarkWidth()
    {
        return ($iResult = $this->getSiteLogoValue('mark_dark_width')) !== false ? $iResult : 0;
    }

    public function getSiteMarkHeight()
    {
        return ($iResult = $this->getSiteLogoValue('mark_height')) !== false ? $iResult : 0;
    }

    public function getSiteMarkDarkHeight()
    {
        return ($iResult = $this->getSiteLogoValue('mark_dark_height')) !== false ? $iResult : 0;
    }

    /**
     * Intrinsic size of a local image file, for the width and height attributes of a logo image:
     * with them the browser reserves the logo's space before the file arrives.
     * An SVG gives its width and height attributes, else its viewBox; other images their pixel size.
     * @param string $sPath absolute file path
     * @return array [width, height] in pixels, [] when it isn't known
     */
    public static function getImageFileSize($sPath)
    {
        static $aCache = [];

        if(!is_string($sPath) || $sPath === '') {
            return [];
        }
        if(!isset($aCache[$sPath])) {
            $aCache[$sPath] = is_file($sPath) && is_readable($sPath) ? static::_readImageFileSize($sPath) : [];
        }

        return $aCache[$sPath];
    }

    protected static function _readImageFileSize($sPath)
    {
        // Stored files may have no extension: an image getimagesize can't read is tried as SVG.
        if(!preg_match('/\.svg$/i', $sPath)) {
            $a = @getimagesize($sPath);
            if($a && $a[0] > 0 && $a[1] > 0)
                return [(int)$a[0], (int)$a[1]];
        }

        $sHead = (string)file_get_contents($sPath, false, null, 0, 4096);
        if(!preg_match('/<svg\b[^>]*>/i', $sHead, $aMatch)) {
            return [];
        }

        $sTag = $aMatch[0];
        $fWidth = static::_getSvgLength($sTag, 'width');
        $fHeight = static::_getSvgLength($sTag, 'height');
        if((!$fWidth || !$fHeight) && preg_match('/\sviewBox\s*=\s*["\']\s*[-0-9.]+[\s,]+[-0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)\s*["\']/i', $sTag, $a)) {
            $fWidth = (float)$a[1];
            $fHeight = (float)$a[2];
        }

        return $fWidth > 0 && $fHeight > 0 ? [(int)round($fWidth), (int)round($fHeight)] : [];
    }

    /**
     * Width / height of an image in the logo storage (Studio > Designer > Logo and the templates' own logo settings).
     * The stored file is read from the disk; a storage engine that keeps files elsewhere (S3) is downloaded once.
     * The site's own URL is never requested: that fails in Docker, behind a CDN or basic auth.
     * @param int $iFileId file id in the logo storage
     * @return float the ratio, 0 when it isn't known
     */
    public static function getLogoFileAspectRatio($iFileId)
    {
        $iFileId = (int)$iFileId;
        $oStorage = BxDolStorage::getObjectInstance('sys_images_custom');
        if(!$iFileId || !$oStorage || !($aFile = $oStorage->getFile($iFileId)))
            return 0.0;

        $aSize = [];
        if(($sPath = $oStorage->getFileLocalPath($iFileId)))
            $aSize = static::getImageFileSize($sPath);
        else if(($sUrl = $oStorage->getFileUrlById($iFileId)) && ($sData = bx_file_get_contents($sUrl, [], 'get', [], $sHttpCode, [], 10)) !== false) {
            $sExt = preg_replace('/[^a-z0-9]/', '', strtolower((string)$aFile['ext']));
            $sTmp = BX_DIRECTORY_PATH_TMP . 'logo_size_' . $iFileId . '_' . genRndPwd(8, false) . ($sExt !== '' ? '.' . $sExt : '');
            if(file_put_contents($sTmp, $sData) !== false) {
                $aSize = static::_readImageFileSize($sTmp);
                @unlink($sTmp);
            }
        }

        return !empty($aSize) ? $aSize[0] / $aSize[1] : 0.0;
    }

    /**
     * An absolute length (unitless or px) of an SVG root tag attribute, 0 for none or a relative one.
     */
    protected static function _getSvgLength($sTag, $sAttr)
    {
        return preg_match('/\s' . $sAttr . '\s*=\s*["\']\s*([0-9]*\.?[0-9]+)\s*(px)?\s*["\']/i', $sTag, $a) ? (float)$a[1] : 0;
    }

    /**
     * Width and height attributes for a logo image shown at the given CSS size.
     * When the CSS sets the height only, the width attribute gives the aspect ratio and the CSS width becomes auto.
     * @param array $aIntrinsic [width, height] from getImageFileSize, or []
     * @param int $iWidth CSS width in pixels, 0 when not set
     * @param int $iHeight CSS height in pixels, 0 when not set
     * @return array ['attrs' => 'width="" height=""' or '', 'style' => extra CSS]
     */
    public static function getLogoSizeAttrs($aIntrinsic, $iWidth, $iHeight)
    {
        if($iWidth > 0 && $iHeight > 0) {
            return ['attrs' => 'width="' . (int)$iWidth . '" height="' . (int)$iHeight . '"', 'style' => ''];
        }

        if(empty($aIntrinsic) || count($aIntrinsic) != 2 || $aIntrinsic[0] <= 0 || $aIntrinsic[1] <= 0) {
            return ['attrs' => '', 'style' => ''];
        }

        $sStyle = '';
        if($iWidth > 0) {
            $sStyle = 'height:auto;';
        }
        elseif($iHeight > 0) {
            $sStyle = 'width:auto;';
        }

        return [
            'attrs' => 'width="' . (int)$aIntrinsic[0] . '" height="' . (int)$aIntrinsic[1] . '"',
            'style' => $sStyle
        ];
    }

    /**
     * Where each logo image of the current template comes from. See getLogoSources.
     * @param callable|null $fBuiltinUrl the URL of a built-in image by its file name, '' when the template has none
     * @return array
     */
    public function getSiteLogoSources($fBuiltinUrl = null)
    {
        return static::getLogoSources(is_array($this->aParams) ? $this->aParams : [], $fBuiltinUrl);
    }

    /**
     * Where each logo image of a template comes from, in the order its header looks for them:
     * 1. the file uploaded in the template's own logo settings,
     * 2. the file uploaded in Studio > Designer > Logo,
     * 3. SVG code (the template's, then Designer's),
     * 4. the template's built-in image.
     * The dark logo and the mark fall back to built-in images only while the logo itself does, and the
     * dark mark only while the mark does, so an upload is never paired with a built-in counterpart.
     *
     * @param array $aTemplateParams the template's logo option names (its config's getLogoParams()), [] for none
     * @param callable|null $fBuiltinUrl the URL of a built-in image by its file name, '' when the template has none
     * @return array by type (logo, logo_dark, mark, mark_dark): ['source' => LOGO_SOURCE_*, 'file_id' => int, 'url' => string, 'code' => string]
     */
    public static function getLogoSources($aTemplateParams, $fBuiltinUrl = null)
    {
        $oStorage = BxDolStorage::getObjectInstance('sys_images_custom');

        $aResult = [];
        foreach(self::$aLogoBuiltins as $sType => $sBuiltin) {
            $aResult[$sType] = ['source' => self::LOGO_SOURCE_NONE, 'file_id' => 0, 'url' => '', 'code' => ''];

            list($sSource, $sValue) = static::getLogoSourceValue($aTemplateParams, $sType);
            $sUrl = $sSource != self::LOGO_SOURCE_NONE ? $oStorage->getFileUrlById((int)$sValue) : '';
            if($sUrl) {
                $aResult[$sType] = ['source' => $sSource, 'file_id' => (int)$sValue, 'url' => $sUrl, 'code' => ''];
                continue;
            }

            // The dark mark follows the mark, everything else the logo.
            $sBase = $sType == 'mark_dark' ? 'mark' : 'logo';
            if($sType != 'logo' && $aResult[$sBase]['source'] != self::LOGO_SOURCE_BUILTIN)
                continue;

            $sUrl = is_callable($fBuiltinUrl) ? (string)call_user_func($fBuiltinUrl, $sBuiltin) : '';
            if($sUrl != '')
                $aResult[$sType] = ['source' => self::LOGO_SOURCE_BUILTIN, 'file_id' => 0, 'url' => $sUrl, 'code' => ''];
        }

        foreach(['logo' => 'logo_dark', 'mark' => 'mark_dark'] as $sType => $sTypeDark)
            static::applyLogoSourceCode($aResult, $aTemplateParams, $sType, $sTypeDark);

        return $aResult;
    }

    /**
     * The value of a logo option: the template's own when it is set, else Designer's (sys_site_*).
     * @return array [LOGO_SOURCE_TEMPLATE | LOGO_SOURCE_SYSTEM | LOGO_SOURCE_NONE, value]
     */
    protected static function getLogoSourceValue($aTemplateParams, $sName)
    {
        if(!empty($aTemplateParams[$sName])) {
            $sValue = getParam($aTemplateParams[$sName]);
            if($sValue != '' && $sValue !== '0')
                return [self::LOGO_SOURCE_TEMPLATE, $sValue];
        }

        $sValue = getParam('sys_site_' . $sName);
        if($sValue != '' && $sValue !== '0')
            return [self::LOGO_SOURCE_SYSTEM, $sValue];

        return [self::LOGO_SOURCE_NONE, ''];
    }

    /**
     * SVG code stands in for an image that is not uploaded (built-in or missing), in both modes,
     * for templates with an SVG code setting of their own.
     */
    protected static function applyLogoSourceCode(&$aResult, $aTemplateParams, $sType, $sTypeDark)
    {
        if(!in_array($aResult[$sType]['source'], [self::LOGO_SOURCE_BUILTIN, self::LOGO_SOURCE_NONE]))
            return;

        if(!empty($aTemplateParams) && !isset($aTemplateParams[$sType . '_inline']))
            return;

        list($sSource, $sCode) = static::getLogoSourceValue($aTemplateParams, $sType . '_inline');
        if($sSource == self::LOGO_SOURCE_NONE)
            return;

        $aResult[$sType] = ['source' => self::LOGO_SOURCE_INLINE, 'file_id' => 0, 'url' => '', 'code' => $sCode, 'code_source' => $sSource];
        $aResult[$sTypeDark] = ['source' => self::LOGO_SOURCE_NONE, 'file_id' => 0, 'url' => '', 'code' => ''];
    }

    public function getSiteLogoParam($sName, $bGetSystem = false)
    {
    	if(!empty($this->aParams[$sName]) && !$bGetSystem) {
            $sResult = getParam($this->aParams[$sName]);
            if(!empty($sResult))
                return $sResult;
    	}

    	return getParam('sys_site_' . $sName);
    }

    protected function getSiteLogoValue($sName)
    {
        return isset($this->aValues[$sName]) ? $this->aValues[$sName] : false;
    }

    /**
     * The web app manifest fields set in Studio > Designer > PWA (sys_pwa_manifest_*): for each, the saved value,
     * the default an empty one takes, and the one in use. The manifest, the theme-color meta tag and Studio all read this.
     * @return array name => ['value' => ..., 'default' => ..., 'used' => ...]
     */
    public static function getPwaSettings()
    {
        $sName = trim(getParam('site_title'));
        if($sName === '')
            $sName = parse_url(BX_DOL_URL_ROOT, PHP_URL_HOST);

        $aDefaults = [
            'name' => $sName,
            'short_name' => '', // the app name in use, shortened: set below
            'description' => '',
            'background_color' => '#ffffff',
            'theme_color' => self::getTemplateThemeColor(),
        ];

        $aResult = [];
        foreach($aDefaults as $sKey => $sDefault) {
            if($sKey == 'short_name')
                $sDefault = self::getPwaShortName($aResult['name']['used']);

            $sValue = trim((string)getParam('sys_pwa_manifest_' . $sKey));
            $aResult[$sKey] = ['value' => $sValue, 'default' => $sDefault, 'used' => $sValue !== '' ? $sValue : $sDefault];
        }

        return $aResult;
    }

    /**
     * A name that fits under a home screen icon (about 12 characters): the name itself, its first word, or its start.
     */
    public static function getPwaShortName($sName)
    {
        $iMax = 12;
        if(get_mb_len($sName) <= $iMax)
            return $sName;

        $aWords = preg_split('/\s+/u', $sName);
        if(!empty($aWords[0]) && get_mb_len($aWords[0]) <= $iMax)
            return $aWords[0];

        return get_mb_substr($sName, 0, $iMax);
    }

    /**
     * The theme color the site's template sets in its _header_meta.html, the one browsers use when Designer sets none.
     */
    public static function getTemplateThemeColor()
    {
        $sMeta = BxDolTemplate::getInstance()->getHtml('_header_meta.html');
        if(is_string($sMeta) && preg_match('/name="theme-color"\s+content="(#[0-9a-fA-F]{3,8})"/', $sMeta, $aMatch))
            return strtolower($aMatch[1]);

        return '#ffffff';
    }
}

/** @} */
