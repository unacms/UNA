<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Upload files using AJAX uploader with multiple files selection support (without flash),
 * it works in Firefox and WebKit(Safari, Chrome) browsers only, but has fallback for other browsers (IE, Opera).
 * @see BxDolUploader
 */
class BxBaseUploaderHTML5 extends BxDolUploader
{
    protected $_sDivId; ///< div id where upload button will be placed
    protected $_sFocusDivId;
    protected $_sProgressDivId;
    protected $_sLangJsUrl;

    public function __construct ($aObject, $sStorageObject, $sUniqId, $oTemplate)
    {
        parent::__construct($aObject, $sStorageObject, $sUniqId, $oTemplate);

        $this->_sDivId = 'bx-form-input-files-' . $sUniqId . '-div-' . $this->_aObject['object'];
        $this->_sFocusDivId = 'bx-form-input-files-' . $sUniqId . '-focus-' . $this->_aObject['object'];
        $this->_sProgressDivId = 'bx-form-input-files-' . $sUniqId . '-progress';

        $this->_sButtonTemplate = 'uploader_button_html5.html';
        $this->_sJsTemplate = 'uploader_button_html5_js.html';
        $this->_sUploaderFormTemplate = 'uploader_form_html5.html';

        $aUploaderLangs = [
            'am-et' => 1, 'ar-ar' => 1, 'az-az' => 1, 'ca-ca' => 1, 'cs-cz' => 1, 
            'da-dk' => 1, 'de-de' => 1, 'el-el' => 1, 'en-en' => 1, 'es-es' => 1, 
            'et-ee' => 1, 'fa_ir' => 1, 'fi-fi' => 1, 'fr-fr' => 1, 'he-he' => 1, 
            'hr-hr' => 1, 'hu-hu' => 1, 'id-id' => 1, 'it-it' => 1, 'ja-ja' => 1, 
            'km-km' => 1, 'ko-kr' => 1, 'ku-ckb' => 1, 'lt-lt' => 1, 'lv-lv' => 1, 
            'nl-nl' => 1, 'no_nb' => 1, 'pl-pl' => 1, 'pt-br' => 1, 'pt-pt' => 1, 
            'ro-ro' => 1, 'ru-ru' => 1, 'sk-sk' => 1, 'sv_se' => 1, 'tr-tr' => 1, 
            'uk-ua' => 1, 'vi-vi' => 1, 'zh-cn' => 1, 'zh-tw' => 1
        ];
        $sUploaderLang = bx_lang_code() . '-' . bx_lang_country();
        if(!isset($aUploaderLangs[$sUploaderLang]))
            $sUploaderLang = 'en-en';

        $this->_sLangJsUrl = $this->_oTemplate->getJsUrlWithRevision('filepond/locale/' . $sUploaderLang . '.js');

        $this->addJs([
            'filepond/filepond.min.js',
            'filepond/filepond-plugin-image-preview.min.js',
            'filepond/filepond-plugin-image-transform.min.js',
            'filepond/filepond-plugin-image-crop.min.js',
            'filepond/filepond-plugin-image-resize.min.js',
            'filepond/filepond-plugin-file-validate-size.min.js',
            'filepond/filepond-plugin-file-validate-type.min.js',
        ]);

        $this->addCss([
            BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'filepond/|filepond.min.css',
            BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'filepond/|filepond-plugin-image-preview.min.css',
        ]);
    }

    public function getUploaderJs($mixedGhostTemplate, $isMultiple = true, $aParams = array(), $bDynamic = false)
    {
        $s = parent::getUploaderJs($mixedGhostTemplate, $isMultiple, $aParams, $bDynamic);
        $s .= '
            <script type="module">
                import locale from "' . $this->_sLangJsUrl . '";
                window.glFilepondLocale = locale;
                if ("undefined" !== typeof(FilePond))
                    FilePond.setOptions(locale);
            </script>';
        return $s;
    }
    /**
     * Get uploader button title
     */
    public function getUploaderButtonTitle($mixed = false)
    {
        if (is_string($mixed))
            return $mixed;
        elseif (is_array($mixed) && isset($mixed['HTML5']))
            return $mixed['HTML5'];
        else
            return _t('_sys_uploader_html5_button_name');
    }
    
