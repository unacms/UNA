<?php

class BxBaseFormViewRangeTest extends BxDolTestCase
{
    private function render(string $type, string $value, array $attrs, string $caption = 'Age'): DOMXPath
    {
        $form = new BxTemplFormView(['form_attrs' => ['id' => 'range-test', 'method' => 'post'], 'inputs' => []]);
        $field = ['name' => 'age', 'caption' => $caption, 'type' => $type, 'value' => $value, 'attrs' => $attrs];
        $document = new DOMDocument();
        $document->loadHTML($form->genInputStandard($field));
        return new DOMXPath($document);
    }

    public function testCallerLabelIsQuotedWhenThereIsNoCaption(): void
    {
        $label = 'Price "per day"';
        $x = $this->render('slider', '5', ['aria-label' => $label], '');
        $this->assertSame($label, $x->evaluate('string(//input[@type="range"]/@aria-label)'));
    }

    public function testSingleSliderKeepsNamedValueAndBounds(): void
    {
        $x = $this->render('slider', '2.5', ['min' => 0, 'max' => 10, 'step' => '0.5']);
        $this->assertSame(1, $x->query('//input[@name]')->length);
        $this->assertSame(1, $x->query('//input[@name="age" and @value="2.5" and @min="0" and @max="10" and @step="0.5"]')->length);
        $this->assertSame(1, $x->query('//input[@type="range" and @aria-label="Age" and not(@name)]')->length);
    }

    public function testRangeEndpointsAreNamedForReadersAndExcludedFromSubmission(): void
    {
        $x = $this->render('doublerange', '18-99', ['min' => 0, 'max' => 100]);
        $this->assertSame(1, $x->query('//input[@name]')->length);
        $this->assertSame('18-99', $x->evaluate('string(//input[@name="age"]/@value)'));
        $labels = $x->query('//input[@type="range"]/@aria-label');
        $this->assertSame(2, $labels->length);
        $this->assertSame('Age ' . _t('_sys_form_range_min'), $labels->item(0)->value);
        $this->assertSame('Age ' . _t('_sys_form_range_max'), $labels->item(1)->value);
    }

    public function testCustomDividerIsUsedForTheInitialValue(): void
    {
        $x = $this->render('doublerange', '', ['min' => 1, 'max' => 9, 'range-divider' => '..']);
        $this->assertSame('1..9', $x->evaluate('string(//input[@name="age"]/@value)'));
    }

    public function testOtherInputsDoNotGetRangeControls(): void
    {
        $x = $this->render('number', '0', ['min' => 0, 'max' => 10]);
        $this->assertSame(0, $x->query('//input[@type="range"]')->length);
    }
}
