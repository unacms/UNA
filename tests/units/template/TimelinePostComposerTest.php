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
        $this->assertStringNotContainsString('select.bx-form-input-select {', $sCss, 'Audience uses shared select styling.');
        $this->assertStringContainsString('.sys-cpf-form.sys-cpf-bx_timeline:not([style*="display: none"]) ~ .sys-cpf-close', $sCss, 'Close button docking applies only while the Timeline Update tab is active.');
        $this->assertStringNotContainsString('Share an update...', $sCss, 'No hardcoded user-facing English strings in production CSS.');
    }

    /** The frame draws the focus; the text box inside it has no ring and no focus halo (an outline since the inputs' halo is one). */
    public function testTheTextBoxDrawsNoSecondFocusRing(): void
    {
        $sCss = str_replace("\r", '', file_get_contents(__DIR__ . '/../../../modules/boonex/timeline/template/css/post.css'));
        $this->assertMatchesRegularExpression('/#bx_timeline_post #bx-form-element-text \.bx-form-input-html-editor \{[^}]*box-shadow: none !important;[^}]*outline: none !important;/', $sCss);
        // Quill rings its wrapper (template/css/tailwind.css), which sat as a second ring inside the text box's.
        $this->assertMatchesRegularExpression('/#bx_timeline_post #bx-form-element-text \.bx-form-input-wrapper \{[^}]*box-shadow: none !important;[^}]*outline: none !important;/', $sCss);
    }

    /** The upload bar does not move the tools, and the files keep a distance from the text box only when there are some. */
    public function testUploadingKeepsTheToolsInPlaceAndTheFilesApart(): void
    {
        $sCss = self::read('modules/boonex/timeline/template/css/post.css');
        $this->assertStringContainsString('.bx-tl-composer-tools { position: relative; }', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-tl-composer-tools \.uploader_progress \{[^}]*position: absolute;[^}]*top: 100%;/', $sCss);
        $this->assertMatchesRegularExpression('/#bx_timeline_post \.bx-tl-composer-body > \.bx-form-element-wrapper:has\(\.bx-form-input-files-result > \*\) \{\s*padding-block-start: \.5rem;/', $sCss);
    }

    public function testComposerRendersItsCloseButtonOnEveryFormRender(): void
    {
        $sTemplate = self::read('modules/boonex/timeline/template/post_composer.html');
        $this->assertMatchesRegularExpression(
            '/class="bx-tl-composer-actions">\s*__actions__\s*<div class="sys-cpf-close">\s*<button type="button"/',
            $sTemplate
        );
        $this->assertStringContainsString('onclick="oBxDolCreatePost.hideForm(this)"', $sTemplate);
        $this->assertStringContainsString(
            '#sys-cpf-form .bx-tl-composer-actions .sys-cpf-close',
            self::read('modules/boonex/timeline/template/css/post.css')
        );
    }

    public function testQuillLoadsTheTooltipsUsedByItsToolbar(): void
    {
        $sEditor = self::read('template/scripts/BxBaseEditorQuill.php');
        preg_match_all("/_t\('(_sys_txt_quill_tooltip_[a-z0-9_]+)'\)/", self::read('inc/js/editor.quill.js'), $aKeys);
        $this->assertContains('_sys_txt_quill_tooltip_align_left', $aKeys[1]);
        foreach (array_unique($aKeys[1]) as $sKey)
            $this->assertStringContainsString("'$sKey'", $sEditor);
    }

    public function testQuillKeepsStudioControlsAndKeyboardAccessInNarrowEditors(): void
    {
        $sJs = self::read('inc/js/editor.quill.js');
        $sEditor = self::read('template/scripts/BxBaseEditorQuill.php');
        $sCss = self::read('template/css/editor.quill.css');

        $this->assertStringContainsString("header.replaceChildren(icon('type'), icon('chevron-down'))", $sJs);
        $this->assertStringContainsString('align.options.append(direction)', $sJs);
        $this->assertStringContainsString("more.type = 'button'", $sJs);
        $this->assertStringContainsString("more.setAttribute('aria-expanded', String(open))", $sJs);
        foreach (['_sys_show_more', '_sys_show_less'] as $sKey)
            $this->assertStringContainsString("'$sKey'", $sEditor);
        $this->assertStringContainsString('bxToolbarObserver.observe(toolbar)', $sJs);
        $this->assertStringContainsString('bxToolbarObserver.disconnect()', $sEditor);
        $this->assertStringContainsString(':not(.bx-ql-open) .bx-ql-extra', $sCss);
        $this->assertStringNotContainsString('.ql-picker-item::before', $sCss, 'The text style choices keep their labels.');
    }

    public function testEmptyToolbarEditorJsHidesBlockToolbar(): void
    {
        $sEditorCss = self::read('modules/boonex/editor/template/css/main.css');

        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor \.codex-editor__loader \{\s*display: none;\s*\}/', $sEditorCss, 'Editor.js 30vh loader is hidden so initializing does not cause a layout shift.');
        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.ce-toolbar \{\s*display: none !important;\s*\}/', $sEditorCss, 'Blockless Editor.js instances hide the floating + and drag-handle toolbar.');
        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.codex-editor__redactor \{\s*margin-right: 0 !important;\s*\}/', $sEditorCss, 'Blockless Editor.js removes the reserved right gutter.');
        $this->assertMatchesRegularExpression('/\.bx-form-input-html-editor-empty \.ce-block__content \{[^}]*max-width: none !important;[^}]*margin-inline: 0 !important;/', $sEditorCss, 'Blockless Editor.js aligns paragraphs flush with the container.');

        $sEditorJs = self::read('modules/boonex/editor/js/editor.js');
        $this->assertStringContainsString("attr('data-bx-editor-ready', '1').trigger('bx_editor_ready')", $sEditorJs, 'Editor.js signals when initialization completes.');

        $sCpfJs = self::read('inc/js/classes/BxDolCreatePost.js');
        $this->assertStringContainsString("oForm.on('bx_editor_ready.sysCpf'", $sCpfJs, 'Composer waits for async rich-text editors before showing the form.');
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

    public function testCreatePostTriggerFollowsBetterInterfaceRules(): void
    {
        $sTpl = self::read('template/create_post_form.html');
        $this->assertStringContainsString('<button type="button" class="sys-cpf-trigger', $sTpl, 'Trigger uses a native button element.');
        $this->assertStringContainsString('min-h-11', $sTpl, 'Trigger matches the 44px regular control scale.');
        $this->assertStringContainsString('rounded-full', $sTpl, 'Trigger pill matches the 44px avatar and 20px card corners.');
        $this->assertStringNotContainsString('rounded-md', $sTpl, 'Legacy 6px sharp corners are removed from trigger and skeleton.');
        $this->assertStringNotContainsString('shadow hover:shadow-md', $sTpl, 'Trigger has no outward drop shadow inside the card.');
        $this->assertStringContainsString('role="status" aria-busy="true"', $sTpl, 'Loading skeleton announces status.');

        $sAsync = self::read('template/block_async_create_post.html');
        $this->assertStringContainsString('h-11 w-11 rounded-full', $sAsync, 'Async placeholder matches the 44px avatar.');
        $this->assertStringContainsString('flex-1 min-w-0 h-11 rounded-full', $sAsync, 'Async placeholder matches the 44px pill trigger with zero layout shift.');

        foreach (['template/css/general.css', 'modules/boonex/artificer/data/template/system/css/general.css'] as $sPath) {
            $sCss = self::read($sPath);
            $this->assertStringContainsString('.sys-cpf-form:not(.sys-cpf-loading):not(.sys-cpf-default)', $sCss, $sPath . ' skips entrance animation on initial trigger render.');
            $this->assertStringContainsString('transform: scale(0.985);', $sCss, $sPath . ' uses a subtle panel entrance scale instead of 0.9.');
            $this->assertStringContainsString('@media (hover: hover)', $sCss, $sPath . ' gates trigger hover styles to hover-capable pointers.');
            $this->assertStringContainsString('.sys-cpf-trigger:focus-visible', $sCss, $sPath . ' provides a visible keyboard focus ring.');
            $this->assertStringContainsString('border: 1px solid transparent;', $sCss, $sPath . ' preserves control edges in forced-colors mode.');
        }

        $sJs = self::read('inc/js/classes/BxDolCreatePost.js');
        $this->assertStringContainsString("oDefault.find('.sys-cpf-trigger').first().trigger('focus');", $sJs, 'Closing the composer restores focus to the trigger button.');
    }
}
