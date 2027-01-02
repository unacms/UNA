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

class BxPersonsFavorite extends BxTemplFavorite
{
    protected $MODULE;
    protected $_oModule;
    
    function __construct($aOptions, $oTemplate = false)
    {
    	$this->MODULE = 'bx_persons';

        parent::__construct($aOptions, $oTemplate);

        $this->_oModule = BxDolModule::getInstance($this->MODULE);
    }

    public function usesPrivateLists()
    {
        return ($this->_aSystem['table_lists'] ?? '') === 'bx_persons_favorites_lists';
    }

    public function isPublic()
    {
        return !$this->usesPrivateLists() && parent::isPublic();
    }

    public function isAllowedEditList($iAuthorId, $isPerformAction = false)
    {
        if($this->usesPrivateLists())
            return $iAuthorId && (int)$iAuthorId === (int)bx_get_logged_profile_id();

        return parent::isAllowedEditList($iAuthorId, $isPerformAction);
    }

    public function actionDeleteList()
    {
        // The public list deletion action uses GET and removes every saved item.
        if($this->usesPrivateLists())
            return false;

        return parent::actionDeleteList();
    }

    public function favorite()
    {
        if($this->usesPrivateLists()) {
            $aEntry = $this->_oQuery->getObjectInfo($this->getId());
            if(!$this->_getAuthorId() || !$aEntry || !$this->isAllowedFavorite()
                || $this->_oModule->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED)
                return ['code' => 2, 'message' => _t('_favorite_err_cannot_perform_action')];
        }

        return parent::favorite();
    }

    public function isAllowedFavorite($isPerformAction = false)
    {
        $oProfile = BxDolProfile::getInstanceByContentAndType($this->getId(), $this->_oModule->getName());
        if($oProfile && $oProfile->id() == bx_get_logged_profile_id())
            return false;

        return parent::isAllowedFavorite($isPerformAction);
    }
}

/** @} */
