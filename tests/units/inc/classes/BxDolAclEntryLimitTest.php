<?php

class BxDolAclEntryLimitTest extends \PHPUnit\Framework\TestCase
{
    public function testCurrentLimitIsOptInAndDoesNotClaimOtherActionParameters(): void
    {
        $this->assertSame(0, BxDolAcl::currentEntryLimit(null));
        $this->assertSame(0, BxDolAcl::currentEntryLimit(''));
        $this->assertSame(5, BxDolAcl::currentEntryLimit('entries:5'));
        $this->assertSame(999999999, BxDolAcl::currentEntryLimit('entries:999999999'));

        foreach (['5', 5, 'entries:0', 'entries:-2', 'entries:1000000000', 'custom:5', "entries:1\n"] as $mixedValue)
            $this->assertNull(BxDolAcl::currentEntryLimit($mixedValue));
    }
}
