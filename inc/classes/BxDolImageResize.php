<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

use Intervention\Image\Decoders\BinaryImageDecoder;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;

define('IMAGE_ERROR_SUCCESS', 0); ///< operation was successfull
define('IMAGE_ERROR_WRONG_TYPE', 2); ///< operation failed, most probably because incorrect image format(or not image file) was provided

class BxDolImageResize extends BxDolFactory implements iBxDolSingleton
{
    protected $w = 64, $h = 64; ///< size of destination image
    protected $_isAutoCrop = false;
    protected $_iJpegQuality = 90; ///< jpeg quality
    protected $_isSquareResize = false; ///< use smart resize, destination image will be exact Width x Height size
    protected $_isUseGD; ///< use GD library or command line ImagMagic utilites
    protected $_oManager; ///< Intervention Image Manager
    protected $_sError; ///< Intervention Image Manager error string
    protected $_bRemoveTransparency = false; ///< remove transparency from images during resizing
    protected $_sRemoveTransparencyFillColor = '#ffffff'; ///< when removing transparency - fill with this color

    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error ('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();

        $this->_isUseGD = getParam('enable_gd') == 'on' && extension_loaded('gd') ? true : false;

        // Keep the original dimensions until resize. Transcoders produce still images.
        $aOptions = ['autoOrientation' => false, 'decodeAnimation' => false, 'strip' => true];
        $this->_oManager = $this->_isUseGD ? ImageManager::gd(...$aOptions) : ImageManager::imagick(...$aOptions);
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
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolImageResize();

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    function getManager ()
    {
        return $this->_oManager;
    }

    function getError ()
    {
        return $this->_sError;
    }

    function isAllowedImage ($sSrcImage)
    {
        try {
            $this->_readImage($sSrcImage);
        }
        catch (Exception $e) {
            return false;
        }

        return true;
    }

    function resize ($mixedImage, $sDstImage = '')
    {
        if (is_array($mixedImage)) {
            $aRet = array();
            foreach ($mixedImage as $s) {
                $aRet[] = $this->_resize ($s, $s);
            }
            return $aRet;
        } else {
            return $this->_resize ($mixedImage, $sDstImage);
        }
    }

    function applyWatermark ($mixedImage, $sDstImage, $sWtrImage, $iTransparency, $sPosition = 'bottom-right', $sPositionOffsetX = 0, $sPositionOffsetY = 0, $sScaleFactor = 0.2 )
    {
        if (is_array($mixedImage)) {
            $aRet = array();
            foreach ($mixedImage as $s)
                $aRet[] = $this->_applyWatermark ($s, $s, $sWtrImage, $iTransparency, $sPosition, $sPositionOffsetX, $sPositionOffsetY, $sScaleFactor);
            return $aRet;
        } else {
            return $this->_applyWatermark ($mixedImage, $sDstImage, $sWtrImage, $iTransparency, $sPosition, $sPositionOffsetX, $sPositionOffsetY, $sScaleFactor);
        }
    }

    function grayscale ($mixedImage, $sDstImage = '')
    {
        if (is_array($mixedImage)) {
            $aRet = array();
            foreach ($mixedImage as $s) {
                $aRet[] = $this->_grayscale ($s, $s);
            }
            return $aRet;
        } else {
            return $this->_grayscale ($mixedImage, $sDstImage);
        }
    }

    function setSize ($w, $h)
    {
        $this->w = $w;
        $this->h = $h;
    }

    function removeCropOptions ()
    {
        $this->_isAutoCrop = false;
    }

    /**
     * Crop image to destination size with filling whole area of destination size
     */
    function setAutoCrop ($b)
    {
        $this->_isAutoCrop = $b;
    }

    function setJpegQuality ($i)
    {
        $this->_iJpegQuality = $i;
    }

    public function getJpegQuality ()
    {
        return $this->_iJpegQuality;
    }

    function setSquareResize ($b)
    {
        $this->_isSquareResize = ($b ? true : false);
    }

    function isUsedGD ()
    {
        return $this->_isUseGD;
    }

    static function getImageSize($sPath)
    {
        $o = self::getInstance();
        return $o->_getImageSize($sPath);
    }

    function _getImageSize($sPath)
    {
        $this->_sError = '';
        try {        
            $o = $this->_readImage($sPath);
        } 
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return false;
        }

        // API v2 only: the size the image is shown at. Resized copies are oriented (see
        // _resize), so a photo whose EXIF Orientation turns it a quarter (5 to 8) is shown with
        // its sides swapped. The site and API v1 get (and store) the file's own size, as they
        // always did.
        if (bx_is_api_v2() && self::isQuarterTurn($this->_getOrientation($o)))
            return array ('w' => $o->height(), 'h' => $o->width());

        return array ('w' => $o->width(), 'h' => $o->height());
    }

    /**
     * Whether an EXIF Orientation value turns the image a quarter, so that it is shown with its
     * width and height swapped.
     */
    public static function isQuarterTurn($iOrientation)
    {
        return $iOrientation >= 5 && $iOrientation <= 8;
    }

