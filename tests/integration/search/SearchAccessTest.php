<?php

require_once __DIR__ . '/../api/ApiV2TestCase.php';

class SearchAccessTest extends ApiV2TestCase
{
    private array $aLimits = [];
    private int $iViewer;
    private array $aGet;
    private $mixedForced;
    private $mixedLogged;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        $this->mixedForced = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $this->mixedLogged = $GLOBALS['logged'] ?? null;
        $this->requireModule('bx_persons');
        $this->iViewer = $this->seedPerson('search');
        $GLOBALS['glForceCurrentProfileId'] = $this->iViewer;
        $GLOBALS['logged'] = ['member' => true, 'admin' => false];
        $this->nextRequest();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->aLimits as $iAction => $aRow) {
            $oDb->query("DELETE FROM sys_acl_actions_track WHERE IDAction = ? AND IDMember = ?", [$iAction, $this->iViewer]);
            $oDb->query("UPDATE sys_acl_matrix SET AllowedCount = :cnt, AllowedPeriodLen = :period WHERE IDAction = :action AND IDLevel = :level",
                ['cnt' => $aRow['AllowedCount'], 'period' => $aRow['AllowedPeriodLen'], 'action' => $iAction, 'level' => $aRow['IDLevel']]);
        }
        $_GET = $this->aGet;
        $GLOBALS['glForceCurrentProfileId'] = $this->mixedForced;
        $GLOBALS['logged'] = $this->mixedLogged;
        $this->nextRequest();
        parent::tearDown();
    }

    private function nextRequest(): void
    {
        (new ReflectionProperty(BxDolSearchAccess::class, 'aDenials'))->setValue(null, []);
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolSearchUnified::getInstance()->setApiSections(false);
        unset($GLOBALS['bxDolClasses']['BxDolSearchExtended!bx_persons']);
    }

    private function limit(string $sModule): int
    {
        $oDb = BxDolDb::getInstance();
        $oAcl = BxDolAcl::getInstance();
        $iLevel = $oAcl->getMemberMembershipInfo($this->iViewer)['id'];
        $iAction = $oAcl->getMembershipActionId($sModule == 'system' ? 'keyword search' : 'custom search', $sModule);
        $this->assertGreaterThan(0, $iAction);
        $aRow = $oDb->getRow("SELECT * FROM sys_acl_matrix WHERE IDLevel = ? AND IDAction = ?", [$iLevel, $iAction]);
        $this->assertNotEmpty($aRow);
        $this->aLimits[$iAction] = $aRow;
        $oDb->query("UPDATE sys_acl_matrix SET AllowedCount = 1, AllowedPeriodLen = 1 WHERE IDAction = ? AND IDLevel = ?", [$iAction, $iLevel]);
        $this->nextRequest();
        return $iAction;
    }

    public function testSearchWindowTabAndCountsConsumeOneAttempt(): void
    {
        $iAction = $this->limit('system');
        $oDb = BxDolDb::getInstance();
        $oSearch = BxDolSearchUnified::getInstance();
        $oWindow = new BxTemplSearchWindow();
        $oWindow->getParts($oSearch->normalize([]));
        $this->assertEmpty($oDb->getOne("SELECT 1 FROM sys_acl_actions_track WHERE IDAction = ? AND IDMember = ?", [$iAction, $this->iViewer]));
        $aQuery = $oSearch->normalize(['keyword' => 'kiwi', 'tab' => 'bx_persons']);
        $this->assertSame('bx_persons', $aQuery['tab']);
        $aFirst = $oWindow->getParts($aQuery);
        $this->assertSame('', BxDolSearchAccess::keyword('kiwi'));
        $this->assertSame('0', (string)$oDb->getOne("SELECT ActionsLeft FROM sys_acl_actions_track WHERE IDAction = ? AND IDMember = ?", [$iAction, $this->iViewer]));
        $this->nextRequest();
        $aDenied = $oWindow->getParts($aQuery);
        $this->assertNotSame($aFirst['results'], $aDenied['results']);
        $this->assertNotEmpty($aDenied['count']);
        $this->assertSame(strip_tags(BxDolSearchAccess::keyword('kiwi')), $aDenied['count']);
        $oDb->query("UPDATE sys_acl_actions_track SET ValidSince = DATE_SUB(NOW(), INTERVAL 61 MINUTE) WHERE IDAction = ? AND IDMember = ?", [$iAction, $this->iViewer]);
        $this->nextRequest();
        $this->assertSame('', BxDolSearchAccess::keyword('kiwi'));
    }

    public function testApiSearchAndCustomFormHaveIndependentLimits(): void
    {
        $this->limit('system');
        $this->limit('bx_persons');
        $_GET['api'] = 1;
        $aParams = ['params' => ['keyword' => 'kiwi']];
        $aScope = bx_srv('system', 'search_window', [['params' => ['scope_only' => 1, 'keyword' => 'kiwi']]], 'TemplServicesSearch', true);
        $this->assertArrayNotHasKey('results', $aScope[0]['data']);
        $this->nextRequest();
        $aFirst = bx_srv('system', 'search_window', [$aParams], 'TemplServicesSearch', true);
        $this->assertArrayNotHasKey('denial', $aFirst[0]['data']);
        $this->nextRequest();
        $aDenied = bx_srv('system', 'search_window', [$aParams], 'TemplServicesSearch', true);
        $this->assertNotEmpty($aDenied[0]['data']['denial']);
        $this->assertSame([], $aDenied[0]['data']['results']['groups']);
        $this->assertSame('msg', bx_srv('system', 'get_data_search_api', [$aParams], 'TemplServicesSearch', true)[0]['type']);
        $aCustom = ['cond' => ['fullname' => 'kiwi']];
        $oSearch = BxDolSearchExtended::getObjectInstance('bx_persons');
        $this->assertSame('browse', $oSearch->getResults(['search_params' => []])[0]['type']);
        $this->nextRequest();
        $this->assertSame('browse', BxDolSearchExtended::getObjectInstance('bx_persons')->getResults($aCustom)[0]['type']);
        $this->nextRequest();
        $this->assertSame('msg', BxDolSearchExtended::getObjectInstance('bx_persons')->getResults($aCustom)[0]['type']);
        $aFilter = ['keyword' => '', 'section' => ['bx_persons'], 'filters' => ['fullname' => 'kiwi']];
        $this->assertNotSame('', BxDolSearchAccess::window($aFilter));
        $this->assertSame('', BxDolSearchAccess::custom('test_unregistered_search'));
    }

    public function testApiV2SharesTheKeywordLimitAcrossEndpoints(): void
    {
        $this->limit('system');
        $aHeaders = ['Authorization' => 'Bearer ' . $this->profileToken($this->iViewer)];
        $this->assertSame(422, $this->http('GET', 'search/profiles?q=', $aHeaders)['status']);
        $this->assertSame(200, $this->http('GET', 'search?q=kiwi', $aHeaders)['status']);
        $this->assertSame(403, $this->http('GET', 'search/profiles?q=kiwi', $aHeaders)['status']);
        $this->assertSame(403, $this->http('GET', 'search?q=kiwi', $aHeaders)['status']);
        $this->assertSame(200, $this->http('GET', 'search?q=kiwi')['status']);
    }
}
