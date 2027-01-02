<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileCardOptionsTest extends BxDolIntegrationTestCase
{
    private array $getBackup;
    private int $viewer;
    private int $person;
    private int $content;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getBackup = $_GET;
        unset($_GET['api']);
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons')) {
            $this->markTestSkipped('People is not installed.');
        }
        $this->viewer = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
        $other = BxDolDb::getInstance()->getRow("SELECT id, content_id FROM sys_profiles WHERE type='bx_persons' AND status='active' AND id <> :id ORDER BY id DESC LIMIT 1", ['id' => $this->viewer]);
        if (!$other) {
            $this->markTestSkipped('Another person is required.');
        }
        $this->person = (int)$other['id'];
        $this->content = (int)$other['content_id'];
    }

    protected function tearDown(): void
    {
        $_GET = $this->getBackup ?? $_GET;
        parent::tearDown();
    }

    /** Make a request-local copy so toggling an option cannot change the installed menu. */
    private function menu(string $name, array $enabled): BxDolMenu
    {
        $key = 'BxDolMenu!' . $name;
        $original = $GLOBALS['bxDolClasses'][$key] ?? null;
        unset($GLOBALS['bxDolClasses'][$key]);
        try {
            $menu = BxDolMenu::getObjectInstance($name);
            $this->assertInstanceOf(BxDolMenu::class, $menu);
            $property = new ReflectionProperty($menu, '_aObject');
            $config = $property->getValue($menu);
            $config['menu_items'] = $menu->getQueryObject()->getMenuItems();
            foreach ($enabled as $item) {
                $this->assertArrayHasKey($item, $config['menu_items']);
                $config['menu_items'][$item][bx_is_api() ? 'active_api' : 'active'] = 1;
            }
            $property->setValue($menu, $config);
            return $menu;
        } finally {
            unset($GLOBALS['bxDolClasses'][$key]);
            if ($original) {
                $GLOBALS['bxDolClasses'][$key] = $original;
            }
        }
    }

    private function card(): BxDolMenu
    {
        $menu = $this->menu('bx_persons_snippet_meta', ['country', 'country-city', 'message']);
        $menu->setContentId($this->content);
        $menu->setContentPublic(true);
        $menu->setCard(true);
        return $menu;
    }

    public function testLocationOptionsExposeOnlyTheRequestedParts(): void
    {
        $menu = $this->card();
        $rows = new ReflectionProperty(BxBaseModProfileMenuSnippetMeta::class, 'cardLocations');
        $location = ['country' => 'AU', 'city' => 'A & <B>', 'street' => 'Private road', 'state' => 'Private state', 'lat' => '12.345', 'lng' => '67.890'];
        $rows->setValue($menu, [$this->content => $location]);
        $country = BxDolFormQuery::getDataItems('Country')['AU'];
        $countryOnly = $menu->getMenuItem('country')['item'];
        $this->assertStringContainsString($country, $countryOnly);
        $this->assertStringNotContainsString('A &amp;', $countryOnly);
        $this->assertStringNotContainsString('Private', $countryOnly);
        $city = $menu->getMenuItem('country-city')['item'];
        $this->assertStringContainsString('A &amp; &lt;B&gt;', $city);
        $this->assertStringContainsString($country, $city);
        $this->assertStringNotContainsString('Private', $city);
        $this->assertStringNotContainsString('12.345', $city);

        $menu->setContentPublic(false);
        $this->assertFalse($menu->getMenuItem('country-city'));
        $menu->setContentPublic(true);
        foreach (['', '??'] as $code) {
            $rows->setValue($menu, [$this->content => ['country' => $code] + $location]);
            $this->assertFalse($menu->getMenuItem('country'));
            $this->assertFalse($menu->getMenuItem('country-city'));
        }
    }

    public function testScopedLocationLookupRestoresThePreviousList(): void
    {
        $menu = $this->card();
        $rows = new ReflectionProperty(BxBaseModProfileMenuSnippetMeta::class, 'cardLocations');
        $before = [$this->content => ['country' => 'AU']];
        $rows->setValue($menu, $before);
        try {
            $menu->withCardLocations([['id' => $this->content], ['id' => 0]], function () use ($rows, $menu) {
                $this->assertArrayHasKey(0, $rows->getValue($menu));
                throw new RuntimeException('End of list');
            });
            $this->fail('Rendering was skipped');
        } catch (RuntimeException $e) {
            $this->assertSame('End of list', $e->getMessage());
        }
        $this->assertSame($before, $rows->getValue($menu));
    }

    public function testAppItemsReturnOnlyTheRequestedText(): void
    {
        $_GET['api'] = 1;
        $menu = $this->card();
        $location = ['country' => 'AU', 'city' => 'Sydney', 'street' => 'Private road'];
        (new ReflectionProperty(BxBaseModProfileMenuSnippetMeta::class, 'cardLocations'))->setValue($menu, [$this->content => $location]);
        $country = BxDolFormQuery::getDataItems('Country')['AU'];
        $this->assertSame($country, $menu->getMenuItem('country')['title']);
        $item = $menu->getMenuItem('country-city');
        $this->assertSame(_t('_sys_profile_card_city_country', 'Sydney', $country), $item['title']);
        $this->assertStringNotContainsString('Private road', json_encode($item));
    }

    public function testGroupCardUsesTheSameLocationFields(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            $this->markTestSkipped('Groups is not installed.');
        }
        $menu = $this->menu('bx_groups_snippet_meta', ['country', 'country-city', 'message']);
        $this->assertInstanceOf(BxBaseModProfileMenuSnippetMeta::class, $menu);
        foreach (['country', 'country-city', 'message'] as $name) {
            $this->assertFalse($menu->getMenuItem($name), 'No content must expose no metadata.');
        }
    }

    public function testMessageRespectsTheSourceActionAndTheButtonLimit(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger')) {
            $this->markTestSkipped('Messenger is not installed.');
        }
        $this->bxLoginAsAdmin();
        $menu = $this->card();
        $actions = $this->menu('bx_persons_view_actions', ['messenger']);
        $key = 'BxDolMenu!bx_persons_view_actions';
        $previous = $GLOBALS['bxDolClasses'][$key] ?? null;
        $GLOBALS['bxDolClasses'][$key] = $actions;
        try {
            $config = new ReflectionProperty($actions, '_aObject');
            $data = $config->getValue($actions);
            $action = $data['menu_items']['messenger'];
            $data['menu_items'] = ['messenger' => $action];
            $config->setValue($actions, $data);
            $before = $actions->getMarkers();
            $button = $menu->getMenuItem('message');
            $this->assertIsArray($button);
            $url = BxDolPermalinks::getInstance()->permalink('page.php?i=messenger&profile_id=' . $this->person);
            $this->assertStringContainsString('href="' . $url . '"', $button['item']);
            $this->assertStringContainsString('aria-label=', $button['item']);
            $this->assertSame(1, $menu->getButtonsCount());
            $this->assertSame($before, $actions->getMarkers());
            $menu->getMenuItem('message');
            $this->assertFalse($menu->getMenuItem('message'));

            foreach ([
                ['active' => 0],
                ['module' => 'missing_contact_module'],
                ['link' => 'page.php?i=start-convo&profiles={recipients}'],
            ] as $override) {
                $data['menu_items']['messenger'] = $override + $action;
                $config->setValue($actions, $data);
                $this->assertFalse($this->card()->getMenuItem('message'));
            }
            $data['menu_items']['messenger'] = $action;
            $config->setValue($actions, $data);
            $menu->setContentId(BxDolProfile::getInstance($this->viewer)->getContentId());
            $this->assertFalse($menu->getMenuItem('message'));
        } finally {
            unset($GLOBALS['bxDolClasses'][$key]);
            if ($previous) {
                $GLOBALS['bxDolClasses'][$key] = $previous;
            }
        }
    }
}
