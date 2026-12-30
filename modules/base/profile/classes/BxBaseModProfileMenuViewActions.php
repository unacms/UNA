<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseProfile Base classes for profile modules
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * View profile entry actions menu
 */
class BxBaseModProfileMenuViewActions extends BxBaseModGeneralMenuView
{
    protected $_oProfile;
    protected $_aProfileInfo;

    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);

        $CNF = $this->_oModule->_oConfig->CNF;

        $iContentId = bx_process_input(bx_get('id'), BX_DATA_INT);
        if(empty($iContentId) && bx_get('profile_id') !== false)
            $iContentId = BxDolProfile::getInstance(bx_process_input(bx_get('profile_id'), BX_DATA_INT))->getContentId();

        if(!empty($iContentId))
            $this->setContentId($iContentId);
    }

    /** Resolve only a direct action. Never expand a group's full list of recipients on a card. */
    public function getDirectMessageAction(BxDolProfile $oProfile, array $aContent): array
    {
        $this->_aObject['menu_items'] ??= $this->getMenuItemsRaw();
        // The module consults the registered menu's markers for contact checks. Scope
        // them to this recipient even if the surrounding page displays another profile.
        $aPrevious = [$this->_aMarkers, $this->_oProfile, $this->_aProfileInfo, $this->_iContentId, $this->_aContentInfo];
        try {
            $this->_oProfile = $oProfile;
            $this->_aProfileInfo = $oProfile->getInfo();
            $this->_iContentId = $oProfile->getContentId();
            $this->_aContentInfo = $aContent;
            $this->addMarkers($this->_aProfileInfo);
            $this->addMarkers(['profile_id' => $oProfile->id()]);
            foreach ($this->_aObject['menu_items'] as $aItem) {
                if (!in_array($aItem['name'], ['messenger', 'convos-compose'], true)
                    || !str_contains($aItem['link'], '{profile_id}') || str_contains($aItem['link'], '{recipients}')
                    || !empty($aItem['onclick']) || !$this->_isActive($aItem)
                    || !BxDolModuleQuery::getInstance()->isEnabledByName($aItem['module'])
                    || !$this->_isVisible($aItem)) {
                    continue;
                }

                $aResolved = $this->_replaceMarkers($aItem);
                return [
                    'link' => $this->_oPermalinks->permalink($aResolved['link']),
                    'visibility' => $this->_getVisibilityClass($aItem),
                ];
            }
        } finally {
            [$this->_aMarkers, $this->_oProfile, $this->_aProfileInfo, $this->_iContentId, $this->_aContentInfo] = $aPrevious;
        }
        return [];
    }

    public function setContentId($iContentId)
    {
        $this->_iContentId = (int)$iContentId;
        $this->_oProfile = BxDolProfile::getInstanceByContentAndType($this->_iContentId, $this->MODULE);

        if(!$this->_oProfile) 
            return;

        $this->_aContentInfo = $this->_oModule->_oDb->getContentInfoById($this->_iContentId);
        $this->_aProfileInfo = $this->_oProfile->getInfo();     

        $aMarkers = [
            'profile_id' => $this->_oProfile->id()
        ];

        $aTitles = $this->_oModule->getMenuItemTitleByConnection('sys_profiles_friends', '', $this->_oProfile->id());
        if($aTitles) 
            $aMarkers = array_merge($aMarkers, [
                'title_add_friend' => $aTitles['add'],
                'title_remove_friend' => $aTitles['remove'],
            ]);

        $this->addMarkers($this->_aProfileInfo);
        $this->addMarkers($aMarkers);
    }
}

/** @} */
