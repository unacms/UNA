<?php

/**
 * Time logged from the apps: the apps leave out the fields that are empty (no hours, no note),
 * so a missing field is nothing, not an undefined key.
 */
class BxTasksTimeApiReportTest extends BxDolTestCase
{
    protected function setUp(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_tasks'))
            $this->markTestSkipped('bx_tasks module is not installed.');

        if (!class_exists('BxTasksTime', false))
            require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/tasks/classes/BxTasksTime.php');
    }

    public function testMissingHoursAndNoteAreNothing()
    {
        $aInsert = $this->report(['value_m' => 30]);

        $this->assertSame(30, $aInsert['value']);
        $this->assertSame('', $aInsert['text']);
    }

    public function testMissingMinutesAreNothing()
    {
        $aInsert = $this->report(['value_h' => 2, 'text' => 'Layout']);

        $this->assertSame(120, $aInsert['value']);
        $this->assertSame('Layout', $aInsert['text']);
    }

    /**
     * Runs the API report with $aParams and returns what it would insert. Any warning (an undefined key) fails the test.
     */
    protected function report(array $aParams): array
    {
        $oForm = new class {
            public array $aInsert = [];
            public function insert($aValues) { $this->aInsert = $aValues; return 0; }
            public function getCleanValue($sKey) { return null; }
        };

        $oTime = new class('bx_tasks_time', 1) extends BxTasksTime {
            public function __construct($sSystem, $iId)
            {
                parent::__construct($sSystem, $iId);
                $this->_bIsApi = true;
            }
            public function isAllowedReport($isPerformAction = false) { return true; }
            public function callReport($aParams, &$oForm) { return $this->_report(false, $aParams, $oForm); }
        };

        set_error_handler(function ($iErrno, $sError, $sFile, $iLine) {
            throw new ErrorException($sError, 0, $iErrno, $sFile, $iLine);
        }, E_WARNING | E_NOTICE);
        try {
            $aResult = $oTime->callReport($aParams, $oForm);
        }
        finally {
            restore_error_handler();
        }

        $this->assertSame(3, $aResult['code'] ?? null, 'The stub form saves nothing.');

        return $oForm->aInsert;
    }
}
