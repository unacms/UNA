<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

define('BX_DOL_QUEUE_PENDING', 'pending'); ///< file is pending for processing
define('BX_DOL_QUEUE_PROCESSING', 'processing'); ///< file is in the process
define('BX_DOL_QUEUE_COMPLETE', 'complete'); ///< file is already processed
define('BX_DOL_QUEUE_FAILED', 'failed'); ///< file processing was failed
define('BX_DOL_QUEUE_DELETE', 'delete'); ///< file is subject to delete

if (!defined('BX_DOL_MAX_RETINA_DIMENSION_MOBILE'))
    define('BX_DOL_MAX_RETINA_DIMENSION_MOBILE', 500); ///< max image dimension which will be processes as retine on mobiles

if (!defined('BX_DOL_SKIP_ATIME_UPDATE'))
    define('BX_DOL_SKIP_ATIME_UPDATE', 43200); ///< time interval to not update last access time, it should be comaparatively low compared to atime_prining

/**
 * Base class for @see BxDolTranscoderImage and @see BxDolTranscoderVideo transcoders
 */
class BxDolTranscoder extends BxDolFactory implements iBxDolFactoryObject
{
    /**
     * Storages of the files which editors put in texts as image_transcoder.php links:
     * the editor's pictures and videos, and the pictures of the Froala module's own storage.
     * @see isUnsignedHandlerAllowed
     */
    const UNSIGNED_LINK_STORAGES = ['sys_images_editor', 'sys_videos_editor', 'bx_froala_files'];

    protected $_sLog = ''; ///< file conversion log
    protected $_aObject; ///< object properties
    protected $_oStorage; ///< storage object, transcoded files are stored here
    protected $_oDb; ///< database queries object
    protected $_sRetinaSuffix = '@2x'; ///< handler suffix for retina image file
    protected $_sQueueTable = ''; ///< table with queued files for transcoding
    protected $_sQueueStorage = ''; ///< storage object to storage temporary files
    protected $_iDevicePixelRatio = false; ///< force device pixel ratio, 1 or 2
    protected $_bOrigFileUrlFresh = false; ///< the original's link gets a token of its own even in an API v2 request (@see getOrigFileUrl_Storage)

    /**
     * constructor
     */
    protected function __construct($aObject, $oStorage)
    {
        parent::__construct();
        $this->_aObject = $aObject;
        $this->_oStorage = $oStorage;
        $this->_oDb = null;
    }

    /**
     * Get transcode object instance.
     * @param $sObject - name of transcode object.
     * @return false on error or instance of transcoder class.
     */
    public static function getObjectInstance($sObject)
    {
        if (isset($GLOBALS['bxDolClasses'][__CLASS__ . '!' . $sObject]))
            return $GLOBALS['bxDolClasses'][__CLASS__ . '!'.$sObject];

        // get transcode object
        $aObject = BxDolTranscoderQuery::getTranscoderObject($sObject);
        if (!$aObject || !is_array($aObject))
            return false;

        if ($aObject['source_params'])
            $aObject['source_params'] = unserialize($aObject['source_params']);

        $aObject['filters'] = false; // filters are initialized on demand

        // create storage object to store transcoded data
        $oStorage = BxDolStorage::getObjectInstance($aObject['storage_object']);
        if (!$oStorage)
            return false;

        // create instance
        $sClass = $aObject['override_class_name'] ? $aObject['override_class_name'] : 'BxDolTranscoderImage';
        if (!empty($aObject['override_class_file']))
            require_once(BX_DIRECTORY_PATH_ROOT . $aObject['override_class_file']);

        $o = new $sClass ($aObject, $oStorage);

        return ($GLOBALS['bxDolClasses'][__CLASS__ . '!' . $sObject] = $o);
    }

    /**
     * Delete outdated transcoed data from all transcoeeed objects, by last access time.
     * It called on cron, usually every day.
     * @return total number of pruned/deleted files
     */
    static public function pruning ()
    {
        $iCount = 0;
        $aObjects = self::getTranscoderObjects();
        foreach ($aObjects as $aObject) {
            if (!$aObject['atime_tracking'] || !$aObject['atime_pruning'])
                continue;
            $oTranscoder = self::getObjectInstance($aObject['object']);
            if (!$oTranscoder)
                continue;
            $iCount += $oTranscoder->prune();
        }
        return $iCount;
    }

    /**
     * Get transcoder objects array
     * @return array
     */
    static protected function getTranscoderObjects ()
    {
        return BxDolTranscoderQuery::getTranscoderObjects ();
    }

    /**
     * Process files queued for transcoding
     * Can be performed on separate server.
     */
    static public function processQueue ($bQueuePruning = true)
    {
        if ($bQueuePruning)
            self::pruneQueue();

        $a = BxDolTranscoderQuery::getNextInQueue (gethostname());
        foreach ($a as $r) {
            $o = self::getObjectInstance($r['transcoder_object']);
            if (!$o) {
                BxDolTranscoderQuery::deleteFromQueueById($r['id']);
                continue;
            }

            $aQueue = $o->getDb()->getFromQueue($r['file_id_source']); 
            if (!$aQueue || $aQueue['status'] != BX_DOL_QUEUE_PENDING)
                continue;
            
            $o->transcode($aQueue['file_id_source'], $aQueue['profile_id']);
        }
    }

    static public function pruneQueue () 
    {
        $a = BxDolTranscoderQuery::getForDeletionFromQueue (gethostname());
        if (!$a)
            return false;

        foreach ($a as $aQueue) {
            $o = self::getObjectInstance($aQueue['transcoder_object']);
            if ($o)
                $o->deleteFromQueue($aQueue['file_id_source']);
        }
    }