    // Image v3 has no URL decoder. A remote response must be decoded as bytes, never as a path.
    protected function _readImage($sSource)
    {
        if (!is_string($sSource) || $sSource === '')
            throw new DecoderException('Missing image source');

        if (!preg_match('~^https?://~i', $sSource))
            return $this->_oManager->read($sSource);

        $sData = bx_file_get_contents($sSource);
        if ($sData === false)
            throw new DecoderException('Could not read the remote image');

        return $this->_oManager->read($sData, BinaryImageDecoder::class);
    }

    protected function _getOrientation($o)
    {
        return $o->origin()->filePath() ? (int)$o->exif('IFD0.Orientation') : 0;
    }

    function getExifInfo($sSrcImage, $bCreateLocalFileIfUrl = true)
    {
        $this->_sError = '';
        if (!function_exists('exif_read_data') || !is_string($sSrcImage) || $sSrcImage === '')
            return false;

        // Use the same flat EXIF format as v2 (including COMPUTED and COMMENT) without decoding all pixels.
        $sTmp = false;
        try {
            if (preg_match('~^https?://~i', $sSrcImage)) {
                if (!$bCreateLocalFileIfUrl)
                    return $this->_getRemoteExif($sSrcImage);

                $sTmp = tempnam(BX_DIRECTORY_PATH_TMP, 'exif');
                if (!$sTmp || !bx_file_get_contents($sSrcImage, sSaveTo: $sTmp))
                    return false;
                $sSrcImage = $sTmp;
            }

            if (!stream_is_local($sSrcImage) || !is_file($sSrcImage))
                return false;
            return @exif_read_data($sSrcImage);
        }
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return false;
        }
        finally {
            if ($sTmp && is_file($sTmp))
                unlink($sTmp);
        }
    }

    private function _getRemoteExif($sUrl)
    {
        $sData = bx_file_get_contents($sUrl);
        if ($sData === false || !($rStream = fopen('php://memory', 'w+b')))
            return false;
        try {
            fwrite($rStream, $sData);
            rewind($rStream);
            return @exif_read_data($rStream);
        }
        finally {
            fclose($rStream);
        }
    }

    function getAverageColor($sSrcImage)
    {
        $this->_sError = '';
        try {
            $a = $this->_readImage($sSrcImage)
                ->resize(1, 1)
                ->pickColor(0, 0)->toArray();

            return array('r' => $a[0], 'g' => $a[1], 'b' => $a[2]);
        }
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return false;
        }
    }

    // private functions are below -------------------------------

    function _grayscale ($sSrcImage, $sDstImage = '')
    {
        $this->_sError = '';
        try {
            $this->_readImage($sSrcImage)
                ->greyscale()
                ->save($sDstImage ?: $sSrcImage, quality: $this->_iJpegQuality);

            chmod($sDstImage ? $sDstImage : $sSrcImage, BX_DOL_FILE_RIGHTS);
        }
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return IMAGE_ERROR_WRONG_TYPE;
        }

        return IMAGE_ERROR_SUCCESS;
    }

    function _removeTransparency ($oImg)
    {
        return $oImg->blendTransparency($this->_sRemoveTransparencyFillColor);
    }

    function _resize ($sSrcImage, $sDstImage = '')
    {
        $this->_sError = '';
        try {
            $oImg = $this->_readImage($sSrcImage)->orient();
            if ($this->_bRemoveTransparency)
                $oImg = $this->_removeTransparency($oImg);

            if ($this->_isAutoCrop || $this->_isSquareResize)
                $oImg->cover($this->w, $this->_isSquareResize ? $this->w : ($this->h ?? $this->w));
            else
                $oImg->scaleDown($this->w, $this->h);

            $oImg->save($sDstImage ?: $sSrcImage, quality: $this->_iJpegQuality);
            chmod($sDstImage ? $sDstImage : $sSrcImage, BX_DOL_FILE_RIGHTS);
        }
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return IMAGE_ERROR_WRONG_TYPE;
        }

        return IMAGE_ERROR_SUCCESS;
    }

    function _applyWatermark( $sSrcImage, $sDstImage, $sWtrImage, $iTransparency, $sPosition = 'bottom-right', $sPositionOffsetX = 0, $sPositionOffsetY = 0, $sScaleFactor = 0.2)
    {
        $this->_sError = '';
        try {
            $oImageOrig = $this->_readImage($sSrcImage);

            $oWatermark = $this->_readImage($sWtrImage)->scaleDown(
                max(1, (int)round($oImageOrig->width() * $sScaleFactor)),
                max(1, (int)round($oImageOrig->height() * $sScaleFactor))
            );
            $oImageOrig->place($oWatermark, $sPosition, $sPositionOffsetX, $sPositionOffsetY, $iTransparency)
                ->save($sDstImage ?: $sSrcImage, quality: $this->_iJpegQuality);

            chmod($sDstImage ? $sDstImage : $sSrcImage, BX_DOL_FILE_RIGHTS);
        }
        catch (Exception $e) {
            $this->_sError = $e->getMessage();
            return IMAGE_ERROR_WRONG_TYPE;
        }

        return IMAGE_ERROR_SUCCESS;        
    }
}

/** @} */
