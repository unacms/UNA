<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Persons module representation.
 */
class BxPersonsTemplate extends BxBaseModProfileTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_persons';
        parent::__construct($oConfig, $oDb);

        $this->_bUnitCard = true;
    }

    public function getFavoriteFilters($oFavorite, $aLists, $iOwner, $mixedList)
    {
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $this->_oConfig->CNF['URI_VIEW_FAVORITES'] . '&profile_id=' . $iOwner));
        $aItems = [];
        array_unshift($aLists, ['id' => null, 'title' => _t('_all')]);
        foreach($aLists as $aList) {
            $iId = $aList['id'];
            $aItems[] = [
                'url' => htmlspecialchars($iId === null ? $sUrl : bx_append_url_params($sUrl, ['list_id' => (int)$iId])),
                'title' => htmlspecialchars($aList['title']),
                'current' => (string)$mixedList === (string)$iId ? 'page' : 'false',
                'style' => (string)$mixedList === (string)$iId ? 'bx-btn-primary' : ''
            ];
        }

        return $this->parseHtmlByName('favorite-filters.html', [
            'bx_repeat:lists' => $aItems,
            'bx_if:edit' => [
                'condition' => (int)$mixedList > 0,
                'content' => ['js_object' => $oFavorite->getJsObjectName(), 'id' => (int)$mixedList, 'script' => $oFavorite->getJsScript()]
            ]
        ]);
    }
}

/** @} */