    /**
     * Store completed files from tmp queue storage to the final storage
     * Must be performed on the actual site.
     */
    static public function processCompleted ()
    {
        $a = BxDolTranscoderQuery::getCompletedFromQueue ();
        foreach ($a as $r) {
            $o = self::getObjectInstance($r['transcoder_object']);
            $aQueue = $o->getDb()->getFromQueue($r['file_id_source']); 
            if (!$aQueue || $aQueue['status'] != BX_DOL_QUEUE_COMPLETE)
                continue;
            
            if ($aQueue['file_url_result'] && $aQueue['file_id_result']) {
  
                // get transcoded file from provided URL              
                $sHttpCode = null;
                $sFileData = bx_file_get_contents ($aQueue['file_url_result'], [], 'get', [], $sHttpCode, [], BX_DOL_FILE_TRANSFER_TIMEOUT);
                if (false === $sFileData) {
                    $o->getDb()->updateQueueStatus($aQueue['file_id_source'], BX_DOL_QUEUE_FAILED, "download file failed: {$aQueue['file_url_result']}\n");
                    bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: processCompleted failed, get transcoded file from URL ({$aQueue['file_url_result']}) failed", BX_LOG_ERR);
                    continue;   
                }
                
                $sTmpFile = $o->getTmpFilename ('.' . $aQueue['file_ext_result']);
                if (!file_put_contents($sTmpFile, $sFileData)) {
                    $o->getDb()->updateQueueStatus($aQueue['file_id_source'], BX_DOL_QUEUE_FAILED, "store downloaded file failed\n");
                    @unlink($sTmpFile);
                    bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: processCompleted failed, store transcoded file to tmp file ({$sTmpFile}) failed", BX_LOG_ERR);
                    continue;
                }
                
                // store downloaded file in final storage
                if ($o->storeTranscodedFile($aQueue['file_id_source'], $sTmpFile, $aQueue['profile_id'])) {
                   $o->getDb()->updateQueueStatus($aQueue['file_id_source'], BX_DOL_QUEUE_DELETE); // mark to delete it (deletion is performed on the server where it was transcoded)
                } else {
                    $o->getDb()->updateQueueStatus($aQueue['file_id_source'], BX_DOL_QUEUE_FAILED, "store file failed:\n" . $o->getLog());
                    bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: processCompleted failed, store transcoded file ({$aQueue['file_id_source']}) in final storage failed: " . $o->getLog(), BX_LOG_ERR);
                }

                // delete tmp local file
                @unlink($sTmpFile);
            }
        }
    }

    /**
     * Register handlers array
     * It can be called upon module enable event.
     * @param $mixed array of transcoders objects, or just one object
     */
    static public function registerHandlersArray ($mixed)
    {
        self::_callFuncForObjectsArray ($mixed, 'registerHandlers');
    }

    /**
     * Register system handlers
     */
    static public function registerHandlersSystem()
    {
        $sPrefix = 'sys_';

        $aResults = array();
        $aTranscoders = BxDolTranscoderQuery::getTranscoderObjects();
        foreach($aTranscoders as $aTranscoder) {
            if(strncasecmp($aTranscoder['object'], $sPrefix, strlen($sPrefix)) !== 0)
                continue;

            $aResults[] = $aTranscoder['object'];
        }

        if(!empty($aResults))
            self::registerHandlersArray($aResults);
    }

    /**
     * Unregister handlers array
     * It can be called upon module disbale event.
     * @param $mixed array of transcoders objects, or just one object
     */
    static public function unregisterHandlersArray ($mixed)
    {
        self::_callFuncForObjectsArray ($mixed, 'unregisterHandlers');
    }

    /**
     * Cleanup (queue for deletion all resized files)
     * It can be called upon module disbale event.
     * @param $mixed array of transcoders objects, or just one object
     */
    static public function cleanupObjectsArray ($mixed)
    {
        self::_callFuncForObjectsArray ($mixed, 'cleanup');
    }

    /**
     * Called automatically, upon local(transcoded) file deletetion.
     */
    static public function onAlertResponseFileDeleteLocal ($oAlert, $sObject)
    {
        $oTranscoder = self::getObjectInstance($sObject);
        if (!$oTranscoder)
            return;

        if ($oAlert->sAction != 'file_deleted')
            return;

        $oTranscoder->onDeleteFileLocal($oAlert->iObject);
    }

    /**
     * Called automatically, upon original file deletetion.
     */
    static public function onAlertResponseFileDeleteOrig ($oAlert, $sObject)
    {
        $oTranscoder = self::getObjectInstance($sObject);
        if (!$oTranscoder)
            return;

        if ($oAlert->sAction != 'file_deleted')
            return;

        $oTranscoder->onDeleteFileOrig($oAlert->iObject);
    }

    /**
     * Called automatically, upon local(transcoded) file deletetion.
     */
    public function onDeleteFileLocal($iFileId)
    {
        return $this->_oDb->deleteFileTraces($iFileId);
    }

    /**
     * Called automatically, upon original file deletetion.
     */
    public function onDeleteFileOrig($mixedHandler)
    {
        // deleted files queued for transcoding
        $this->_oDb->deleteFromQueue ($mixedHandler);

        // delete main file
        $iFileId = $this->_oDb->getFileIdByHandler($mixedHandler);
        if ($iFileId && !$this->_oStorage->deleteFile($iFileId)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: onDeleteFileOrig failed for handler ({$mixedHandler}) delete failed", BX_LOG_ERR);
            return false;
        }

        // delete retina file
        $iFileId = $this->_oDb->getFileIdByHandler($mixedHandler . $this->_sRetinaSuffix);
        if ($iFileId && !$this->_oStorage->deleteFile($iFileId)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: onDeleteFileOrig failed for handler ({$mixedHandler}) delete retina file failed", BX_LOG_ERR);
            return false;
        }

        return true;
    }

    /**
     * Register necessary alert handlers for automatic deletetion of transcoded data if source file is deleted.
     * Make sure that you call it once, before first usage, for example upon module installation.
     */
    public function registerHandlers ()
    {
        if (!$this->_oDb->registerHandlers ())
            return false;
        return $this->clearCacheDB();
    }

    /**
     * Unregister alert handlers for automatic deletetion of transcoded data if source file is deleted.
     * Make sure that you call it once, for example upon module uninstallation.
     */
    public function unregisterHandlers ()
    {
        if (!$this->_oDb->unregisterHandlers ())
            return false;
        return $this->clearCacheDB();
    }

    /**
     * Delete (queue for deletion) all resized files for the current object
     */
    public function cleanup ()
    {
        return $this->_oStorage->queueFilesForDeletionFromObject();
    }

    /**
     * Get storage object where transcoded data is stored
     */
    public function getStorage()
    {
        return $this->_oStorage;
    }

    /**
     * Get database object instance
     */
    public function getDb()
    {
        return $this->_oDb;
    }

    /**
     * check if transcoder suppors given file mime type
     */ 
    public function isMimeTypeSupported($sMimeType)
    {
        return false;
    }

