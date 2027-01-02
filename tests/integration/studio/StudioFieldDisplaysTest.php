<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioFieldDisplaysTest extends BxDolIntegrationTestCase
{
    private BxDolStudioFormsQuery $db;
    private string $object;
    private array $displays = [];
    private int $field;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = new BxDolStudioFormsQuery();
        $this->object = 'test_form_' . bin2hex(random_bytes(6));
        foreach (['create', 'edit', 'view', 'foreign'] as $name) {
            $this->db->query("INSERT INTO sys_form_displays (object, display_name, module, title)
                VALUES (:object, :display, 'system', :title)", [
                'object' => $name == 'foreign' ? $this->object . '_other' : $this->object,
                'display' => $this->object . '_' . $name, 'title' => $name,
            ]);
            $this->displays[$name] = (int)$this->db->lastId();
        }
        foreach (['title' => 'text', 'actions' => 'input_set', 'save' => 'submit', 'extra' => 'text'] as $name => $type) {
            $this->db->addInput(['object' => $this->object, 'module' => 'system', 'name' => $name, 'type' => $type]);
        }
        $this->field = (int)$this->db->lastId();
        foreach ([4 => 'title', 5 => 'actions', 6 => 'save'] as $order => $name) {
            $this->db->addDisplayInput(['display_name' => $this->object . '_create', 'input_name' => $name,
                'active' => 1, 'order' => $order, 'visible_for_levels' => 7]);
        }
    }

    protected function tearDown(): void
    {
        try {
            foreach (array_keys($this->displays) as $name) {
                $this->db->query("DELETE FROM sys_form_display_inputs WHERE display_name = :display", [
                    'display' => $this->object . '_' . $name,
                ]);
            }
            $this->db->query("DELETE FROM sys_form_displays WHERE object IN (:object, :other)", [
                'object' => $this->object, 'other' => $this->object . '_other',
            ]);
            $this->db->query("DELETE FROM sys_form_inputs WHERE object = :object", ['object' => $this->object]);
        } finally {
            parent::tearDown();
        }
    }

    private function rows(string $display): array
    {
        return $this->db->getColumn("SELECT CONCAT(input_name, ':', active, ':', `order`)
            FROM sys_form_display_inputs WHERE display_name = :display ORDER BY `order`",
            ['display' => $this->object . '_' . $display]);
    }

    public function testPlacementIsOptionalAndLimitedToSelectedDisplaysOfThisForm(): void
    {
        $this->assertTrue($this->db->placeNewField($this->object, $this->field, []));
        $this->assertSame(['title:1:4', 'actions:1:5', 'save:1:6'], $this->rows('create'));
        $this->assertFalse($this->db->placeNewField($this->object . '_other', $this->field, [$this->displays['foreign']]));
        $this->assertTrue($this->db->placeNewField($this->object, $this->field, [
            $this->displays['create'], $this->displays['edit'], $this->displays['edit'], $this->displays['foreign'],
        ]));
        $this->assertSame(['title:1:4', 'extra:1:5', 'actions:1:6', 'save:1:7'], $this->rows('create'));
        $this->assertSame(['extra:1:1'], $this->rows('edit'));
        $this->assertSame([], $this->rows('view'));
        $this->assertSame([], $this->rows('foreign'));
    }

    public function testExistingDisabledPlacementKeepsItsPermissionsAndOrder(): void
    {
        $this->db->addDisplayInput(['display_name' => $this->object . '_view', 'input_name' => 'extra',
            'active' => 0, 'order' => 9, 'visible_for_levels' => 3]);
        $this->assertTrue($this->db->placeNewField($this->object, $this->field, [
            $this->displays['view'], $this->displays['create'],
        ]));
        $this->assertSame(['extra:0:9'], $this->rows('view'));
        $this->assertSame(3, (int)$this->db->getOne("SELECT visible_for_levels FROM sys_form_display_inputs
            WHERE display_name = :display AND input_name = 'extra'", ['display' => $this->object . '_view']));
        $before = $this->rows('create');
        $this->db->placeNewField($this->object, $this->field, [$this->displays['create']]);
        $this->assertSame($before, $this->rows('create'));
    }

    public function testInactiveFieldAfterSubmitDoesNotMoveNewInputBelowActions(): void
    {
        $this->db->addInput(['object' => $this->object, 'module' => 'system', 'name' => 'agreement', 'type' => 'custom']);
        $this->db->addDisplayInput(['display_name' => $this->object . '_create', 'input_name' => 'agreement',
            'active' => 0, 'order' => 7]);
        $this->assertTrue($this->db->placeNewField($this->object, $this->field, [$this->displays['create']]));
        $this->assertSame(['title:1:4', 'extra:1:5', 'actions:1:6', 'save:1:7', 'agreement:0:8'], $this->rows('create'));
    }

    public function testOnlyAFixedFormOffersItsOwnDisplays(): void
    {
        $field = new class($this->db, $this->object) extends BxBaseStudioFormsField {
            public function __construct($db, $object)
            {
                $this->oDb = $db;
                $this->aParams = ['object' => $object, 'display' => $object . '_create'];
            }

            public function inputs(string $objectType): array
            {
                $this->aForm = ['inputs' => ['object' => ['type' => $objectType], 'controls' => []]];
                return $this->getFormAdd('add', 'sys_studio_forms_fields')['inputs'];
            }
        };

        $fixed = $field->inputs('hidden')['field_displays'];
        $this->assertSame([], $fixed['value']);
        $this->assertEqualsCanonicalizing(
            [$this->displays['create'], $this->displays['edit'], $this->displays['view']],
            array_keys($fixed['values'])
        );
        $this->assertArrayNotHasKey('field_displays', $field->inputs('select'));
    }
}
