<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SearchExtendedMemoryTest extends BxDolIntegrationTestCase
{
    private array $aQuery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aQuery = $_GET;
        $_GET = $_POST = [];
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('People is not installed.');
    }

    protected function tearDown(): void
    {
        $_GET = $this->aQuery;
        parent::tearDown();
    }

    private function form(bool $bRemember = true, array $aParams = []): BxDolForm
    {
        $aObject = BxDolSearchExtendedQuery::getSearchObject('bx_persons');
        $aObject['remember_filters'] = $bRemember;
        $oSearch = new BxTemplSearchExtended($aObject);
        return (new ReflectionMethod($oSearch, 'prepareForm'))->invoke($oSearch, $aParams);
    }

    private function submit(array $aFields, bool $bRemember = true): void
    {
        $_POST = ['searchbx_persons' => '1', 'csrf_token' => BxDolForm::getCsrfToken()] + $aFields;
        $this->assertTrue($this->form($bRemember)->isSubmittedAndValid());
        $_POST = [];
    }

    public function testOptInAndClearing(): void
    {
        $this->bxLoginAsUser();
        $this->submit(['fullname' => 'Ignored'], false);
        $this->assertEmpty($this->form()->aInputs['fullname']['value']);

        $this->submit(['fullname' => 'André', 'online' => '1', 'gender' => ['1', '2'], 'allow_view_to' => '3', 'location' => 'City']);
        $oForm = $this->form();
        $this->assertFalse($oForm->isSubmitted());
        $this->assertSame('André', $oForm->aInputs['fullname']['value']);
        $this->assertTrue($oForm->aInputs['online']['checked']);
        $this->assertEquals(['1', '2'], $oForm->aInputs['gender']['value']);
        $aSaved = BxDolSession::getInstance()->getValue('sys_search_filters');
        $this->assertSame(['fullname', 'gender', 'online'], array_keys(reset($aSaved)));

        $this->submit(['fullname' => '']);
        $this->assertEmpty($this->form()->aInputs['fullname']['value']);
        $this->assertFalse($this->form()->aInputs['online']['checked'] ?? false);
    }

    public function testExplicitSearchAndOtherContextsTakePrecedence(): void
    {
        $this->bxLoginAsUser();
        $this->submit(['fullname' => 'Remembered']);
        $this->assertEmpty($this->form(false)->aInputs['fullname']['value']);
        $this->assertEmpty($this->form(true, ['context_id' => 42])->aInputs['fullname']['value']);
        $this->assertSame('Preset', $this->form(true, ['cond' => ['fullname' => 'Preset']])->aInputs['fullname']['value']);
        $_GET['filters'] = json_encode(['fullname' => 'Link']);
        $this->assertSame('Link', $this->form()->aInputs['fullname']['value']);
        unset($_GET['filters']);
        $this->assertSame('Remembered', $this->form()->aInputs['fullname']['value']);
        $this->bxBecomeGuest();
        $this->assertEmpty($this->form()->aInputs['fullname']['value']);
    }

    public function testSharedCacheDoesNotContainPersonalFilters(): void
    {
        $this->bxLoginAsUser();
        $this->submit(['fullname' => 'Private query']);
        $oRender = new ReflectionMethod(BxBasePage::class, 'renderForSharedCache');
        $oRender->invoke(null, function () use ($oRender) {
            $oRender->invoke(null, function () {
                $this->assertEmpty($this->form()->aInputs['fullname']['value']);
            });
            $this->assertEmpty($this->form()->aInputs['fullname']['value']);
        });
        $this->assertSame('Private query', $this->form()->aInputs['fullname']['value']);
    }

    public function testOversizedSearchIsNotRetained(): void
    {
        $this->bxLoginAsUser();
        $this->submit(['description' => str_repeat('a', 3000)]);
        $this->assertEmpty($this->form()->aInputs['description']['value']);
    }
}