    /**
     * Show uploader button.
     * @return HTML string
     */
    public function getUploaderButton($aParams = array())
    {
        $iResizeWidth = (int)getParam('client_image_resize_width');
        $iResizeHeight = (int)getParam('client_image_resize_height');
        $sAcceptedFiles = $this->getAcceptedFilesExtensions();

        $iContentId = $aParams['content_id'];
        $isPrivate  = $aParams['storage_private'];
        
        $aParams = array_merge(
            $aParams,
            [
                'form_container_id' => $this->_sFormContainerId,
                'errors_container_id' => $this->_sErrorsContainerId,
                'uploader_instance_name' => $this->getNameJsInstanceUploader(),
                'restrictions_text' => $this->getRestrictionsText(),
                'div_id' => $this->_sDivId,
                'focus_div_id' => $this->_sFocusDivId,
                'progress_div_id' => $this->_sProgressDivId,
                'content_id' => $iContentId,
                'storage_private' => $isPrivate,
                'upload_part_size' => $this->getUploadPartSize(),
                'max_file_size' => $this->getMaxUploadFileSize(),
                'accepted_files' => null === $sAcceptedFiles ? 'null' : "'" . bx_js_string($sAcceptedFiles) . "'",
                'resize_width' => $iResizeWidth ? $iResizeWidth : 'null',
                'resize_height' => $iResizeHeight ? $iResizeHeight : 'null',
                'resize_method' => $iResizeWidth && $iResizeHeight ? "'contain'" : 'null',
            ]
        );
        return $this->_oTemplate->parseHtmlByName(isset($aParams['button_template']) ? $aParams['button_template'] : $this->_sButtonTemplate, $aParams);
    }

    public function getUploaderJsParams(){
        $iResizeWidth = (int)getParam('client_image_resize_width');
        $iResizeHeight = (int)getParam('client_image_resize_height');
        $sAcceptedFiles = $this->getAcceptedFilesExtensions();
        return [
            'upload_part_size' => $this->getUploadPartSize(),
            'max_file_size' => $this->getMaxUploadFileSize(),
            'accepted_files' => null === $sAcceptedFiles ? 'null' : "'" . bx_js_string($sAcceptedFiles) . "'",
            'resize_width' => $iResizeWidth ? $iResizeWidth : 'null',
            'resize_height' => $iResizeHeight ? $iResizeHeight : 'null',
            'resize_method' => $iResizeWidth && $iResizeHeight ? "'contain'" : 'null',
        ];
    }                                     
    
    /**
     * Show uploader form.
     * @return HTML string
     */
    public function getUploaderForm($isMultiple = true, $iContentId = false, $isPrivate = true)
    {
        $iResizeWidth = (int)getParam('client_image_resize_width');
        $iResizeHeight = (int)getParam('client_image_resize_height');
        $sAcceptedFiles = $this->getAcceptedFilesExtensions();
        return $this->_oTemplate->parseHtmlByName($this->_sUploaderFormTemplate, array(
            'form_container_id' => $this->_sFormContainerId,
            'errors_container_id' => $this->_sErrorsContainerId,
            'uploader_instance_name' => $this->getNameJsInstanceUploader(),
            'restrictions_text' => $this->getRestrictionsText(),
            'div_id' => $this->_sDivId,
            'focus_div_id' => $this->_sFocusDivId,
            'content_id' => $iContentId,
            'storage_private' => $isPrivate,
            'upload_part_size' => $this->getUploadPartSize(),
            'max_file_size' => $this->getMaxUploadFileSize(),
            'accepted_files' => null === $sAcceptedFiles ? 'null' : "'" . bx_js_string($sAcceptedFiles) . "'",
            'resize_width' => $iResizeWidth ? $iResizeWidth : 'null',
            'resize_height' => $iResizeHeight ? $iResizeHeight : 'null',
            'resize_method' => $iResizeWidth && $iResizeHeight ? "'contain'" : 'null',
        ));
    }

    // Studio settings belong to the site, while the staging slot always
    // belongs to the authenticated user who is uploading the file.
    protected function getUploadOwner($iProfileId)
    {
        return $iProfileId;
    }

    protected function getUploadPartSize()
    {
        return !$this->_bIsApi && bx_get_logged_profile_id() && self::isUploadTokenEnabled() ? BxDolUploadChunks::partSize() : 0;
    }

