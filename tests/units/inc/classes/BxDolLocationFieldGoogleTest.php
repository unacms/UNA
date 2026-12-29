<?php

/**
 * The text of an address search goes to Google encoded once.
 */
class BxDolLocationFieldGoogleTest extends \PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerAddresses')]
    public function testAutocompleteTextIsEncodedOnce(string $sText, string $sEncoded): void
    {
        $oField = (new ReflectionClass(BxDolLocationFieldGoogle::class))->newInstanceWithoutConstructor();

        $sUrl = (new ReflectionMethod($oField, '_getAutocompleteUrl'))->invoke($oField, $sText);

        $this->assertStringContainsString('input=' . $sEncoded, $sUrl);

        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aParams);
        $this->assertSame($sText, $aParams['input']);
    }

    public static function providerAddresses(): array
    {
        return [
            ['France', 'France'],
            ['Paris 10', 'Paris%2010'],
            ['İzmir', '%C4%B0zmir'],
            ['München', 'M%C3%BCnchen'],
            ['Москва', '%D0%9C%D0%BE%D1%81%D0%BA%D0%B2%D0%B0'],
        ];
    }
}
