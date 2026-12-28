<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaView UNA Studio Representation classes
 * @ingroup     UnaStudio
 * @{
 */

class BxBaseStudioPolyglotLanguages extends BxDolStudioPolyglotLanguages // NOSONAR php:S110, the Dol/Base/Templ layering every Studio grid has
{
    public function __construct($aOptions, $oTemplate = false)
    {
        parent::__construct($aOptions, $oTemplate);
    }

    /**
     * Nothing goes above the list (no filter or buttons; Get more is in the block's caption), so no empty header row.
     */
    public function getCode($isDisplayHeader = true)
    {
        return parent::getCode(false);
    }

    /**
     * The language's name (already escaped by _getCellData) opens its app, where its own settings are.
     */
    protected function _getCellTitle($mixedValue, $sKey, $aField, $aRow)
    {
        // Not for the API. The rows of a grid drawn by AG Grid are built with _bIsApi on, and keep the link.
        if (!bx_is_api()) {
            $sUrl = $this->getLanguageUrl($aRow);
            $mixedValue = BxDolStudioTemplate::getInstance()->parseHtmlByName('pgt_language_title.html', [
                'bx_if:app' => ['condition' => $sUrl !== '', 'content' => ['url' => bx_html_attribute($sUrl), 'title' => $mixedValue]],
                'bx_if:no_app' => ['condition' => $sUrl === '', 'content' => ['title' => $mixedValue]],
                'bx_if:download' => ['condition' => extension_loaded('xmlwriter'), 'content' => [
                    'url' => BX_DOL_URL_STUDIO . 'polyglot.php?pgt_action=download-language&amp;pgt_value=' . (int)$aRow['id'],
                    'label' => htmlspecialchars(_t('_adm_btn_download_submit') . ' ' . $aRow['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                ]],
            ]);
        }

        return parent::_getCellDefault($mixedValue, $sKey, $aField, $aRow);
    }

    protected function _getCellEnabled($mixedValue, $sKey, $aField, $aRow)
    {
        return parent::_getCellDefault(_t($this->getStatusKey($aRow)), $sKey, $aField, $aRow);
    }
}

/** @} */
