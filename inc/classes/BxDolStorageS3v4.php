<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * File storage in Amazon S3 with signature v4 authorisation.
 * @see BxDolStorage
 */
class BxDolStorageS3v4 extends BxDolStorageS3
{
    private $_oDownloadClient;

    protected function init ($aObject)
    {
        require_once(BX_DIRECTORY_PATH_PLUGINS . 'unacms/amazon-s3-php-class-hmac-v2/S3.php');
        require_once(BX_DIRECTORY_PATH_PLUGINS . 'tpyo/amazon-s3-php-class/S3.php'); // HMAC v4
        $this->_s3 = new S3v4\S3(
            getParam('sys_storage_s3_access_key'), 
            getParam('sys_storage_s3_secret_key'), 
            $this->_bSSL, 
            $this->_sEndpoint ? $this->_sEndpoint : 's3.amazonaws.com',
            getParam('sys_storage_s3_region')
        );
        if ($this->_bSSL && getParam('sys_curl_ssl_allow_untrusted'))
             $this->_s3->setSSL($this->_bSSL, false);
        $this->_s3->setExceptions(true);
    }

    /** The upload library still uses v2 for its getAuthenticatedURL method. */
    protected function getAuthenticatedFileUrl($sFileLocation)
    {
        $iLifetime = (int)$this->_aObject['token_life'];
        if ($iLifetime <= 0) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_ENGINE_GET);
            return false;
        }

        try {
            $oClient = $this->_oDownloadClient ??= $this->createDownloadClient();
            $oCommand = $oClient->getCommand('GetObject', [
                'Bucket' => $this->_sBucket,
                'Key' => $sFileLocation,
            ]);
            return (string)$oClient->createPresignedRequest($oCommand, '+' . $iLifetime . ' seconds')->getUri();
        } catch (Exception) {
            // Signing errors must not expose the request or fall back to a public URL.
            $this->setErrorCode(BX_DOL_STORAGE_ERR_ENGINE_GET);
            return false;
        }
    }

    private function createDownloadClient()
    {
        $sScheme = $this->_bSSL ? 'https' : 'http';
        $aOptions = [
            'version' => '2006-03-01',
            'region' => $this->_s3->getRegion(),
            'scheme' => $sScheme,
            'signature_version' => 'v4',
            'credentials' => [
                'key' => getParam('sys_storage_s3_access_key'),
                'secret' => getParam('sys_storage_s3_secret_key'),
            ],
        ];

        if ($this->_sDomain) {
            $aOptions['endpoint'] = $sScheme . '://' . $this->_sDomain;
            $aOptions['bucket_endpoint'] = true;
            $aOptions['use_path_style_endpoint'] = true;
        } elseif ($this->_sEndpoint)
            $aOptions['endpoint'] = $sScheme . '://' . $this->_sEndpoint;

        return new Aws\S3\S3Client($aOptions);
    }
}

/** @} */
