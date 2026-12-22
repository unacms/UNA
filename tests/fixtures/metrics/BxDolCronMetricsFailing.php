<?php defined('BX_DOL') or die('hack attempt');

/**
 * A cron job that always fails, for MetricsCronTest.
 */
class BxDolCronMetricsFailing extends BxDolCron
{
    public function processing()
    {
        throw new Exception('Cron job failed on purpose (MetricsCronTest)');
    }
}