    private function getUploadPartParams()
    {
        $iOffset = filter_var($_POST['chunk_offset'] ?? null, FILTER_VALIDATE_INT);
        $iTotal = filter_var($_POST['chunk_total'] ?? null, FILTER_VALIDATE_INT);
        $sId = $_POST['chunk_id'] ?? '';
        $bCancel = isset($_POST['chunk_cancel']);
        $aFile = $_FILES['file'] ?? [];
        $sName = $bCancel ? ($_POST['chunk_name'] ?? '') : ($aFile['name'] ?? '');
        if ($iOffset === false || $iTotal <= 0 || !is_string($sId) || !is_string($sName) || $sName === ''
            || get_mb_len($sName) > 255 || preg_match('~[/\\\\\x00-\x1f]~', $sName)) {
            return false;
        }

        if (!$bCancel && (($aFile['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($aFile['tmp_name'])
            || $aFile['size'] !== min($iTotal - $iOffset, BxDolUploadChunks::partSize()))) {
            return false;
        }

        return [$iOffset, $iTotal, $sId, $sName, $bCancel, $aFile];
    }

    public function handleUploadPart($iActorId, $isMultiple, $iContentId, $bPrivate, $sToken)
    {
        $iProfileId = $this->getUploadOwner($iActorId);
        $aParams = $this->getUploadPartParams();
        $oStorage = BxDolStorage::getObjectInstance($this->_sStorageObject);
        if (!$aParams || !$oStorage) {
            return false;
        }

        [$iOffset, $iTotal, $sId, $sName, $bCancel, $aFile] = $aParams;
        if (!$bCancel && $iOffset === 0 && !$oStorage->canStageUpload($iProfileId, $sName, $iTotal)) {
            return ['error' => $oStorage->getErrorString()];
        }

        $aScope = [$sToken, $this->_sUniqId, $this->_sStorageObject, $this->_aObject['id'], $isMultiple, $iContentId, $bPrivate, $sName];
        $rInput = $bCancel ? null : fopen($aFile['tmp_name'], 'rb');

        try {
            return BxDolUploadChunks::receive($iActorId, $aScope, $iTotal, $iOffset, $sId, $rInput,
                function ($rFile) use ($oStorage, $aFile, $iTotal, $bPrivate, $iProfileId, $iContentId, $isMultiple) {
                    $aFile['size'] = $iTotal;
                    $iId = $oStorage->storeFile('Form', ['file' => $aFile, 'chunk_stream' => $rFile], false, $bPrivate, $iProfileId, $iContentId);
                    if (!$iId) {
                        return ['error' => $oStorage->getErrorString()];
                    }

                    // The new ghost has no uploader ID yet. Replace the old one only on success.
                    if (!$isMultiple) {
                        $this->deleteGhostsForProfile($iProfileId, [$iContentId, $this->_aObject['id']]);
                    }
                    $oStorage->updateGhostsUploaderId($iId, $this->_aObject['id']);
                    return ['success' => 1, 'id' => $iId];
                });
        } finally {
            if ($rInput) {
                fclose($rInput);
            }
        }
    }

    /**
     * Handle uploads here.
     * @param $mixedFiles as usual $_FILES['some_name'] array, but maybe some other params depending on the uploader
     * @return nothing, but if some files failed to upload, the actual error message can be determined by calling BxDolUploader::getUploadErrorMessages()
     */
    public function handleUploads ($iProfileId, $mixedFiles, $isMultiple = true, $iContentId = false, $bPrivate = true)
    {
        $iProfileId = $this->getUploadOwner($iProfileId);
        $oStorage = BxDolStorage::getObjectInstance($this->_sStorageObject);

        if (!$isMultiple)
            $this->deleteGhostsForProfile($iProfileId, [$iContentId, $this->_aObject['id']]);

        if (($sFile = bx_get('file')) !== false)
            $iId = $oStorage->storeFileFromXhr($sFile, $bPrivate, $iProfileId, $iContentId);
        else
            $iId = $oStorage->storeFileFromForm($_FILES['file'], $bPrivate, $iProfileId, $iContentId);

        if ($iId) {
            $oStorage->updateGhostsUploaderId($iId, $this->_aObject['id']);

            $aResponse = ['success' => 1, 'id' => $iId];
        } else {
            $this->appendUploadErrorMessage(_t('_sys_uploader_err_msg', isset($_FILES['file']['name']) ? $_FILES['file']['name'] : bx_get('file'), $oStorage->getErrorString()));

            $aResponse = ['error' => $this->getUploadErrorMessages()];
        }

        if ($this->_bIsApi)
            return $aResponse;

        // FilePond displays error text itself. Older clients still expect
        // the HTML-escaped response and may insert it directly into markup.
        if (bx_get('f') === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            if (!$iId)
                $aResponse['error'] = $this->getUploadErrorMessages('text');
            echo json_encode($aResponse);
        } else {
            echo htmlspecialchars(json_encode($aResponse), ENT_NOQUOTES);
        }
    }
}

/** @} */
