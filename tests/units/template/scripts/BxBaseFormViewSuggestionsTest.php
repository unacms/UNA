<?php

class BxBaseFormViewSuggestionsTest extends BxDolTestCase
{
    private function render(bool $dynamic, array $attrs = [], array $custom = []): array
    {
        $form = new class(['form_attrs' => ['id' => 'lookup', 'method' => 'post'], 'inputs' => []]) extends BxTemplFormView {
            public function suggestions(bool $dynamic, array $input): array
            {
                $this->_bDynamicMode = $dynamic;
                $html = $this->genCustomInputUsernamesSuggestions($input);
                return [$html, $this->_aJs, $this->_aCss];
            }
        };

        return $form->suggestions($dynamic, [
            'name' => 'client', 'type' => 'custom', 'caption' => 'Client',
            'ajax_get_suggestions' => BX_DOL_URL_ROOT . 'suggest?source=test&extra=1',
            'placeholder' => 'Find "client"', 'attrs' => $attrs, 'custom' => $custom,
        ]);
    }

    public function testRegularFormLoadsOnlyTheSuggestionsWidgetForThisField(): void
    {
        [$html, $js, $css] = $this->render(false);
        $this->assertContains('jquery.dolSuggestions.js', array_merge(...array_values($js)));
        $this->assertStringNotContainsString('jquery-ui', json_encode([$js, $css, $html]));
        $this->assertStringContainsString('bx_autocomplete_fields(', $html);
        $document = new DOMDocument();
        $document->loadHTML($html);
        $x = new DOMXPath($document);
        $this->assertSame(1, $x->query('//input[@type="text" and not(@name)]')->length);
        $this->assertSame('Find "client"', $x->evaluate('string(//div/@data-placeholder)'));
        $this->assertSame(_t('_sys_search_window_count', '{0}'), $x->evaluate('string(//div/@data-results)'));
    }

    public function testPopupLoadsSuggestionsOnDemandAndKeepsTheSelectionCallback(): void
    {
        [$html] = $this->render(true, [], ['only_once' => true, 'on_select' => 'onClientSelected']);
        $this->assertStringContainsString('jquery.dolSuggestions.js', $html);
        $this->assertStringContainsString('typeof($.fn.dolSuggestions)', $html);
        $this->assertStringNotContainsString('jquery-ui', $html);
        $this->assertStringContainsString('bx-form-input-autotoken-single', $html);
        $this->assertStringContainsString('"client", 1, 1, onClientSelected)', $html);
    }

    public function testDisabledLabelsHaveNoLookupOrEditableInput(): void
    {
        [$html, $js, $css] = $this->render(true, ['disabled' => 'disabled']);
        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringNotContainsString('bx_autocomplete_fields', $html);
        $this->assertStringNotContainsString('jquery.dolSuggestions', json_encode([$js, $html]));
        $this->assertStringNotContainsString('jquery-ui', json_encode([$js, $css]));
    }
}
