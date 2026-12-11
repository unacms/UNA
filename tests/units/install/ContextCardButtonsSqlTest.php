<?php

/**
 * A group's, an event's and a space's card on the site has the two buttons its card in the apps has: Join (an event's
 * Attend) and Follow. A fresh install turns them on in each module's enable.sql.
 */
class ContextCardButtonsSqlTest extends PHPUnit\Framework\TestCase
{
    /** module dir => [module] */
    protected const MODULES = [
        'groups' => ['bx_groups'],
        'events' => ['bx_events'],
        'spaces' => ['bx_spaces'],
    ];

    protected function root(): string
    {
        return __DIR__ . '/../../../';
    }

    /** The `active` flag of a snippet meta item in a module's enable.sql. */
    protected function active(string $sDir, string $sModule, string $sName): ?int
    {
        $sSql = (string)file_get_contents($this->root() . 'modules/boonex/' . $sDir . '/install/sql/enable.sql');
        if(!preg_match("/\\('" . $sModule . "_snippet_meta', '" . $sModule . "', '" . preg_quote($sName, '/') . "',[^\\n]*?, (\\d), 0, 1, \\d+\\)/", $sSql, $aMatch))
            return null;

        return (int)$aMatch[1];
    }

    public function testFreshInstallsShowJoinAndFollow(): void
    {
        foreach(self::MODULES as $sDir => list($sModule)) {
            $this->assertSame(1, $this->active($sDir, $sModule, 'join'), $sModule . ': join');
            $this->assertSame(1, $this->active($sDir, $sModule, 'subscribe'), $sModule . ': subscribe');
            // the toggles hold the way back
            $this->assertSame(0, $this->active($sDir, $sModule, 'leave'), $sModule . ': leave');
            $this->assertSame(0, $this->active($sDir, $sModule, 'unsubscribe'), $sModule . ': unsubscribe');
        }
    }
}
