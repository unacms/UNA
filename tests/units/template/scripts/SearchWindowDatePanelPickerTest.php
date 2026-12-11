<?php

/**
 * The search window's date panel keeps the browser's own date picker: the results page doesn't load flatpickr, and the popup
 * gets its panels by AJAX without the form scripts. Its inputs say so (data-native-picker) and the form scripts leave them
 * alone, and a page without flatpickr doesn't stop at a date field ("flatpickr is not defined" on searchKeyword.php).
 * Read from the files, so a change that brings the error back fails here.
 */
class SearchWindowDatePanelPickerTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testTheDatePanelInputsAskForTheNativePicker(): void
    {
        $s = self::read('template/search_window_panel_date.html');

        $this->assertSame(2, preg_match_all('/<input type="date" data-native-picker="1" class="bx-search-window-date-(from|to) /', $s));
        $this->assertSame(2, substr_count($s, '<input '), 'Every input of the panel keeps the browser\'s picker.');
    }

    public function testTheFormScriptsSkipANativePickerAndAMissingFlatpickr(): void
    {
        $s = self::read('inc/js/jquery.webForms.js');

        $iSkip = strpos($s, "if (this.hasAttribute('data-native-picker') || (this.getAttribute(\"type\") != \"dateselect\" && 'undefined' === typeof(flatpickr)))\n                    return;");
        $this->assertNotFalse($iSkip, 'A date field with data-native-picker, or any picker field on a page without flatpickr, is left as it is.');

        $iFirstCall = strpos($s, 'flatpickr(this');
        $this->assertNotFalse($iFirstCall);
        $this->assertLessThan($iFirstCall, $iSkip, 'The check comes before flatpickr is called.');
    }
}
