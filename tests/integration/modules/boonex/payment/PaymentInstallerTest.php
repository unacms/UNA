<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PaymentInstallerTest extends BxDolIntegrationTestCase
{
    public function testDefaultChangesReachTheAlreadyLoadedPaymentService(): void
    {
        $oPayments = BxDolPayments::getInstance();
        $sDefault = getParam('sys_default_payment');
        $sActive = $oPayments->getActive();
        $oInstaller = new class extends BxBaseModPaymentInstaller {
            public function __construct()
            {
                $this->_sParamDefaultPayment = 'sys_default_payment';
            }

            public function selectDefault($sName)
            {
                $this->setDefaultPayment($sName);
            }
        };

        try {
            // A module enabled before Payments has already obtained the singleton.
            $oInstaller->selectDefault('');
            $oInstaller->selectDefault('test_payment_provider');
            $this->assertSame('test_payment_provider', getParam('sys_default_payment'));
            $this->assertSame('test_payment_provider', $oPayments->getActive());

            $oInstaller->selectDefault('');
            $this->assertSame('', getParam('sys_default_payment'));
            $this->assertSame('', $oPayments->getActive());
        } finally {
            setParam('sys_default_payment', $sDefault);
            $oPayments->setActive($sActive);
        }
    }
}
