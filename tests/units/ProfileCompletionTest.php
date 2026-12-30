<?php

class ProfileCompletionTest extends BxDolTestCase
{
    private function inputs(): array
    {
        $aInputs = [];
        foreach (['fullname' => 'text', 'picture' => 'files', 'custom' => 'text', 'birthday' => 'datepicker',
            'description' => 'textarea', 'location' => 'location', 'allow_view_to' => 'select',
            'control' => 'hidden', 'disabled' => 'text', 'fixed' => 'text', 'unknown' => 'text'] as $sName => $sType)
            $aInputs[$sName] = ['type' => $sType, 'name' => $sName, 'caption' => $sName];

        $aInputs['birthday']['required'] = true;
        $aInputs['description']['html'] = true;
        $aInputs['disabled']['attrs']['disabled'] = 'disabled';
        $aInputs['fixed']['attrs']['readonly'] = 'readonly';
        return $aInputs;
    }

    private function data(): array
    {
        return ['fullname' => 'Member', 'picture' => 0, 'custom' => '0', 'birthday' => '0000-00-00',
            'description' => '<p><br></p>', 'location' => [], 'allow_view_to' => '', 'control' => '',
            'disabled' => '', 'fixed' => ''];
    }

    public function testProgressUsesEligibleFieldsBeforeLimitingTheList(): void
    {
        $aResult = BxDolProfileCompletion::questions($this->inputs(), $this->data(), 'all', [], 2, false);
        $this->assertSame(33, $aResult['percent']);
        $this->assertSame(['picture', 'birthday'], array_column($aResult['questions'], 'name'));
        $aResult = BxDolProfileCompletion::questions($this->inputs(), $this->data(), 'all', [], 0, true);
        $this->assertEqualsCanonicalizing(['picture', 'birthday', 'description', 'location'], array_column($aResult['questions'], 'name'));
    }

    public function testRequiredOnlyAndCompletedFields(): void
    {
        $aData = $this->data();
        $aResult = BxDolProfileCompletion::questions($this->inputs(), $aData, 'required', [], 0, false);
        $this->assertSame(['birthday'], array_column($aResult['questions'], 'name'));
        $aData['birthday'] = '1990-01-01';
        $this->assertSame(['percent' => 100, 'questions' => []],
            BxDolProfileCompletion::questions($this->inputs(), $aData, 'required', [], 0, false));
    }

    public function testSelectedFieldsAreBoundToTheConfiguredModuleAndDisplayOrder(): void
    {
        $sList = 'example: custom, picture, description,unknown';
        $this->assertSame([], BxDolProfileCompletion::selectedFields('other', $sList));
        $this->assertSame([], BxDolProfileCompletion::selectedFields('example', 'custom'));
        $aFields = BxDolProfileCompletion::selectedFields('example', $sList);
        $aResult = BxDolProfileCompletion::questions($this->inputs(), $this->data(), 'selected', $aFields, 0, false);
        $this->assertSame(33, $aResult['percent']);
        $this->assertSame(['picture', 'description'], array_column($aResult['questions'], 'name'));
        $this->assertSame([], BxDolProfileCompletion::questions($this->inputs(), $this->data(), 'invalid', [], 1, true)['questions']);
    }

    public function testDismissalExpiresAtConfiguredSecondOrStaysHidden(): void
    {
        $this->assertFalse(BxDolProfileCompletion::isDismissed(0, 0, 100));
        $this->assertTrue(BxDolProfileCompletion::isDismissed(10, 0, 100));
        $this->assertTrue(BxDolProfileCompletion::isDismissed(10, 5, 14));
        $this->assertFalse(BxDolProfileCompletion::isDismissed(10, 5, 15));
    }

    public function testStudioDatesSetsAndZeroValuedChoices(): void
    {
        $aInputs = [];
        $aData = [];
        foreach ([
            ['datepicker', 0], ['datetime', '0000-00-00 00:00:00'], ['datetime', '0'], ['dateselect', '0000-00-00'],
            ['checkbox_set', 0], ['select_multiple', '0'], ['radio_set', ''], ['select', 0, [1 => 'One']],
            ['radio_set', 0, [['key' => 1, 'value' => 'One']]],
            ['number', 0], ['text', '0'], ['select', '0', [0 => 'Zero']],
            ['radio_set', 0, [['key' => '0', 'value' => 'Zero']]], ['select_multiple', 8], ['datetime', 123]
        ] as $i => $aField) {
            $sName = 'custom_' . $i;
            $aInputs[] = ['name' => $sName, 'caption' => $sName, 'type' => $aField[0],
                'required' => true, 'values' => $aField[2] ?? []];
            $aData[$sName] = $aField[1];
        }
        $aResult = BxDolProfileCompletion::questions($aInputs, $aData, 'required', [], 0, false);
        $this->assertSame(array_slice(array_keys($aData), 0, 9), array_column($aResult['questions'], 'name'));
        $this->assertSame(40, $aResult['percent']);
    }
}
