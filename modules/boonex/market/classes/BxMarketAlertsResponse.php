<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Market Market
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMarketAlertsResponse extends BxBaseModTextAlertsResponse
{
    public function __construct()
    {
        $this->MODULE = 'bx_market';
        parent::__construct();
    }

	public function response($oAlert)
    {
    	$sMethod = 'process' . bx_gen_method_name($oAlert->sUnit . '_' . $oAlert->sAction);
    	if(method_exists($this, $sMethod))
    		$this->$sMethod($oAlert);

        parent::response($oAlert);
    }

    protected function processSystemRegisterPayment($oAlert)
    {
        $iBuyer = (int)$oAlert->iSender;
        $iModule = (int)$this->_oModule->_oConfig->getId();
        foreach ($oAlert->aExtras['purchases'] ?? [] as $aPurchase) {
            $iSeller = (int)$aPurchase['author_id'];
            $iProduct = (int)$aPurchase['item_id'];
            if ((int)$aPurchase['module_id'] !== $iModule || !$iProduct || !$iSeller || !$iBuyer || $iBuyer === $iSeller) {
                continue;
            }

            bx_alert($this->MODULE, 'product_sold', $iProduct, $iBuyer, ['object_author_id' => $iSeller]);
        }
    }

    protected function processBxMarketFilesFileDeleted(&$oAlert)
    {
		BxDolModule::getInstance($this->MODULE)->_oDb->deassociateFileWithContent(0, $oAlert->iObject);
    }

    protected function processBxMarketFilesFileDownloaded(&$oAlert)
    {
    	$oModule = BxDolModule::getInstance($this->MODULE);

    	$iFile = $oAlert->iObject;
    	$aFile = $oModule->_oDb->getFile(array('type' => 'file_id', 'file_id' => $iFile));
    	if(empty($aFile) || !is_array($aFile))
    		return;

    	$oModule->_oDb->updateFile(array('downloads' => $aFile['downloads'] + 1), array('file_id' => $iFile));
    	$oModule->_oDb->insertDownload($iFile, $oAlert->iSender, bx_get_ip_hash($oAlert->aExtras['profile_ip']));
    }

    protected function processBxMarketPhotosFileDeleted(&$oAlert)
    {
    	BxDolModule::getInstance($this->MODULE)->_oDb->deassociatePhotoWithContent(0, $oAlert->iObject);
    }
}

/** @} */
