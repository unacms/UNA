<?php

/**
 * The search window's dropdowns ("+ Filter", a filter's picker) open under the chips. The window scrolls its own results within its
 * own height, so the popup around it must not clip them: a dropdown taller than the window (only the hint showing) reaches past its
 * bottom edge, and on a short screen it scrolls inside itself. Read from the CSS, so a clipping rule that comes back fails here.
 */
class SearchWindowDropdownCssTest extends \PHPUnit\Framework\TestCase
{
    private static function css(): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../template/css/tailwind.css');
        if ($s === false)
            self::fail('template/css/tailwind.css is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testThePopupDoesNotClipTheWindowsDropdowns(): void
    {
        $this->assertMatchesRegularExpression(
            '/\.bx-artificer \.bx-popup-box-wrapper\.bx-search-window-wrapper:not\(\.bx-popup-full-screen\) > \.bx-popup-gap > \.bx-popup-box\.bx-search-window-box > \.bx-popup-content \{\s*@apply overflow-visible;/',
            self::css(),
            'The search popup\'s content is not a scroller: it outranks the shared popup content rule (overflow-y: auto) that cut the dropdowns off.'
        );
    }

    public function testADropdownFitsTheScreenAndScrollsInside(): void
    {
        $this->assertMatchesRegularExpression(
            '/\.bx-search-window-dropdown \{\s*@apply [^;]*\bmax-h-\[min\(20rem,calc\(100dvh-13rem\)\)\][^;]*\boverflow-y-auto\b/',
            self::css(),
            'At most 20rem and never past the screen\'s bottom, its rows scrolling inside.'
        );
    }
}