    /**
     * Get transcoded file url.
     * If transcoded file is ready then direct url to the file is returned.
     * If there is no transcoded data available, then special url is returned, upon opening this url image is transcoded automatically and redirects to the ready transcoed image.
     * @param $mixedHandler - file handler
     * @return file url, or false on error.
     */
    public function getFileUrl($mixedHandler)
    {
        // BxDolTranscoderImage::getFileUrl returns the original in API mode by itself, change both together
        if (bx_is_api() && !($this instanceof BxDolTranscoderVideo))
            return $this->getOrigFileUrl($mixedHandler);
        
        if ($this->isFileReady($mixedHandler)) {

            $mixedHandler = $this->processHandlerForRetinaDevice($mixedHandler);

            $iFileId = $this->_oDb->getFileIdByHandler($mixedHandler);
            if (!$iFileId) {
                bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getFileUrl failed for handler ({$mixedHandler}) source file id wasn't found", BX_LOG_ERR);
                return false;
            }

            $aFile = $this->_oStorage->getFile($iFileId);
            if (!$aFile) {
                bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getFileUrl failed for handler ({$mixedHandler}) source file wasn't found in the source storage", BX_LOG_ERR);
                return false;
            }

            if ($this->_aObject['atime_tracking'])
                $this->_oDb->updateAccessTime($mixedHandler);

            return $this->_oStorage->getFileUrlById($iFileId);
        }

        if ($this->_sQueueTable && !$this->addToQueue($mixedHandler)) { // add file to queue (when queue is enabled) if it isn't transcoded yet
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getFileUrl failed for handler ({$mixedHandler}), can't add file to queue", BX_LOG_ERR);
            return false;
        }

        return $this->getFileUrlNotReady($mixedHandler);
    }

    /**
     * Get local path of the file which @see getFileUrl returns, to read the file from the disk instead of the url.
     * @param $mixedHandler - file handler
     * @return file path, or false if the file isn't ready or isn't stored locally.
     */
    public function getFileLocalPath($mixedHandler)
    {
        if (bx_is_api() && !($this instanceof BxDolTranscoderVideo))
            return $this->getOrigFileLocalPath($mixedHandler);

        if (!$this->isFileReady($mixedHandler))
            return false;

        $iFileId = $this->_oDb->getFileIdByHandler($this->processHandlerForRetinaDevice($mixedHandler));
        return $iFileId ? $this->_oStorage->getFileLocalPath($iFileId) : false;
    }

    /**
     * alias for @see getFileUrl
     */
    public function getFileUrlById($mixedHandler)
    {
        if (bx_is_api() && !($this instanceof BxDolTranscoderVideo))
            return $this->getOrigFileUrl($mixedHandler);

        return $this->getFileUrl($mixedHandler);
    }

    /**
     * Get the transcoded file as a page meta image (the picture link previews show), with its size.
     * Unlike getFileUrl it never gives the original file (API calls get it there), nor a url of the transcoding script:
     * a file which isn't transcoded yet is transcoded right away, as image_transcoder.php does it,
     * except by a queued transcoder (video), whose file isn't there until the queue gets to it.
     * @param $mixedHandler - file handler
     * @return array with 'url', 'width' and 'height' (0 when the size isn't known), or false when there is no public transcoded image
     */
    public function getFileMetaImage($mixedHandler)
    {
        if (!$this->isFileReady($mixedHandler) && ($this->_sQueueTable || !$this->transcode($mixedHandler)))
            return false;

        return $this->getPublicImageCopy($mixedHandler);
    }

    /** Read an existing public copy without creating or queuing one. */
    protected function getPublicImageCopy($mixedHandler, $bMeasure = true)
    {
        $iFileId = $this->getPublicImageCopyId($mixedHandler, $sPath);
        if (!$iFileId)
            return false;

        $iWidth = $iHeight = 0;
        if ($bMeasure && $sPath && ($aSize = @getimagesize($sPath))) {
            $iWidth = (int)$aSize[0];
            $iHeight = (int)$aSize[1];
        }

        return [
            'url' => $this->_oStorage->getFileUrlById($iFileId),
            'width' => $iWidth,
            'height' => $iHeight,
        ];
    }

    /** Check a ready copy before putting its URL into public HTML. */
    protected function getPublicImageCopyId($mixedHandler, &$sPath = null)
    {
        $sHandler = $this->processHandlerForRetinaDevice($mixedHandler);
        $iFileId = $this->_oDb->getFileIdByHandler($sHandler);
        $aFile = $iFileId ? $this->_oStorage->getFile($iFileId) : false;

        // a private file has a url with a short-lived token, crawlers come later
        if (!$aFile || $aFile['private'] || strncmp($aFile['mime_type'], 'image/', 6) !== 0 || $this->_oStorage->isMimeTypeSvg($aFile['mime_type']))
            return false;

        // as getFileUrl does: a copy used only for previews mustn't be pruned as unused
        if ($this->_aObject['atime_tracking'])
            $this->_oDb->updateAccessTime($sHandler);

        // a local file can be gone while its record is there; a remote one isn't measured
        $sPath = $this->_oStorage->getFileLocalPath($iFileId);
        if (!$sPath && $this->_oStorage instanceof BxDolStorageLocal)
            return false;

        return $iFileId;
    }

    /**
     * Inside an open handlers scope (BxDolTranscoderQuery::openHandlersScope) and file rows scope
     * (BxDolStorageQuery::openFileRowsScope): the copies these transcoders made of these files,
     * and the rows of those copies, read in a query per table and storage, so isFileReady and
     * getFileUrl of each read them from memory. For a page of an API that shows many files.
     * @param $aObjects transcoder objects
     * @param $aHandlers file handlers (ids of the originals)
     */
    public static function primeFiles($aObjects, $aHandlers)
    {
        $aHandlers = array_values(array_filter((array)$aHandlers));
        if (!$aHandlers)
            return;

        // one query per files table, one per storage of the copies
        $aGroups = [];
        foreach (array_unique(array_filter((array)$aObjects)) as $sObject) {
            $o = self::getObjectInstance($sObject);
            if ($o)
                $aGroups[get_class($o->_oDb)][] = $o;
        }

        $aFilesByStorage = [];
        foreach ($aGroups as $aTranscoders) {
            $oFirst = $aTranscoders[0];
            $aFileIds = $oFirst->_oDb->primeHandlers($aHandlers, array_map(function ($o) { return $o->_aObject['object']; }, $aTranscoders));
            foreach ($aTranscoders as $o)
                $aFilesByStorage[$o->_aObject['storage_object']] = [$o->_oStorage, $aFileIds];
        }
        foreach ($aFilesByStorage as list($oStorage, $aFileIds))
            if ($oStorage && $aFileIds)
                $oStorage->primeFileRows($aFileIds);
    }

