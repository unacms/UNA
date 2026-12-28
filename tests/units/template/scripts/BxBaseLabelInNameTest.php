<?php

class BxBaseLabelInNameTest extends BxDolTestCase
{
    public function testVisibleCaptionIsPartOfTheNameOnEveryStandardControl(): void
    {
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'label-test', 'method' => 'post'], 'inputs' => []]);
        foreach (['text' => 'Standard', 'textarea' => 'Textarea', 'select' => 'Select', 'switcher' => 'Switcher', 'submit' => 'Button'] as $sType => $sMethod) {
            $aInput = [
                'type' => $sType, 'name' => 'test', 'caption' => '<b>Test</b> field',
                'value' => $sType === 'submit' ? 'Test field' : '1', 'values' => ['1' => 'First'],
                'area_label' => 'More "detail"',
            ];
            $sHtml = $oForm->{'genInput' . $sMethod}($aInput);
            $this->assertStringContainsString('aria-label="Test field More &quot;detail&quot;"', $sHtml, $sType);
            if ($sType === 'switcher')
                $this->assertMatchesRegularExpression('/<button [^>]*role="switch"[^>]*aria-label="Test field More &quot;detail&quot;"/', $sHtml);
        }
    }

    public function testAlreadyDescriptiveNamesAndNativeChoices(): void
    {
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'label-test'], 'inputs' => []]);
        $aInput = ['type' => 'text', 'name' => 'test', 'caption' => 'Café name', 'attrs' => ['aria-label' => 'Edit CAFÉ   name']];
        $this->assertStringContainsString('aria-label="Edit CAFÉ   name"', $oForm->genInputStandard($aInput));

        $aChoice = ['type' => 'radio', 'name' => 'choice', 'label' => 'First', 'value' => '1'];
        $this->assertStringNotContainsString('aria-label=', $oForm->genInputStandard($aChoice));
        $aChoice['attrs']['aria-label'] = 'Option';
        $this->assertStringContainsString('aria-label="First Option"', $oForm->genInputStandard($aChoice));
    }

    public function testMenuKeepsVisibleWordsAndIconOnlyUsesTheConfiguredName(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_footer');
        $aItem = ['title' => 'Learn more', 'area_label' => 'About accessibility'];
        $this->assertSame('Learn more About accessibility', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
        $aItem['icon_only'] = 1;
        $this->assertSame('About accessibility', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
        $aItem['icon_only'] = 0;
        $aItem['area_label'] = 'Learn more about accessibility';
        $this->assertSame('Learn more about accessibility', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
    }
}
