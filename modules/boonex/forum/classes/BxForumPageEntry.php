<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Forum Forum
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry create/edit pages
 */
class BxForumPageEntry extends BxBaseModTextPageEntry
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_forum';
        parent::__construct($aObject, $oTemplate);

        $this->_oModule->_oTemplate->addJs(array('main.js', 'entry.js'));
        $this->_oModule->_oTemplate->addCss(array('main-media-phone.css', 'main-media-tablet.css', 'main-media-desktop.css'));
    }

    public function getCode()
    {
    	if(empty($this->_aContentInfo) || !is_array($this->_aContentInfo))
    		return parent::getCode();

    	$CNF = &$this->_oModule->_oConfig->CNF;

    	$aCategory = $this->_oModule->_oDb->getCategories(array('type' => 'by_category', 'category' => $this->_aContentInfo[$CNF['FIELD_CATEGORY']]));
    	if(!empty($aCategory['visible_for_levels']) && !BxDolAcl::getInstance()->isMemberLevelInSet($aCategory['visible_for_levels']))
    		return $this->_oTemplate->displayAccessDenied();

        $sCode = parent::getCode();
        if ($sCode && $this->_isMetaAllowed())
            $this->_markRepliesRead();

        return $this->_oModule->_oTemplate->getJsCode('entry') . $sCode;
    }

    public function getPageAPI($aBlocks = [])
    {
        $aPage = parent::getPageAPI($aBlocks);
        // A partial block refresh or a page that only asks the visitor to sign in
        // isn't a visit to the discussion.
        if (!$aBlocks && !empty($aPage['elements']) && $this->_isMetaAllowed())
            $this->_markRepliesRead();

        return $aPage;
    }

    protected function _markRepliesRead()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iProfile = bx_get_logged_profile_id();
        $iLast = (int)($this->_aContentInfo[$CNF['FIELD_LR_COMMENT_ID']] ?? 0);
        if ($iProfile && $iLast && $this->_aObject['object'] == 'bx_forum_view_entry'
            && ($_SERVER['REQUEST_METHOD'] ?? '') != 'HEAD' && empty($_SERVER['HTTP_SEC_PURPOSE']) && empty($_SERVER['HTTP_PURPOSE']))
            $this->_oModule->_oDb->readReplies($this->_aContentInfo[$CNF['FIELD_ID']], $iProfile, $iLast);
    }
}

/** @} */
