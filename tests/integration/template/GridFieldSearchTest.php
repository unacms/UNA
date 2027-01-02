<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GridFieldSearchTest extends BxDolIntegrationTestCase
{
    private function search($oGrid, string $sFilter, int $iLimit = 50): array
    {
        $aRows = (new ReflectionMethod($oGrid, '_getData'))->invoke($oGrid, $sFilter, '', 'ASC', 0, $iLimit);
        $this->assertIsArray($aRows);
        return $aRows;
    }

    private function arrayGrid()
    {
        $aOptions = BxDolGridQuery::getGridObject('sys_studio_forms_displays');
        $aOptions['source_type'] = 'Array';
        $aOptions['source'] = [
            ['id' => 1, 'name' => 'KG Foods', 'country' => 'CA', 'note' => 'kg', 'title' => '_sys_form_display_account_create'],
            ['id' => 2, 'name' => 'South: Market', 'country' => 'KG', 'note' => 'ca', 'title' => '_sys_form_display_login'],
            ['id' => 3, 'name' => 'Note: kg', 'country' => 'NZ', 'note' => 'nz', 'title' => '_sys_form_display_account_create'],
        ];
        $aOptions['filter_fields'] = ['name', 'country'];
        $aOptions['filter_fields_translatable'] = ['title'];
        $aOptions['show_total_count'] = 1;
        $aOptions['field_order'] = '';
        return new BxTemplGrid($aOptions, false);
    }

    public function testArrayFieldOnlyNarrowsThisSearch(): void
    {
        $oGrid = $this->arrayGrid();
        $this->assertSame([2], array_column($this->search($oGrid, 'country: kg'), 'id'));
        $this->assertSame([1], array_column($this->search($oGrid, 'NAME:kg', 1), 'id'));
        $this->assertSame(2, $this->bxGetProtected($oGrid, '_iTotalCount', BxDolGrid::class));
        $this->assertSame([2], array_column($this->search($oGrid, 'name: South: Market'), 'id'));
        $this->assertSame([1, 2, 3], array_column($this->search($oGrid, 'kg'), 'id'));
    }

    public function testUnknownPrefixesRemainLiteralAndCannotSelectOtherColumns(): void
    {
        $oGrid = $this->arrayGrid();
        $this->assertSame([3], array_column($this->search($oGrid, 'note: kg'), 'id'));
        $this->assertSame([3], array_column($this->search($oGrid, 'Note:'), 'id'));
        $this->assertSame([], $this->search($oGrid, 'id: 1'));
    }

    public function testQualifiedFieldsAndTranslatedText(): void
    {
        $this->bxLoginAsAdmin();
        $aOptions = BxDolGridQuery::getGridObject('sys_studio_forms_displays');
        $aOptions['filter_mode'] = 'fulltext';
        $aOptions['show_total_count'] = 1;
        $oGrid = new BxTemplGrid($aOptions, false);
        $aRows = $this->search($oGrid, 'module: system', 2);
        $this->assertSame(['system', 'system'], array_column($aRows, 'module'));
        $this->assertGreaterThan(2, (int)$this->bxGetProtected($oGrid, '_iTotalCount', BxDolGrid::class));
        $this->assertNotEmpty($this->search($oGrid, 'td.module:system'));
        $sLogin = _t('_sys_form_display_login');
        $this->assertContains('_sys_form_display_login', array_column($this->search($oGrid, 'title: ' . $sLogin), 'display_title'));
        $this->assertSame([2], array_column($this->search($this->arrayGrid(), 'title: ' . $sLogin), 'id'));
        $this->assertSame([], $this->search($oGrid, "module: system's"));
    }
}
