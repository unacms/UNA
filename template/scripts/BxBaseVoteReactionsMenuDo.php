<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Menu representation.
 * @see BxDolMenu
 */
class BxBaseVoteReactionsMenuDo extends BxTemplMenu
{
    protected $_iValue;
    protected $_oObject;
    protected $_aChosen = [];

    public function __construct($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);
    }

    public function setParams($aParams)
    {
        if(empty($aParams['object']) || !is_a($aParams['object'], 'BxTemplVoteReactions'))
            return;

        // The same menu instance can render several objects and viewer states in one request.
        unset($this->_aObject['menu_items']);
        $this->_aChosen = [];
        $this->_oObject = $aParams['object'];

        $this->_iValue = isset($aParams['value']) ? (int)$aParams['value'] : $this->_oObject->getValue();
    }

    public function getCode()
    {
        $sMenu = parent::getCode();
        if(!$this->_oObject || !$this->_oObject->isFreeEmojiAllowed() || bx_is_api())
            return $sMenu;

        $iLimit = $this->_oObject->getPerUser();
        $bUndo = $this->_oObject->isUndo();
        $bFull = (!$bUndo || $iLimit > 1) && count($this->_aChosen) >= $iLimit;
        $aEmoji = [];
        foreach($this->_aChosen as $sName) {
            $aItem = $this->_oObject->getReaction($sName);
            if(!empty($aItem['emoji']))
                $aEmoji[] = $aItem['emoji'];
        }

        return $this->_oTemplate->parseHtmlByName('vote_reaction_picker.html', [
            'menu' => $sMenu,
            'value' => $this->_iValue,
            'catalog' => bx_html_attribute(BX_DOL_URL_ROOT . 'inc/js/reaction-emoji.json?v=' . (int)getParam('sys_revision')),
            'chosen' => bx_html_attribute(json_encode($aEmoji, JSON_UNESCAPED_UNICODE)),
            'undo' => (int)$bUndo,
            'full' => (int)$bFull,
            'limit' => $bFull ? _t('_vote_err_reactions_limit', $iLimit) : '',
        ]);
    }

    protected function getMenuItemsRaw()
    {
        $sJsObject = $this->_oObject->getJsObjectName();
        $aReactions = $this->_oObject->getReactions(true);
        $sDefault = $this->_oObject->getDefault();
        $iAuthorId = bx_get_logged_profile_id();
        $this->_aChosen = $iAuthorId ? $this->_oObject->getReactionsBy($this->_oObject->getId(), $iAuthorId) : [];

        $aMenuItems = array();        
        foreach($aReactions as $sName => $aReaction) {
            if($sName == $sDefault)
                continue;

            $sIcon = '';
            switch($this->_oObject->getReactionUse($aReaction)) {
                case 'icon':
                    $sIcon = $this->_oObject->getIcon($sName);
                    break;
                case 'emoji':
                    $sIcon = $this->_oObject->getEmoji($sName);
                    break;
                case 'image':
                    $sIcon = $this->_oObject->getImage($sName);
                    break;
            }

            $bChosen = in_array($sName, $this->_aChosen, true);
            $aMenuItems[] = array(
                'id' => $sName, 
                'name' => $sName, 
                'class' => '', 
                'class_add' => $bChosen ? 'bx-vr-do-chosen' : '', 
                'chosen' => $bChosen,
                'link' => 'javascript:void(0)', 
                'onclick' => 'javascript:' . $this->_oObject->getJsClickDo($sName, $this->_iValue), 
                'target' => '_self', 
                'title' => _t($aReaction['title']), 
                'icon' => $sIcon,
                'active' => 1,
                'active_api' => 1
            );
        }

        return $aMenuItems;
    }

    protected function _getMenuItem ($a)
    {
        $aResult = parent::_getMenuItem($a);
        if(empty($aResult) || !is_array($aResult))
            return $aResult;

        $aResult['title'] = '';
        $aResult['bx_if:title']['condition'] = false;

        return $aResult;
    }
    
    protected function _getMenuAttrs ($a)
    {
        $sResult = parent::_getMenuAttrs($a);
        $sResult .= ' title = "' . bx_html_attribute(_t($a['title'])) . '" aria-pressed="' . (!empty($a['chosen']) ? 'true' : 'false') . '"';
        return $sResult;
    }
}

/** @} */
