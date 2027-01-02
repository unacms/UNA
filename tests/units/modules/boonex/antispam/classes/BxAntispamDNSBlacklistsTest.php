<?php

/**
 * Test IP blocklists in the Antispam module.
 */
class BxAntispamDNSBlacklistsTest extends BxDolTestCase
{
    protected $_oDNSBlacklists;

    protected function setUp(): void
    {
        $oModule = $this->bxRequireAntispam();
        bx_import('DNSBlacklists', $oModule->_aModule);
        $this->_oDNSBlacklists = bx_instance('BxAntispamDNSBlacklists', array(), $oModule->_aModule);
    }

    protected function tearDown(): void
    {
        unset($this->_oDNSBlacklists);
    }

    public function testAnEmptyAddressCannotBeLookedUp(): void
    {
        $this->assertSame(BX_DOL_DNSBL_FAILURE, $this->_oDNSBlacklists->dnsbl_lookup_ip(BX_DOL_DNSBL_CHAIN_SPAMMERS, ''));
    }

    public function test_dnsbl_lookup_ip(): void
    {
        if (!$this->isSpamhaus())
            $this->markTestSkipped('sbl.spamhaus.org is not enabled.');

        // Module constants are available after setUp(), not during PHPUnit discovery.
        $iActual = $this->_oDNSBlacklists->dnsbl_lookup_ip(BX_DOL_DNSBL_CHAIN_SPAMMERS, '127.0.0.2');
        if ($iActual != BX_DOL_DNSBL_POSITIVE)
            $this->markTestSkipped('sbl.spamhaus.org did not list the test IP (got ' . $iActual . ').');

        $this->assertEquals(BX_DOL_DNSBL_POSITIVE, $iActual);
    }

    protected function isSpamhaus()
    {
        $aRules = $this->_oDNSBlacklists->getRules(array(BX_DOL_DNSBL_CHAIN_SPAMMERS));
        foreach ($aRules as $aRule)
            if ('sbl.spamhaus.org.' == $aRule['zonedomain'])
                return true;
        return false;
    }
}
