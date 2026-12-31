<?php

class BxDolExperimentsTest extends BxDolTestCase
{
    public function testKeysArePortableAndBounded(): void
    {
        foreach(['example', 'a0_b', str_repeat('a', 64)] as $sKey)
            $this->assertTrue(BxDolExperiments::isValidName($sKey));

        foreach([null, [], '', '0', 'A', '_abc', 'two words', "line\n", '<script>', str_repeat('a', 65)] as $mixed)
            $this->assertFalse(BxDolExperiments::isValidName($mixed));
    }

    public function testGuestsAndUnknownFlags(): void
    {
        $this->assertSame('A', BxDolExperiments::variantFor([], 1));
        $this->assertSame('A', BxDolExperiments::variantFor(['mode' => 'off'], 1));
        $this->assertSame('A', BxDolExperiments::variantFor(['mode' => 'test'], 0));
        $this->assertSame('B', BxDolExperiments::variantFor(['mode' => 'on'], 0));
        $this->assertSame('B', BxDolExperiments::variantFor(['mode' => 'on'], 1));
    }

    public function testIncreasingTheShareKeepsExistingParticipants(): void
    {
        $aFlag = ['name' => 'sample', 'mode' => 'test'];
        $aFirst = $aFlag + ['percent_b' => 25];
        $aLarger = $aFlag + ['percent_b' => 50];
        $aOther = ['name' => 'another'] + $aFirst;
        $aAccounts = range(1, 1000);
        $fGroupB = static function($aTest) use ($aAccounts) {
            return array_filter($aAccounts, static fn($iAccount) => BxDolExperiments::variantFor($aTest, $iAccount) === 'B');
        };

        $aGroup = $fGroupB($aFirst);
        $this->assertEqualsWithDelta(250, count($aGroup), 50);
        $this->assertEqualsWithDelta(500, count($fGroupB($aLarger)), 50);
        $this->assertSame([], array_diff($aGroup, $fGroupB($aLarger)));
        $this->assertNotSame($aGroup, $fGroupB($aOther));
        $this->assertSame($aGroup, $fGroupB($aFirst));
    }
}
