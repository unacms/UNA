<?php

class BxDolPageRowsTest extends \PHPUnit\Framework\TestCase
{
    public function testMixedWidthsAndCellCount(): void
    {
        $aRows = BxDolPageRows::parse('1;1:1:1;!1;1:2');
        $this->assertSame([
            ['full' => false, 'columns' => [1]],
            ['full' => false, 'columns' => [1, 1, 1]],
            ['full' => true, 'columns' => [1]],
            ['full' => false, 'columns' => [1, 2]],
        ], $aRows);
        $this->assertSame(7, BxDolPageRows::countCells($aRows));
    }

    public function testInvalidLayoutNeverReturnsPartialRows(): void
    {
        foreach ([null, false, ['1'], '', '!', '!!1', '1;0', '1;', ';1', '1::2', '01', '100', '-2', '1.5',
                  '1:2fr', '1;display:none', "1\n", '1:2:3:4:5:6:7', str_repeat('1;', 16) . '1'] as $mValue)
            $this->assertSame([], BxDolPageRows::parse($mValue), var_export($mValue, true));

        $sMax = implode(';', array_fill(0, 16, '!99:99:99:99:99:99'));
        $this->assertSame(96, BxDolPageRows::countCells(BxDolPageRows::parse($sMax)));
    }
}
