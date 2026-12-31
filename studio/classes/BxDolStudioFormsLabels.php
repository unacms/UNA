<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

class BxDolStudioFormsLabels extends BxTemplStudioGrid
{
    protected $_oLabel;

    protected $_iParent;
    protected $_aParent;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->oDb = new BxDolStudioFormsQuery();

        $this->_oLabel = BxDolLabel::getInstance();

        $this->_iParent = bx_get('parent') !== false ? (int)bx_get('parent') : 0;
        $this->_aQueryAppend['parent'] = $this->_iParent;

        $this->_aParent = array();
        if(!empty($this->_iParent))
            $this->_aParent = $this->_oLabel->getLabels(array('type' => 'id', 'id' => $this->_iParent));
    }

    protected function _delete ($mixedId)
    {
        $aChildren = $this->_oLabel->getLabels(['type' => 'parent', 'parent' => $mixedId]);
        if(!empty($aChildren) && is_array($aChildren))
            foreach($aChildren as $aChild)
                $this->_delete($aChild['id']);

        $this->_oLabel->onDelete($mixedId);

        return parent::_delete($mixedId);
    }

    protected function getBuilderOrderScope()
    {
        return (string)$this->_iParent;
    }

    protected function _getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage)
    {
        $this->_aOptions['source'] .= $this->oDb->prepareAsString(" AND `parent`=?", $this->_iParent);

        return parent::_getDataSql($sFilter, $sOrderField, $sOrderDir, $iStart, $iPerPage);
    }
}

/** @} */
