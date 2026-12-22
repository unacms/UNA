<?php

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Prometheus text of the site metrics endpoint: escaping, NaN, names and the Bearer token.
 */
class MetricsFormatTest extends BxDolTestCase
{
    public function testGaugeWithHelpAndType()
    {
        $this->assertSame(
            "# HELP una_users Registered users.\n# TYPE una_users gauge\nuna_users 42\n",
            BxDolMetrics::formatMetric('una_users', 'Registered users.', 'gauge', [['value' => 42]])
        );
    }

    public function testTypeFallsBackToGauge()
    {
        $this->assertStringContainsString('# TYPE una_x gauge', BxDolMetrics::formatMetric('una_x', 'h', 'histogram', [['value' => 1]]));
        $this->assertStringContainsString('# TYPE una_x_total counter', BxDolMetrics::formatMetric('una_x_total', 'h', 'counter', [['value' => 1]]));
    }

    public function testNullValueIsNaN()
    {
        $this->assertStringContainsString("una_x NaN\n", BxDolMetrics::formatMetric('una_x', 'h', 'gauge', [['value' => null]]));
        $this->assertStringContainsString("una_x NaN\n", BxDolMetrics::formatMetric('una_x', 'h', 'gauge', [[]]));
        $this->assertStringContainsString("una_x NaN\n", BxDolMetrics::formatMetric('una_x', 'h', 'gauge', [['value' => 'abc']]));
    }

    #[DataProvider('providerForValues')]
    public function testFormatValue($mixed, $sExpected)
    {
        $this->assertSame($sExpected, BxDolMetrics::formatValue($mixed));
    }

    public static function providerForValues()
    {
        return [
            [0, '0'],
            [7, '7'],
            ['12', '12'],
            [1.0, '1'],
            [1767225600, '1767225600'],
            [0.5, '0.5'],
            [-3, '-3'],
            [INF, '+Inf'],
            [-INF, '-Inf'],
            [NAN, 'NaN'],
            [null, 'NaN'],
            ['x', 'NaN'],
        ];
    }

    public function testLabelValuesAreEscaped()
    {
        $this->assertSame('a\\\\b', BxDolMetrics::escapeLabelValue('a\\b'));
        $this->assertSame('say \\"hi\\"', BxDolMetrics::escapeLabelValue('say "hi"'));
        $this->assertSame('one\\ntwo', BxDolMetrics::escapeLabelValue("one\ntwo"));
        $this->assertSame('one\\ntwo', BxDolMetrics::escapeLabelValue("one\r\ntwo"));

        $s = BxDolMetrics::formatMetric('una_build_info', 'h', 'gauge', [['labels' => ['version' => '1"2'], 'value' => 1]]);
        $this->assertStringContainsString("una_build_info{version=\"1\\\"2\"} 1\n", $s);
    }

    public function testHelpIsOneLine()
    {
        $s = BxDolMetrics::formatMetric('una_x', "first\nsecond \\ third", 'gauge', [['value' => 1]]);
        $this->assertStringContainsString("# HELP una_x first\\nsecond \\\\ third\n", $s);
        $this->assertSame(3, substr_count($s, "\n"), 'HELP, TYPE and one sample');
    }

    public function testInvalidNamesAreLeftOut()
    {
        $this->assertSame('', BxDolMetrics::formatMetric('una-bad name', 'h', 'gauge', [['value' => 1]]));
        $this->assertSame('', BxDolMetrics::formatMetric('1una', 'h', 'gauge', [['value' => 1]]));

        $s = BxDolMetrics::formatMetric('una_x', 'h', 'gauge', [['labels' => ['bad-label' => 'v', 'ok' => 'v'], 'value' => 1]]);
        $this->assertStringContainsString('una_x{ok="v"} 1', $s);
        $this->assertStringNotContainsString('bad-label', $s);
    }

    public function testSeveralSamples()
    {
        $s = BxDolMetrics::formatMetric('una_x', 'h', 'gauge', [
            ['labels' => ['kind' => 'a'], 'value' => 1],
            ['labels' => ['kind' => 'b'], 'value' => 2],
        ]);
        $this->assertStringContainsString("una_x{kind=\"a\"} 1\nuna_x{kind=\"b\"} 2\n", $s);
        $this->assertSame(1, substr_count($s, '# TYPE'));
    }

    #[DataProvider('providerForBearer')]
    public function testParseBearer($sHeader, $sExpected)
    {
        $this->assertSame($sExpected, BxDolMetrics::parseBearer($sHeader));
    }

    public static function providerForBearer()
    {
        return [
            ['Bearer abc123', 'abc123'],
            ['bearer abc123', 'abc123'],
            ['  Bearer   abc123  ', 'abc123'],
            ['Bearer', ''],
            ['Bearer ', ''],
            ['Basic abc123', ''],
            ['abc123', ''],
            ['', ''],
            ['Bearer a b', ''],
        ];
    }
}
