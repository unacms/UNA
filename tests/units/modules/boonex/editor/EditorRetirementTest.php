<?php

class EditorRetirementTest extends BxDolTestCase
{
    private const INSTALL = __DIR__ . '/../../../../../modules/boonex/editor/install/';

    public function testCoreReplacesPreviewWithoutRemovingTheExistingRegistration(): void
    {
        require self::INSTALL . 'config.php';

        $this->assertSame(['deprecated' => 1, 'replaced_by' => 'system'], BxDolModuleQuery::getConfigDeprecation($aConfig));
        $this->assertSame(['preview' => 0], BxDolModuleQuery::getConfigPreview($aConfig));
        $sEnable = file_get_contents(self::INSTALL . 'sql/enable.sql');
        $this->assertStringContainsString("('bx_editor', 'editor', '', 'BxEditorEditor'", $sEnable);
        $this->assertStringNotContainsString('sys_editor_default', $sEnable);
    }

    public function testDisablingOnlyReplacesTheEditorBeingRemoved(): void
    {
        $sDisable = file_get_contents(self::INSTALL . 'sql/disable.sql');
        $this->assertSame(1, preg_match_all('/UPDATE\s+`sys_options`[^;]*sys_editor_default[^;]*;/i', $sDisable, $aUpdates));
        $this->assertStringContainsString("SET `value` = 'sys_quill'", $aUpdates[0][0]);
        $this->assertStringContainsString("WHERE `name` = 'sys_editor_default' AND `value` = 'bx_editor'", $aUpdates[0][0]);
    }
}
