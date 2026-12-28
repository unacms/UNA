<?php

class CronSetupTest extends \PHPUnit\Framework\TestCase
{
    public function testManagedRunnerDoesNotSuggestAnotherSchedule(): void
    {
        $previous = getenv('UNA_CRON_RUNNER');
        try {
            putenv('UNA_CRON_RUNNER=docker');
            self::assertNull(BxDolCron::getCrontab());
            putenv('UNA_CRON_RUNNER');
            $line = BxDolCron::getCrontab();
            self::assertStringContainsString('* * * * * ', $line);
            self::assertStringContainsString(" -q '" . BX_DIRECTORY_PATH_ROOT . "periodic/cron.php'", $line);
        } finally {
            putenv($previous === false ? 'UNA_CRON_RUNNER' : 'UNA_CRON_RUNNER=' . $previous);
        }
    }

    public function testCrontabQuotesPathsAndProtectsTheSchedule(): void
    {
        $format = new ReflectionMethod(BxDolCron::class, 'formatCrontab');
        $line = $format->invoke(null, '/php dir/php', "/srv/Pat's 100% site/periodic/cron.php", 'jobs+una@example.org');
        self::assertSame("MAILTO=jobs+una@example.org\n* * * * * '/php dir/php' -q '/srv/Pat'\\''s 100\\% site/periodic/cron.php'", $line);

        $line = $format->invoke(null, '/bin/php', "/srv/site\nanother job", "jobs@example.org\nanother job");
        self::assertStringNotContainsString("\n", $line);
        self::assertStringNotContainsString('another job', $line);
        self::assertStringNotContainsString('MAILTO=', $line);
    }
}
