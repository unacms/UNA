<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GuidesTest extends BxDolIntegrationTestCase
{
    private $module;
    private int $guide = 0;
    private ?string $method = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->method = $_SERVER['REQUEST_METHOD'] ?? null;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_guides'))
            $this->markTestSkipped('Guides is not installed.');

        $this->module = BxDolModule::getInstance('bx_guides');
    }

    protected function tearDown(): void
    {
        try {
            if ($this->guide) {
                $this->module->_oDb->clearGuideProgress($this->guide);
                BxDolDb::getInstance()->query('DELETE FROM `bx_guides_guides` WHERE `id` = :id', ['id' => $this->guide]);
            }
            if ($this->method === null)
                unset($_SERVER['REQUEST_METHOD']);
            else
                $_SERVER['REQUEST_METHOD'] = $this->method;
        } finally {
            parent::tearDown();
        }
    }

    private function makeGuide(int $visibility = BX_DOL_PG_ALL): void
    {
        $this->bxLoginAsAdmin();
        $db = BxDolDb::getInstance();
        $this->assertSame(1, $db->query("INSERT INTO `bx_guides_guides`
            (`author`, `title`, `text`, `added`, `published`, `changed`, `allow_view_to`)
            VALUES (:author, 'Guide test', 'Test text', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 123, :visibility)",
            ['author' => bx_get_logged_profile_id(), 'visibility' => $visibility]));
        $this->guide = (int)$db->lastId();
    }

    private function progress(string $method, array $post = []): ?array
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $previous = $_POST;
        try {
            $_POST = $post;
            return (new ReflectionMethod($this->module, 'readerProgress'))->invoke($this->module, $this->guide);
        } finally {
            $_POST = $previous;
        }
    }

    public function testDefaultCreationPermissionAndPublicReading(): void
    {
        $this->makeGuide();
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->module->checkAllowedAdd());
        $this->bxLoginAsUser();
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->module->checkAllowedAdd());
        $this->assertSame(0, $this->progress('GET')['percent']);
        $this->bxBecomeGuest();
        $this->assertSame(['guest' => true], $this->progress('GET'));
        $this->assertNull($this->progress('POST', ['percent' => 50]));
    }

    public function testPrivateGuideDoesNotExposeProgress(): void
    {
        $this->makeGuide(BX_DOL_PG_MEONLY);
        $this->assertSame(0, $this->progress('GET')['percent']);
        $this->bxLoginAsUser();
        $this->assertNull($this->progress('GET'));
        $this->assertSame('', $this->module->serviceGetEmbed($this->guide));
        $this->assertNull($this->progress('POST', ['percent' => 90]));
        $this->bxBecomeGuest();
        $this->assertNull($this->progress('GET'));
        $this->assertSame('', $this->module->serviceGetEmbed($this->guide));
    }

    public function testProgressBelongsToTheReaderAndRevision(): void
    {
        $this->makeGuide();
        $state = $this->progress('GET');
        $this->assertSame(0, $state['percent']);
        $post = ['profile' => $state['profile'], 'revision' => $state['revision'],
            'csrf_token' => $state['token'] ?: '', 'percent' => 61];
        foreach (['profile' => 0, 'revision' => 99, 'percent' => 101, 'csrf_token' => []] as $key => $value)
            $this->assertNull($this->progress('POST', [$key => $value] + $post));
        if (getParam('sys_security_form_token_enable') == 'on')
            $this->assertNull($this->progress('POST', ['csrf_token' => 'wrong'] + $post));
        $this->assertSame(0, $this->progress('GET')['percent']);
        $this->assertSame(['saved' => true], $this->progress('POST', $post));
        $this->assertSame(['saved' => true], $this->progress('POST', ['percent' => 20] + $post));
        $this->assertSame(61, $this->progress('GET')['percent']);
        $this->bxLoginAsUser();
        $this->assertNull($this->progress('POST', $post));
        $this->assertSame(0, $this->progress('GET')['percent']);
        $db = $this->module->_oDb;
        $this->assertSame(0, $db->getProgress($this->guide, $state['profile'], 124));
        $db->saveProgress($this->guide, $state['profile'], 124, 15);
        $db->saveProgress($this->guide, $state['profile'], 123, 100);
        $this->assertSame(15, $db->getProgress($this->guide, $state['profile'], 124));
        $db->clearGuideProgress($this->guide);
        $this->assertSame(0, $db->getProgress($this->guide, $state['profile'], 124));
    }

    public function testSharedTextMenusUseTheRegisteredModule(): void
    {
        $this->makeGuide();
        foreach (['view', 'my', 'view_submenu', 'snippet_meta', 'menu_manage_tools'] as $name) {
            $menu = BxDolMenu::getObjectInstance('bx_guides_' . $name);
            $this->assertNotFalse($menu, $name);
            $this->assertSame($this->module, (new ReflectionProperty($menu, '_oModule'))->getValue($menu), $name);
        }
    }

    public function testGalleryAndEmbedAreRegistered(): void
    {
        $this->makeGuide();
        $blocks = BxDolDb::getInstance()->getColumn("SELECT `content` FROM `sys_pages_blocks`
            WHERE `module` = 'bx_guides' AND `type` = 'service'");
        $this->assertNotEmpty($blocks);
        $gallery = false;
        foreach ($blocks as $block) {
            $service = unserialize($block, ['allowed_classes' => false]);
            $this->assertIsArray($service);
            if ($service['method'] === 'browse_public' && in_array('gallery', $service['params'] ?? [], true))
                $gallery = true;
        }
        $this->assertTrue($gallery);
        $this->assertNotEmpty($this->module->serviceGetEmbed($this->guide));
    }
}
