<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module representation.
 */
class BxGuidesTemplate extends BxBaseModTextTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_guides';

        parent::__construct($oConfig, $oDb);
    }

    public function getTmplVarsText($aData)
    {
        $aVars = parent::getTmplVarsText($aData);
        if (!$this->_bIsApi && !empty($aVars['entry_text'])) {
            $CNF = $this->_oConfig->CNF;
            $iId = (int)$aData[$CNF['FIELD_ID']];
            $this->addJs(['reader.js']);
            $this->addCss(['reader.css']);
            $aVars['entry_text'] = $this->parseHtmlByName('reader.html', [
                'progress_url' => bx_html_attribute(BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'progress/' . $iId . '/'),
                'guide' => $iId,
                'revision' => (int)$aData[$CNF['FIELD_CHANGED']],
                'body' => $aVars['entry_text']
            ]);
            $aVars['content_description_before'] .= $this->_getEntryImagePreload($aData, $aVars['bx_if:show_image'] ?? []);
        }
        return $aVars;
    }

    // The image editor positions the photo as a CSS background. Expose the
    // same resolved image to the browser before it finishes processing CSS.
    protected function _getEntryImagePreload($aData, $aImage)
    {
        $CNF = &$this->_oConfig->CNF;
        if (empty($aImage['condition']) || empty($aImage['content']['entry_image'])
            || bx_get('i', 'get') !== $CNF['URI_VIEW_ENTRY'] || (int)bx_get('id', 'get') !== (int)$aData[$CNF['FIELD_ID']]) {
            return '';
        }

        return $this->parseHtmlByName('entry_image_preload.html', [
            'preload_url' => htmlspecialchars_adv($aImage['content']['entry_image'])
        ]);
    }

    protected function getUnit ($aData, $aParams = array())
    {
        $sUnitName = $this->_getUnitName($aData, isset($aParams['template_name']) ? $aParams['template_name'] : '');
        if(in_array($sUnitName, ['unit_gallery', 'unit_showcase']))
            $aParams['badges_compact'] = false;

        return parent::getUnit($aData, $aParams);
    }

    /**
     * Use Gallery image for both because currently there is no Unit types with small thumbnails.
     */
    protected function getUnitThumbAndGallery ($aData)
    {
        list($sPhotoThumb, $sPhotoGallery) = parent::getUnitThumbAndGallery($aData);

        return array($sPhotoGallery, $sPhotoGallery);
    }
}

/** @} */
