<?php

/**
 * Guards the Unified Box layout for the Timeline Update post composer, the empty-toolbar
 * Editor.js block chrome suppression, and the Show location geolocation toggle fixes.
 */
class TimelinePostComposerTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testTimelineComposerUsesUnifiedBoxGridWithStudioCompatibility(): void
    {
        $sCss = self::read('modules/boonex/timeline/template/css/post.css');

        $this->assertStringContainsString('container-name: bx-post-composer;', $sCss, 'Composer establishes a container query context.');
        $this->assertMatchesRegularExpression('/#bx_timeline_post \.bx-form-section-content \{[^}]*display: grid;[^}]*grid-template-columns: auto minmax\(0, 1fr\) auto;/', $sCss, 'Composer uses a 3-column CSS Grid so wide widths never collapse meta and dock rows.');
        $this->assertStringContainsString('@container bx-post-composer (max-width: 400px)', $sCss, 'Narrow containers stack meta and dock rows cleanly.');
        $this->assertStringContainsString(':not(:has(#bx-form-element-location)) > #bx-form-element-object_privacy_view', $sCss, 'Hiding Location in Studio keeps Visibility on its own row.');
        $this->assertStringContainsString(':not(:has(#bx-form-element-object_privacy_view)) > #bx-form-element-location', $sCss, 'Hiding Visibility in Studio keeps Location aligned.');
        $this->assertStringContainsString(':not(:has(#bx-form-element-attachments)) > #bx-form-element-tlb_do_submit', $sCss, 'Hiding Attachments in Studio keeps the submit dock hairline edge-to-edge.');
        $this->assertStringContainsString('[dir="rtl"] #bx_timeline_post #bx-form-element-object_privacy_view select.bx-form-input-select', $sCss, 'RTL flips the Visibility select chevron to the left.');
        $this->assertStringContainsString('.sys-cpf-form.sys-cpf-bx_timeline:not([style*="display: none"]) ~ .sys-cpf-close', $sCss, 'Close button docking applies only while the Timeline Update tab is active.');
        $this->assertStringNotContainsString('Share an update...', $sCss, 'No hardcoded user-facing English strings in production CSS.');
    }

    public function testEmptyToolbarEditorJsHidesBlockToolbar(): void
    {
        $sEditorCss = self::read('modules/boonex/editor/template/css/main.css');

        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.ce-toolbar \{\s*display: none !important;\s*\}/', $sEditorCss, 'Blockless Editor.js instances hide the floating + and drag-handle toolbar.');
        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.codex-editor__redactor \{\s*margin-right: 0 !important;\s*\}/', $sEditorCss, 'Blockless Editor.js removes the reserved right gutter.');
        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.ce-block__content \{[^}]*max-width: none !important;[^}]*margin-inline: 0 !important;/', $sEditorCss, 'Blockless Editor.js aligns paragraphs flush with the container.');
    }

    public function testShowLocationToggleReportsErrorsAndResetsAriaState(): void
    {
        $sPlain = self::read('template/location_field_plain_auto.html');
        $this->assertStringContainsString("eSwitcher.find('[role=\"switch\"]').attr('aria-checked', 'false');", $sPlain, 'Plain auto location syncs aria-checked to false on reset/error.');
        $this->assertStringContainsString("eForm.find('#__id_status__copyright').text(error.message", $sPlain, 'Geolocation errors are rendered safely via .text() instead of failing silently.');
        $this->assertStringContainsString("eStatus.css('cursor', 'pointer').on('click'", $sPlain, 'Clicking the Show location label toggles the switch.');
        $this->assertStringContainsString('.fail(function ()', $sPlain, 'Nominatim reverse-geocoding failure falls back to coordinates.');
        $this->assertStringContainsString("['lat', 'lng', 'country', 'state', 'city', 'zip', 'street', 'street_number']", $sPlain, 'Resetting clears every hidden location field.');

        $sGoogle = self::read('template/location_field_google.html');
        $this->assertStringContainsString("eSwitcher.find('[role=\"switch\"]').attr('aria-checked', 'false');", $sGoogle, 'Google location field syncs aria-checked to false on reset/error.');
        $this->assertStringContainsString("$('#__id_status__').text(error.message", $sGoogle, 'Google location field reports geolocation errors safely via .text().');
    }
}