    /**
     * Inside the scopes primeFiles needs: what showing these files of a storage reads, at once:
     * their rows, the tokens their shared links reuse (only the ones there are) and the copies
     * every transcoder of the storage made of them, with those copies' rows. For a page that
     * shows many files of a storage through code that asks for them one by one.
     * @param $sStorage storage object of the files
     * @param $aFileIds file ids
     */
    public static function primeFilesOfStorage($sStorage, $aFileIds)
    {
        $aFileIds = array_values(array_unique(array_filter(array_map('intval', (array)$aFileIds))));
        if (!$aFileIds)
            return;

        // gathered to be read with the other storages' (@see primeFilesLater)
        if (self::$_aPrimeLater !== null) {
            self::$_aPrimeLater[$sStorage] = array_merge(self::$_aPrimeLater[$sStorage] ?? [], $aFileIds);
            return;
        }

        self::_primeFilesOfStorages([$sStorage => $aFileIds]);
    }

    /**
     * Files primeFilesOfStorage is given until primeFilesNow: storage => file ids. Null when they
     * are read at once.
     */
    protected static $_aPrimeLater = null;

    /**
     * From now until primeFilesNow, primeFilesOfStorage gathers the files of every storage, and
     * primeFilesNow reads them together: the copies of all of them in a query per files table
     * instead of one per storage. For a page that primes files of many modules.
     */
    public static function primeFilesLater()
    {
        if (self::$_aPrimeLater === null)
            self::$_aPrimeLater = [];
    }

    /**
     * Read what primeFilesOfStorage gathered since primeFilesLater, and read files at once again.
     */
    public static function primeFilesNow()
    {
        $aFiles = self::$_aPrimeLater;
        self::$_aPrimeLater = null;
        if ($aFiles)
            self::_primeFilesOfStorages($aFiles);
    }

    protected static function _primeFilesOfStorages($aFilesByStorage)
    {
        $aObjects = $aHandlers = $aTokens = [];
        foreach ($aFilesByStorage as $sStorage => $aFileIds) {
            $aFileIds = array_values(array_unique(array_filter(array_map('intval', (array)$aFileIds))));
            if (!$aFileIds || !($oStorage = BxDolStorage::getObjectInstance($sStorage)))
                continue;

            $oStorage->primeFileRows($aFileIds);
            if (($a = $oStorage->getSharedTokensToPrime($aFileIds)))
                $aTokens[] = $a;

            $bTranscoded = false;
            foreach (BxDolDb::getInstance()->getObjectRows('sys_objects_transcoder', 'object') as $sObject => $aRow) {
                $aSource = !empty($aRow['source_params']) && is_string($aRow['source_params']) ? @unserialize($aRow['source_params']) : [];
                if (($aRow['source_type'] ?? '') === 'Storage' && is_array($aSource) && ($aSource['object'] ?? '') === $sStorage) {
                    $aObjects[] = (string)$sObject;
                    $bTranscoded = true;
                }
            }
            if ($bTranscoded)
                $aHandlers = array_merge($aHandlers, $aFileIds);
        }

        // the shared links' tokens, one made for each file without one
        BxDolStorageQuery::primeTokensSinceOfStorages($aTokens);

        // the copies by any of these transcoders of any of these files: that a transcoder of one
        // storage has no copy of a file of another is so, and is kept as so
        if ($aObjects && $aHandlers)
            self::primeFiles(array_values(array_unique($aObjects)), array_values(array_unique($aHandlers)));
    }

    /**
     * Check if transcoded data is available. No need to call it directly, it is called automatically when it is needed.
     * @param $mixedHandler - file handler
     * @param $isCheckOutdated - check if transcoded file is outdated
     * @return false if there is no ready transcoded file is available or it is outdated, true if file is ready
     */
    public function isFileReady ($mixedHandler, $isCheckOutdated = true)
    {
        $sMethodFileReady = 'isFileReady_' . $this->_aObject['source_type'];
        return $this->$sMethodFileReady($mixedHandler, $isCheckOutdated);
    }

    /**
     * Transcode file, no need to call it directly, it is called automatically when it is needed.
     * @param $mixedHandler - file handler
     * @param $iProfileId - optional profile id, to assign transcoded file ownership to, usually it is NOT assigned to any particular profile, so just leave it default
     * @return true on success, false on error
     */
    public function transcode ($mixedHandler, $iProfileId = 0)
    {
        $sExtChange = false;
        $bRet = true;

        $iPID = function_exists('posix_getpid') ? posix_getpid() : 0;
        $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_PROCESSING, '', gethostname(), '', '', '', $iPID);

        do {

            // create tmp file locally
            $sSuffix = $this->_sQueueStorage ? 'Queue' : $this->_aObject['source_type'];
            $sMethodStoreFile = 'storeFileLocally_' . $sSuffix;
            $sTmpFile = $this->$sMethodStoreFile($mixedHandler);
            if (!$sTmpFile) {
                $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, "store local tmp file failed ($sMethodStoreFile)");
                $bRet = false;
                break;
            }

            // appply filters to tmp file
            $this->initFilters ();
            foreach ($this->_aObject['filters'] as $aParams) {
                $this->clearLog();
                $sMethodFilter = 'applyFilter_' . $aParams['filter'];
                if (!method_exists($this, $sMethodFilter))
                    continue;
                $aParams['filter_params'] = $this->resolveFilterOutput($aParams['filter'], $aParams['filter_params']);

                if (!$this->$sMethodFilter($sTmpFile, $aParams['filter_params'])) {
                    unlink($sTmpFile);
                    $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, "filter failed: $sMethodFilter\n" . $this->getLog());
                    $bRet = false;
                    break 2;
                }

