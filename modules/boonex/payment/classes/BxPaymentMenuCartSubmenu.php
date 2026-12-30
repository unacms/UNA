<?php defined('BX_DOL') or die('hack attempt');

/** Resolve the stock Checkout destination before web and app links are formatted. */
class BxPaymentMenuCartSubmenu extends BxTemplMenu
{
    protected function _getMenuItem($a)
    {
        if ($a['name'] === 'cart' && $a['module'] === $this->_aObject['module']) {
            $oModule = BxDolModule::getInstance($this->_aObject['module']);
            if ($oModule)
                $a['link'] = $oModule->getCartMenuLink($a['link'], !$this->_bIsApi && $this->_aObject['cache'] !== 'off');
        }

        return parent::_getMenuItem($a);
    }
}
