<?php

class RegistrationCheckTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/scripts/release/check/registrations.lib.php';
    }

    public function testOnlyCompletelyAbsentRegistrationsCanBeRecreated(): void
    {
        $aData = [
            'handlers' => [['alert_unit' => 'sample', 'alert_action' => 'added']],
            'alerts' => [['unit' => 'sample', 'action' => 'added']],
        ];
        $aFound = ['sample' => ['added' => true]];
        $this->assertSame('none', RegistrationCheck::reputationState([], [], []));
        $this->assertSame('missing', RegistrationCheck::reputationState($aData, [], []));
        $this->assertSame('partial', RegistrationCheck::reputationState($aData, $aFound, []));
        $this->assertSame('partial', RegistrationCheck::reputationState($aData, [], $aFound));
        $this->assertSame('complete', RegistrationCheck::reputationState($aData, $aFound, $aFound));
    }

    public function testValidateTheEntireSelectionBeforeWriting(): void
    {
        $aPlan = ['feed:example' => static fn() => true, 'reputation:example' => null];
        $this->assertFalse(RegistrationCheck::canApply([], $aPlan));
        $this->assertFalse(RegistrationCheck::canApply(['feed:example', 'other'], $aPlan));
        $this->assertFalse(RegistrationCheck::canApply(['feed:example', 'reputation:example'], $aPlan));
        $this->assertTrue(RegistrationCheck::canApply(['feed:example'], $aPlan));
    }
}
