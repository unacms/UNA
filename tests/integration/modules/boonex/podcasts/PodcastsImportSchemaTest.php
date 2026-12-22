<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PodcastsImportSchemaTest extends BxDolIntegrationTestCase
{
    public function testImportStorageFormsAndSchedule(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_podcasts'))
            $this->markTestSkipped('Podcasts is not enabled.');

        $oDb = BxDolDb::getInstance();
        $aPodcast = $oDb->getAllWithKey('SHOW COLUMNS FROM `bx_podcasts_podcasts`', 'Field');
        $this->assertSame('manual', $aPodcast['source']['Default']);
        $this->assertSame('', $aPodcast['external_url']['Default']);
        $aMedia = $oDb->getAllWithKey('SHOW COLUMNS FROM `bx_podcasts_files2podcasts`', 'Field');
        $this->assertSame('YES', $aMedia['external_id']['Null']);
        $this->assertSame('text', $aMedia['text']['Type']);

        $aIndex = $oDb->getAll("SHOW INDEX FROM `bx_podcasts_files2podcasts` WHERE Key_name = 'content_external'");
        $this->assertSame(['content_id', 'external_id'], array_column($aIndex, 'Column_name'));
        $this->assertSame(0, (int)$aIndex[0]['Non_unique']);
        $this->assertSame(191, (int)$aIndex[1]['Sub_part']);

        foreach (['bx_podcasts_entry_add', 'bx_podcasts_entry_edit', 'bx_podcasts_media_edit'] as $sDisplay) {
            $aInputs = $oDb->getAllWithKey("SELECT d.input_name, i.type FROM sys_form_display_inputs d
                JOIN sys_form_displays f ON f.display_name = d.display_name
                JOIN sys_form_inputs i ON i.object = f.object AND i.name = d.input_name
                WHERE d.display_name = :display", 'input_name', ['display' => $sDisplay]);
            if ($sDisplay === 'bx_podcasts_media_edit')
                $this->assertSame('textarea', $aInputs['text']['type']);
            else {
                $this->assertSame('select', $aInputs['source']['type']);
                $this->assertSame('text', $aInputs['external_url']['type']);
            }
        }
        $this->assertSame(1, (int)$oDb->getOne("SELECT COUNT(*) FROM sys_cron_jobs WHERE name = 'bx_podcasts_import'"));
    }
}
