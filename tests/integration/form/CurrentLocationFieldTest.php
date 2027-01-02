<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CurrentLocationFieldTest extends BxDolIntegrationTestCase
{
    public static function providers(): array
    {
        return [['sys_google'], ['sys_plain']];
    }

    private function render(string $provider, array $options = []): string
    {
        $form = clone BxDolForm::getObjectInstance('sys_account', 'sys_account_create');
        $input = $options + ['name' => 'location', 'type' => 'location', 'manual_input' => true];
        return BxDolLocationField::getObjectInstance($provider)->genInputLocation($input, $form);
    }

    #[DataProvider('providers')]
    public function testOneButtonPerEditableAddress(string $provider): void
    {
        $html = $this->render($provider);
        $this->assertSame(1, substr_count($html, 'bx-location-current'));
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString(_t('_sys_location_use_current'), $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertSame(1, substr_count($html, 'BxDolLocationField.js'));
        $this->assertStringNotContainsString('getCurrentPosition', $html);
        foreach (BxDolForm::$LOCATION_INDEXES as $key) {
            $this->assertSame(1, substr_count($html, 'name="location_' . $key . '"'), $key);
        }
    }

    #[DataProvider('providers')]
    public function testAutomaticAndLockedInputsHaveNoLocateButton(string $provider): void
    {
        $auto = $this->render($provider, ['manual_input' => false]);
        $this->assertStringNotContainsString('bx-location-current', $auto);
        $this->assertStringNotContainsString('BxDolLocationField.js', $auto);
        $this->assertStringContainsString('getCurrentPosition', $auto);
        foreach (['readonly', 'disabled'] as $attr) {
            $this->assertStringNotContainsString('bx-location-current', $this->render($provider, ['attrs' => [$attr => true]]));
        }
    }

    public function testEventFilterKeepsOnlyTheConfiguredAddressFields(): void
    {
        $html = $this->render('sys_plain', ['minimized' => true, 'name' => 'by_location']);
        $this->assertStringContainsString('bx-location-current', $html);
        foreach (['lat', 'lng', 'country', 'city', 'state'] as $key) {
            $this->assertStringContainsString('name="by_location_' . $key . '"', $html);
        }
        foreach (['street', 'street_number', 'zip'] as $key) {
            $this->assertStringNotContainsString('name="by_location_' . $key . '"', $html);
        }
    }
}
