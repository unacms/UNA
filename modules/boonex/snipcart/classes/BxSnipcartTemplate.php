<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Snipcart Snipcart
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module representation.
 */
class BxSnipcartTemplate extends BxBaseModTextTemplate
{
    /**
     * Constructor
     */
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_snipcart';
        parent::__construct($oConfig, $oDb);
    }

    public function getSctInclude($iProfileId)
    {
        $aSettings = $this->getModule()->getSettings($iProfileId);
        if(empty($aSettings))
            return '';

        $sKey = $this->_oConfig->getApiKey($aSettings);
        if(empty($sKey))
            return '';

        return $this->parseHtmlByName('sct_include.html', array(
            'key' => $sKey
        ));
    }

    public function getSctButton($aContentInfo)
    {
        $CNF = &$this->_oConfig->CNF;

        $aSettings = $this->getModule()->getSettings($aContentInfo[$CNF['FIELD_AUTHOR']]);
        if(empty($aSettings))
            return '';

        $aCurrency = $this->_oConfig->getCurrency($aSettings);
        $aAttributes = [
            'id' => $aContentInfo[$CNF['FIELD_ID']],
            'name' => $aContentInfo[$CNF['FIELD_TITLE']],
            'price' => sprintf('%01.2f', $aContentInfo[$CNF['FIELD_PRICE']]),
            'weight' => $aContentInfo[$CNF['FIELD_WEIGHT']],
            'url' => $this->_oConfig->getViewUrl($aContentInfo[$CNF['FIELD_ID']]),
            'description' => strip_tags($aContentInfo[$CNF['FIELD_TEXT']]),
        ];
        $sImage = $this->getCartImageUrl($aContentInfo);
        if ($sImage)
            $aAttributes['image'] = $sImage;

        $aItems = [];
        foreach ($aAttributes as $sKey => $mixedValue)
            $aItems[] = ['key' => $sKey, 'value' => htmlspecialchars((string)$mixedValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)];

        return $this->parseHtmlByName('sct_button.html', array(
            'bx_repeat:attributes' => $aItems,
            'content' => _t('_bx_snipcart_menu_item_title_buy_for', $aContentInfo[$CNF['FIELD_PRICE']], $aCurrency['sign'], $aCurrency['code'])
        ));
    }

    // The external cart must be able to load this preview without the buyer's session.
    protected function getCartImageUrl($aContentInfo)
    {
        $CNF = &$this->_oConfig->CNF;
        $iFile = (int)($aContentInfo[$CNF['FIELD_THUMB']] ?? 0);
        $iProduct = (int)$aContentInfo[$CNF['FIELD_ID']];
        if (!$iFile || !$iProduct || getParam('sys_lock_from_unauthenticated') ||
            ($aContentInfo[$CNF['FIELD_STATUS']] ?? '') !== BX_BASE_MOD_GENERAL_STATUS_ACTIVE ||
            ($aContentInfo[$CNF['FIELD_STATUS_ADMIN']] ?? '') !== BX_BASE_MOD_GENERAL_STATUS_ACTIVE ||
            !BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']) ||
            (string)($aContentInfo[$CNF['FIELD_ALLOW_VIEW_TO']] ?? '') !== BX_DOL_PG_ALL)
            return '';

        $aAccess = checkActionModule(0, 'view entry', $this->getModule()->getName());
        if ($aAccess[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return '';

        $oFilter = BxDolContentFilter::getInstance();
        if ($oFilter->isEnabled()) {
            $iValue = (int)($aContentInfo[$CNF['FIELD_CF']] ?? 0) ?: (int)$oFilter->getDefaultValue();
            if ($iValue < 1 || !$oFilter->isAllowedBySetting($iValue) || !($oFilter->getDefaultValueUnauthenticated() & (1 << ($iValue - 1))))
                return '';
        }

        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        if (!$oStorage || !($aLink = $oStorage->getGhost($iFile)) || (int)$aLink['content_id'] !== $iProduct ||
            !($aFile = $oStorage->getFile($iFile)) || $aFile['private'])
            return '';

        $oPreview = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_PREVIEW']);
        if (!$oPreview || !($aImage = $oPreview->getFileMetaImage($iFile)))
            return '';

        $sUrl = $aImage['url'] ?? '';
        return in_array(parse_url($sUrl, PHP_URL_SCHEME), ['http', 'https'], true) && parse_url($sUrl, PHP_URL_HOST) ? $sUrl : '';
    }

    public function getBuyButton($aContentInfo)
    {
        $CNF = &$this->_oConfig->CNF;

        $aSettings = $this->getModule()->getSettings($aContentInfo[$CNF['FIELD_AUTHOR']]);
        if(empty($aSettings))
            return '';

        $aCurrency = $this->_oConfig->getCurrency($aSettings);
        $sContent = _t('_bx_snipcart_menu_item_title_buy_for', $aContentInfo[$CNF['FIELD_PRICE']], $aCurrency['sign'], $aCurrency['code']);

        $this->addCss(array('timeline.css'));
        return $this->parseHtmlByName('buy_link.html', array(
            'href' => $this->_oConfig->getViewUrl($aContentInfo[$CNF['FIELD_ID']]),
            'title' => bx_html_attribute($sContent),
            'content' => $sContent
        ));
    }

    protected function getUnit($aData, $aParams = array())
    {
        $CNF = &$this->_oConfig->CNF;

        $aSettings = $this->getModule()->getSettings($aData[$CNF['FIELD_AUTHOR']]);
        $bSettings = !empty($aSettings);

        $sBuyTitle = '';
        if($bSettings) {
            $aCurrency = $this->_oConfig->getCurrency($aSettings);
            $sBuyTitle = _t('_bx_snipcart_menu_item_title_buy_for', $aData[$CNF['FIELD_PRICE']], $aCurrency['sign'], $aCurrency['code']);
        }

        $aTmplVars = parent::getUnit($aData, $aParams);
        $aTmplVars['bx_if:show_buy'] = array(
            'condition' => $bSettings,
            'content' => array(
                'buy_url' => $aTmplVars['content_url'],
                'buy_title' => $sBuyTitle
            ) 
        );

        return $aTmplVars;
    }
}

/** @} */