                if (!empty($aParams['filter_params']['force_type'])) {
                    switch ($aParams['filter_params']['force_type']) {
                        case 'jpeg':
                        case 'jpg':
                            $sExtChange = 'jpg';
                            break;
                        default:
                            $sExtChange = $aParams['filter_params']['force_type'];
                    }
                }

                if ($sExtChange) {
                    $iDotPos = strrpos($sTmpFile, '.');
                    $sExtOld = false === $iDotPos ? '' : substr($sTmpFile, $iDotPos+1);
                    if ($sExtOld != $sExtChange) {
                        $sTmpFileOld = $sTmpFile;
                        $sTmpFile = false === $iDotPos ? $sTmpFile . '.' . $sExtChange : substr_replace($sTmpFile, $sExtChange, $iDotPos+1, strlen($sExtOld));
                        if (!rename($sTmpFileOld, $sTmpFile)) {
                            @unlink($sTmpFileOld);
                            $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, "change file extension failed: $sTmpFileOld => $sTmpFile");
                            $bRet = false;
                            break 2;
                        }
                    }
                }
            }

            /**
             * @hooks
             * @hookdef hook-system-transcode 'system', 'transcode' - hook before file is transcoded
             * - $unit_name - equals `system`
             * - $action - equals `transcode` 
             * - $object_id - file handler
             * - $sender_id - equals `false`
             * - $extra_params - array of additional params with the following array keys:
             *      - `transcoder_object` - [array] transcoder object properties
             *      - `object` - [object] transcoder object
             *      - `db` - [object] database object
             *      - `file_path` - [string] file path
             *      - `ret` - [bool] by ref, not used
             * @hook @ref hook-system-transcode
             */
            bx_alert('system', 'transcode', $mixedHandler, false, array(
                'transcoder_object' => $this->_aObject['object'],
                'object' => $this,
                'db' => $this->_oDb,
                'file_path' => $sTmpFile,
                'ret' => &$bRet,
            ));

            $mixedHandler = $this->processHandlerForRetinaDevice($mixedHandler);
                    
            if ($this->_sQueueStorage) {

                $sFileUrlResult = '';
                if (!($iFileIdResult = $this->storeTranscodedFileInQueueStorage($mixedHandler, $sTmpFile, $sFileUrlResult)))
                    $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, "store queue tmp file failed:\n" . $this->getLog());
                else
                    $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_COMPLETE, '', '', $iFileIdResult, $sFileUrlResult, $sExtChange);

            } else {

                $bRet = $this->storeTranscodedFile($mixedHandler, $sTmpFile, $iProfileId);
                
                if ($bRet)
                    $this->deleteFromQueue($mixedHandler);
                else
                    $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, "store file failed:\n" . $this->getLog());
                    
            }

            @unlink($sTmpFile);

        } while (false);

        /**
         * @hooks
         * @hookdef hook-system-transcoded 'system', 'transcoded' - hook after file is transcoded
         * - $unit_name - equals `system`
         * - $action - equals `transcoded` 
         * - $object_id - file handler
         * - $sender_id - equals `false`
         * - $extra_params - array of additional params with the following array keys:
         *      - `object` - [object] transcoder object
         *      - `ret` - [bool] by ref, override return value
         * @hook @ref hook-system-transcoded
         */
        bx_alert($this->_aObject['object'], 'transcoded', $mixedHandler, false, array(
            'object' => $this,
            'ret' => &$bRet,
        ));

        return $bRet;
    }

    /**
     * Delete outdated files by last access time.
     * @return number of pruned/deleted files
     */
    public function prune ()
    {
        $aFiles = $this->_oDb->getFilesForPruning();
        if (!$aFiles)
            return false;
        $iCount = 0;
        foreach ($aFiles as $r)
            $iCount += $this->_oStorage->deleteFile($r['file_id']) ? 1 : 0;
        return $iCount;
    }

    public function forceDevicePixelRatio ($i)
    {
        if (!$i)
            $this->_iDevicePixelRatio = false;
        elseif ($i >= 2) 
            $this->_iDevicePixelRatio = 2;
        else
            $this->_iDevicePixelRatio = 1;
    }

    /** On these phones both screen densities use the same resized file. */
    public function isMobileResizeLimited()
    {
        return $this->isMobile() && $this->getMaxResizeDimention() >= BX_DOL_MAX_RETINA_DIMENSION_MOBILE;
    }

    public function getDevicePixelRatio ()
    {   
        $iRet = 1;
        if($this->_iDevicePixelRatio)
            $iRet = $this->_iDevicePixelRatio;
        else if(!isset($this->_aObject['source_params']['disable_retina']) || !$this->_aObject['source_params']['disable_retina'])
            $iRet = bx_get_device_pixel_ratio();

        // don't resize images on mobile if they are already big enough
        if ($iRet > 1 && $this->isMobileResizeLimited())
            $iRet = 1;

        return $iRet;
    }

    /**
     * The original's url. In an API v2 request a private original's token is shared with other
     * calls for a while (@see getOrigFileUrl_Storage); everywhere else each call makes a new one.
     */
    public function getOrigFileUrl ($mixedHandler)
    {
        $sMethodStoreFile = 'getOrigFileUrl_' . $this->_aObject['source_type'];
        return $this->$sMethodStoreFile($mixedHandler);
    }

    /**
     * Get local path of the original file, or false if it isn't stored locally.
     */
    public function getOrigFileLocalPath ($mixedHandler)
    {
        switch ($this->_aObject['source_type']) {
            case 'Storage':
                $oStorageOriginal = BxDolStorage::getObjectInstance($this->_aObject['source_params']['object']);
                return $oStorageOriginal ? $oStorageOriginal->getFileLocalPath($mixedHandler) : false;

            case 'Folder':
                $sPath = BX_DIRECTORY_PATH_ROOT . $this->_aObject['source_params']['path'] . $mixedHandler;
                return file_exists($sPath) ? $sPath : false;
        }

        return false;
    }

    /**
     * Get file url when file isn't transcoded yet
     */
    public function getFileUrlNotReady($mixedHandler)
    {
        return false;
    }

    /**
     * Signature for image_transcoder.php links (the 's' param).
     * The page which prints a link has checked that the viewer may see the file,
     * image_transcoder.php only checks that the link was made here, so file ids can't be enumerated.
     * It is bound to the source file, not to the transcoder, because every transcoder of a source
     * makes a copy of the same file (size, poster, mp4).
     * @param $mixedHandler - file handler
     * @return signature string
     */
    public function getHandlerSignature($mixedHandler)
    {
        $aSource = $this->_aObject['source_params'];
        $sSource = isset($aSource['object']) ? 'storage:' . $aSource['object'] : 'folder:' . ($aSource['path'] ?? '');

        return substr(hash_hmac('sha256', 'transcoder|' . $sSource . '|' . $mixedHandler, BX_DOL_SECRET), 0, 32);
    }

    /**
     * Check the signature of image_transcoder.php link, @see getHandlerSignature
     * @param $mixedHandler - file handler
     * @param $sSignature - signature from the link
     * @return true if signature is valid, false otherwise
     */
    public function isHandlerSignatureValid($mixedHandler, $sSignature)
    {
        if (!is_scalar($mixedHandler) || !is_string($sSignature) || '' === $sSignature)
            return false;

        return hash_equals($this->getHandlerSignature($mixedHandler), $sSignature);
    }

    /**
     * Is a link to image_transcoder.php without a signature still served.
     * Editors save the link of a picture or a video in the text of a post, and a link saved before
     * links were signed (15.0.0-RC4) has no signature. Such a link works for a public file of an
     * editor storage (@see UNSIGNED_LINK_STORAGES) which was uploaded before the site started to sign
     * links: the time in the 'sys_transcoder_unsigned_before' option, set when the site is updated,
     * 0 on a site installed with signed links. Files uploaded later need the signature.
     * @param $mixedHandler - file handler
     * @return true if the link is served without a signature, false otherwise
     */
    public function isUnsignedHandlerAllowed($mixedHandler)
    {
        $iBefore = (int)getParam('sys_transcoder_unsigned_before');
        if ($iBefore <= 0)
            return false;

        $sStorage = 'Storage' === ($this->_aObject['source_type'] ?? '') ? ($this->_aObject['source_params']['object'] ?? '') : '';
        if (!in_array($sStorage, self::UNSIGNED_LINK_STORAGES, true))
            return false;

        if (!is_scalar($mixedHandler) || !ctype_digit((string)$mixedHandler))
            return false;

        $oStorage = BxDolStorage::getObjectInstance($sStorage);
        $aFile = $oStorage ? $oStorage->getFile((int)$mixedHandler) : false;

        return $aFile && !$aFile['private'] && (int)$aFile['added'] < $iBefore;
    }

    public function getTmpFilename ($sOverrideName = false)
    {
        if ($sOverrideName)
            return BX_DIRECTORY_PATH_TMP . rand(10000, 99999) . $sOverrideName;
        return tempnam(BX_DIRECTORY_PATH_TMP, $this->_aObject['object']);
    }

    public function clearLog()
    {
        $this->_sLog = '';
    }

    public function addToLog($s)
    {
        $this->_sLog .= $s;
    }

    public function getLog()
    {
        return $this->_sLog;
    }

    public function deleteFromQueue ($mixedHandler)
    {
        $sErrMsg = "delete queue tmp file failed:\n";
        $a = $this->_oDb->getFromQueue($mixedHandler);
        if (!$a || $a['server'] != gethostname()) // deletion must be performed on the server where it was transcoded
            return false;
        
        if ($a['file_id_result'] && $this->_sQueueStorage && 0 !== strncmp($a['log'], $sErrMsg, strlen($sErrMsg))) {
            $oStorage = BxDolStorage::getObjectInstance($this->_sQueueStorage);
            if (!$oStorage->deleteFile($a['file_id_result'])) {
                $this->_oDb->updateQueueStatus($mixedHandler, BX_DOL_QUEUE_FAILED, $sErrMsg . $this->getLog());
                bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: deleteFromQueue failed for handler ({$mixedHandler}): " . $this->getLog(), BX_LOG_ERR);
                return false;
            }
        }

        return $this->_oDb->deleteFromQueue($mixedHandler);
    }

    public function storeTranscodedFile ($mixedHandler, $sTmpFile, $iProfileId)
    {
        $sMethodIsPrivate = 'isPrivate_' . $this->_aObject['source_type'];
        $isPrivate = $this->$sMethodIsPrivate($mixedHandler);
        $iFileId = $this->_oStorage->storeFileFromPath ($sTmpFile, $isPrivate, $iProfileId);
        if (!$iFileId) {
            $this->addToLog($this->_oStorage->getErrorString());
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeTranscodedFile failed for handler ({$mixedHandler}): " . $this->_oStorage->getErrorString(), BX_LOG_ERR);
            return false;
        }

        if (!$this->_oDb->updateHandler($iFileId, $mixedHandler)) {
            $this->_oStorage->deleteFile($iFileId);
            return false;
        }

        $this->_oStorage->afterUploadCleanup($iFileId, $iProfileId);

        return true;
    }

    protected function storeTranscodedFileInQueueStorage ($mixedHandler, $sTmpFile, &$sFileUrlResult)
    {
        if (!$this->_sQueueStorage)
            return false;

        $oStorage = BxDolStorage::getObjectInstance($this->_sQueueStorage);

        $iFileIdResult = $oStorage->storeFileFromPath ($sTmpFile, 1, 0);
        if (!$iFileIdResult) {
            $this->addToLog($oStorage->getErrorString());
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeTranscodedFileInQueueStorage failed for handler ({$mixedHandler}): " . $oStorage->getErrorString(), BX_LOG_ERR);
            return false;
        }

        if (!($sFileUrlResult = $oStorage->getFileUrlById($iFileIdResult))) {
            $this->_oStorage->deleteFile($iFileIdResult);
            return false;
        }

        $oStorage->afterUploadCleanup($iFileIdResult, 0);

        return $iFileIdResult;
    }

    protected function addToQueue($mixedHandler, $iProfileId = 0)
    {
        if ($this->_oDb->getFromQueue($mixedHandler))
            return true;
        // a link that is kept to be used later: its token is its own, valid for its whole life
        $this->_bOrigFileUrlFresh = true;
        try {
            $sFileUrl = $this->getOrigFileUrl($mixedHandler);
        }
        finally {
            $this->_bOrigFileUrlFresh = false;
        }
        return $this->_oDb->addToQueue ($mixedHandler, $sFileUrl, $iProfileId);
    }

    // The encoder, temporary extension and queue must agree on the fallback.
    protected function resolveFilterOutput($sFilter, $aParams)
    {
        if (in_array($sFilter, ['Resize', 'ResizeVar'], true) && ($aParams['force_type'] ?? '') === 'webp'
            && !BxDolImageResize::getInstance()->supportsWebp()) {
            $aParams['force_type'] = 'jpg';
        }

        return $aParams;
    }

    protected function applyFilter_Resize ($sFile, $aParams)
    {
        $o = BxDolImageResize::getInstance();
        $o->removeCropOptions ();

        $o->setSize (isset($aParams['w']) ? round($aParams['w'] * $this->getDevicePixelRatio()) : null, isset($aParams['h']) ? round($aParams['h'] * $this->getDevicePixelRatio()) : null);

        if (isset($aParams['crop_resize']) && $aParams['crop_resize'])
            $o->setAutoCrop (true);
        elseif (isset($aParams['square_resize']) && $aParams['square_resize'])
            $o->setSquareResize (true);
        else
            $o->setSquareResize (false);

        // Optional per-transcoder JPEG quality. BxDolImageResize is a singleton reused for every
        // image in the request, so the previous quality is restored afterwards.
        $iQualityPrev = null;
        if (isset($aParams['quality']) && (int)$aParams['quality'] > 0) {
            $iQualityPrev = $o->getJpegQuality();
            $o->setJpegQuality((int)$aParams['quality']);
        }

        // The temporary file still has the input extension until the filter returns.
        $sFormat = !empty($aParams['force_type']) ? $aParams['force_type'] : null;
        try {
            $iResult = $sFormat ? $o->resizeToFormat($sFile, '', $sFormat) : $o->resize($sFile);
        } finally {
            if ($iQualityPrev !== null) {
                $o->setJpegQuality($iQualityPrev);
            }
        }

        if (IMAGE_ERROR_SUCCESS == $iResult)
            return true;

        bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: applyFilter_Resize failed for file ({$sFile}): " . $o->getError(), BX_LOG_ERR);

        return false;
    }

    protected function isFileReady_Folder ($mixedHandlerOrig, $isCheckOutdated = true)
    {
        $mixedHandler = $this->processHandlerForRetinaDevice($mixedHandlerOrig);

        $iFileId = $this->_oDb->getFileIdByHandler($mixedHandler);
        if (!$iFileId)
            return false;

        $aFile = $this->_oStorage->getFile($iFileId);
        if (!$aFile)
            return false;

        if ($isCheckOutdated) { // warning, $isCheckOutdated is partially supported for Folder source type - file modification is not checked
            if ($this->_aObject['ts'] > $aFile['modified'] || !$this->getFilePath_Folder($mixedHandlerOrig)) { // if we changed transcoder object params or original file is deleted
                // delete file, so it will be recreated next time
                if ($this->_oStorage->deleteFile($aFile['id']))
                    return false;
            }
        }

        return true;
    }

    protected function isFileReady_Storage ($mixedHandlerOrig, $isCheckOutdated = true)
    {
        $mixedHandler = $this->processHandlerForRetinaDevice($mixedHandlerOrig);

        $iFileId = $this->_oDb->getFileIdByHandler($mixedHandler);
        if (!$iFileId)
            return false;

        $aFile = $this->_oStorage->getFile($iFileId);
        if (!$aFile)
            return false;

        if ($isCheckOutdated) {
            $oStorageOriginal = BxDolStorage::getObjectInstance($this->_aObject['source_params']['object']);
            if ($oStorageOriginal) {
                $aFileOriginal = $oStorageOriginal->getFile($mixedHandlerOrig);
                if (!$aFileOriginal || $aFileOriginal['modified'] > $aFile['modified'] || $this->_aObject['ts'] >= $aFile['modified']) { // if original file was changed OR we changed transcoder object params
                    // delete file, so it will be recreated next time
                    if ($this->_oStorage->deleteFile($aFile['id']))
                        return false;
                }
            }
        }

        return true;
    }

    protected function isPrivate_Folder ($mixedHandler)
    {
        if ('no' == $this->_aObject['private'])
            return false;
        return true;
    }

    protected function isPrivate_Storage ($mixedHandler)
    {
        switch ($this->_aObject['private']) {
            case 'no':
                return false;
            case 'yes':
                return true;
            default:
            case 'auto':
                $oStorageOriginal = BxDolStorage::getObjectInstance($this->_aObject['source_params']['object']);
                if (!$oStorageOriginal)
                    return true; // in case of error - make sure that file is not public accidentally
                $aFile = $oStorageOriginal->getFile($mixedHandler);
                return $oStorageOriginal->isFilePrivate($aFile['id']);
        }
    }

    protected function getFilePath_Folder ($mixedHandler)
    {
        $sPath = $this->_aObject['source_params']['path'] . $mixedHandler;
        if (!file_exists($sPath))
            $sPath = BX_DIRECTORY_PATH_ROOT . $sPath;

        if (!file_exists($sPath)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getFilePath_Folder failed, file ({$sPath}) doesn't exist for handler ({$mixedHandler})", BX_LOG_ERR);
            return false;
        }

        return $sPath;
    }

    protected function storeFileLocally_Folder ($mixedHandler)
    {
        $sPath = $this->getFilePath_Folder($mixedHandler);
        if (!$sPath) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Folder failed, source file ({$sPath}) doesn't exist for handler ({$mixedHandler})", BX_LOG_ERR);
            return false;
        }

        $sTmpFile = $this->getTmpFilename ($mixedHandler);
        if (!copy($sPath, $sTmpFile)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Folder failed, copy from file ({$sPath}) to file ({$sTmpFile}) failed", BX_LOG_ERR);
            return false;
        }

        return $sTmpFile;
    }

    protected function storeFileLocally_Storage ($mixedHandler)
    {
        $oStorageOriginal = BxDolStorage::getObjectInstance($this->_aObject['source_params']['object']);
        if (!$oStorageOriginal) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Storage failed, source storage({$this->_aObject['source_params']['object']}) isn't available", BX_LOG_ERR);
            return false;
        }

        $aFile = $oStorageOriginal->getFile($mixedHandler);
        if (!$aFile) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Storage failed, file({$mixedHandler}) wasn't found in source storage ({$this->_aObject['source_params']['object']})", BX_LOG_ERR);
            return false;
        }

        $sTmpFile = $this->getTmpFilename ($aFile['file_name']);

        // Prefer reading a local-engine source straight from disk. It avoids a
        // self-referential HTTP round trip for every transcode (a small speed-up),
        // and it works where the app cannot reach its own public URL from inside
        // (e.g. a container whose BX_DOL_URL_ROOT is not routable locally).
        $sLocalPath = $oStorageOriginal->getFileLocalPath($mixedHandler);
        if ($sLocalPath && @copy($sLocalPath, $sTmpFile))
            return $sTmpFile;

        // Fallback: fetch over HTTP (remote storage engines, or if the disk copy failed).
        $sUrl = $oStorageOriginal->getFileUrlById($mixedHandler);
        if (!$sUrl) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Storage failed, file({$mixedHandler}) wasn't found in source storage ({$this->_aObject['source_params']['object']})", BX_LOG_ERR);
            return false;
        }

        $sHttpCode = null;
        $sFileData = bx_file_get_contents ($sUrl, [], 'get', [], $sHttpCode, [], BX_DOL_FILE_TRANSFER_TIMEOUT);
        if (false === $sFileData) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Storage failed, getting file from URL({$sUrl}) failed", BX_LOG_ERR);
            return false;
        }

        if (!file_put_contents($sTmpFile, $sFileData)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Storage failed, file save failed ({$sTmpFile})", BX_LOG_ERR);
            return false;
        }

        return $sTmpFile;
    }

    protected function storeFileLocally_Queue ($mixedHandler)
    {   
        $aQueue = $this->_oDb->getFromQueue($mixedHandler);
        if (!$aQueue || !$aQueue['file_url_source']) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Queue failed, file ({$mixedHandler}) wasn't found in queue", BX_LOG_ERR);
            return false;
        }

        $sHttpCode = null;
        $sFileData = bx_file_get_contents ($aQueue['file_url_source'], [], 'get', [], $sHttpCode, [], BX_DOL_FILE_TRANSFER_TIMEOUT);
        if (false === $sFileData) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Queue failed, getting file from URL({$aQueue['file_url_source']}) failed", BX_LOG_ERR);
            return false;
        }

        $sTmpFile = $this->getTmpFilename ($mixedHandler);
        if (!file_put_contents($sTmpFile, $sFileData)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: storeFileLocally_Queue failed, file save failed ({$sTmpFile})", BX_LOG_ERR);
            return false;
        }

        return $sTmpFile;
    }

    protected function getOrigFileUrl_Folder ($mixedHandler)
    {
        $sPath = $this->_aObject['source_params']['path'] . $mixedHandler;
        if (!file_exists(BX_DIRECTORY_PATH_ROOT . $sPath)) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getOrigFileUrl_Folder failed, source file ({$sPath}) doesn't exist", BX_LOG_ERR);
            return false;
        }
        
        return BX_DOL_URL_ROOT . $sPath;
    }

    protected function getOrigFileUrl_Storage ($mixedHandler)
    {
        $oStorageOriginal = BxDolStorage::getObjectInstance($this->_aObject['source_params']['object']);
        if (!$oStorageOriginal) {
            bx_log('sys_transcoder', "[{$this->_aObject['object']}] ERROR: getOrigFileUrl_Storage failed, source storage ({$this->_aObject['source_params']['object']}) doesn't exist", BX_LOG_ERR);
            return false;
        }

        // API v2 only: every getFileUrl of an image copy asks for this link (BxDolTranscoderImage
        // looks at the file's type in it), so in a page of files a private original's token is
        // reused, not made each time. The site and API v1 get a new token with each link.
        if (bx_is_api_v2() && !$this->_bOrigFileUrlFresh)
            return $oStorageOriginal->getFileUrlByIdShared($mixedHandler);

        return $oStorageOriginal->getFileUrlById($mixedHandler);
    }

    protected function initFilters ()
    {
        if (false !== $this->_aObject['filters']) // filters are already initilized
            return;

        // get transcoder filters
        $aFilters = $this->_oDb->getTranscoderFilters();
        $this->_aObject['filters'] = array();
        foreach ($aFilters as $aFilter) {
            $aFilter['filter_params'] = $aFilter['filter_params'] ? unserialize($aFilter['filter_params']) : array();
            $this->_aObject['filters'][] = $aFilter;
        }

    }

    protected function clearCacheDB()
    {
        $oCacheDb = $this->_oDb->getDbCacheObject();
        return $oCacheDb->removeAllByPrefix('db_');
    }

    public function getDevicePixelRatioHandlerSuffix ()
    {
        $iDevicePixelRatio = $this->getDevicePixelRatio ();
        if ($iDevicePixelRatio >= 2)
            return $this->_sRetinaSuffix;
        return '';
    }

    protected function processHandlerForRetinaDevice ($mixedHandler)
    {
        return '' . $mixedHandler . $this->getDevicePixelRatioHandlerSuffix ();
    }

    static protected function _callFuncForObjectsArray ($mixed, $sFunc)
    {
        if (!is_array($mixed))
            $mixed = array($mixed);
        foreach ($mixed as $sObject) {
            $oTranscoder = self::getObjectInstance($sObject);
            if ($oTranscoder)
                $oTranscoder->$sFunc();
        }
    }

    /**
     * Get filter params
     * @param $sName filter name
     * @return array of filter params if filter was found, or false if given filter isn't enabled for the transcoder
     */
    public function getFilterParams ($sName)
    {
        $this->initFilters ();
        foreach ($this->_aObject['filters'] as $aParams)
            if ($sName == $aParams['filter'])
                return $aParams['filter_params'];
        return false;
    }

    public function getMaxResizeDimention ($sFilter = 'Resize', $sKey = '')
    {
        $a = $this->_oDb->getTranscoderFilters($sFilter);
        if (!$a)
            return 0;
        $aFilter = array_pop($a);
        $aFilterParams = $aFilter['filter_params'] ? unserialize($aFilter['filter_params']) : array();
        if ($sKey)
            return isset($aFilterParams[$sKey]) ? $aFilterParams[$sKey] : 0;
        return $aFilterParams ? max(isset($aFilterParams['w']) ? $aFilterParams['w'] : 0, isset($aFilterParams['h']) ? $aFilterParams['h'] : 0) : 0;
    }

    public function isMobile ()
    {
        return bx_is_mobile();
    }
}

/** @} */
