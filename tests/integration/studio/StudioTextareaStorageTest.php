<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioTextareaStorageTest extends BxDolIntegrationTestCase
{
    public function testNewTextareaRoundTripsMultibyteTextBeyondTextLimit(): void
    {
        $db = BxDolDb::getInstance();
        $table = 'test_textarea_' . bin2hex(random_bytes(6));
        $db->query("CREATE TEMPORARY TABLE `$table` (id INT PRIMARY KEY) DEFAULT CHARSET=utf8mb4");
        try {
            $params = ['object' => 'sys_account', 'table' => $table];
            BxDolGrid::getObjectInstance('sys_studio_forms_fields');
            $area = new BxTemplStudioFormsFieldTextarea($params);
            $area->init();
            $area->alterAdd('body');
            $text = new BxTemplStudioFormsFieldText($params);
            $text->init();
            $text->alterAdd('title');

            $columns = $db->getPairs("SHOW COLUMNS FROM `$table`", 'Field', 'Type');
            $this->assertSame('mediumtext', $columns['body']);
            $this->assertSame('varchar(255)', $columns['title']);
            $body = str_repeat("\u{1F4DA}", 17000);
            $db->query("INSERT INTO `$table` (id, body) VALUES (1, :body)", ['body' => $body]);
            $this->assertSame($body, $db->getOne("SELECT body FROM `$table` WHERE id = 1"));
        } finally {
            $db->query("DROP TEMPORARY TABLE `$table`");
        }
    }
}
