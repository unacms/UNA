<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PersonsFavoriteListsTest extends BxDolIntegrationTestCase
{
    private $oFavorite;
    private $oQuery;
    private int $iOwner;
    private int $iTarget;
    private array $aLists = [];

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->bxLoginAsAdmin();
        $this->iOwner = (int)bx_get_logged_profile_id();
        $oOther = BxDolProfile::getInstanceByAccount($this->bxAccount('user')->id());
        if(!$oOther || $oOther->getModule() !== 'bx_persons')
            $this->markTestSkipped('The second test person is not installed.');

        $this->iTarget = (int)$oOther->getContentId();
        $this->oFavorite = BxDolFavorite::getObjectInstance('bx_persons', $this->iTarget);
        $this->assertTrue($this->oFavorite->usesPrivateLists());
        $this->oQuery = $this->oFavorite->getQueryObject();
    }

    protected function tearDown(): void
    {
        foreach($this->aLists as $iList)
            $this->oQuery->deleteList($iList);

        parent::tearDown();
    }

    private function newList(): int
    {
        $iList = (int)$this->oQuery->addList($this->iOwner, 'Friends & colleagues', BX_DOL_PG_MEONLY);
        $this->assertGreaterThan(0, $iList);
        $this->aLists[] = $iList;
        return $iList;
    }

    public function testListsArePrivateEvenForAnAdministrator(): void
    {
        $this->bxLoginAsUser();
        $this->iOwner = (int)bx_get_logged_profile_id();
        $iList = $this->newList();
        $aRead = ['type' => 'id', 'list_id' => $iList];
        $this->assertSame('Friends & colleagues', $this->oQuery->getList($aRead)['title']);
        $this->assertTrue($this->oFavorite->isAllowedEditList($this->iOwner));

        $this->bxLoginAsAdmin();
        $this->assertFalse($this->oFavorite->isAllowedEditList($this->iOwner));
        $this->assertFalse($this->oQuery->savePrivateMemberships($this->iTarget, bx_get_logged_profile_id(), [$iList], []));
        $this->assertSame([], $this->oQuery->getList($aRead));
        $this->assertSame([], $this->oQuery->getList(['type' => 'all', 'author_id' => $this->iOwner]));
        $oModule = BxDolModule::getInstance('bx_persons');
        $this->assertSame('', $oModule->serviceBrowseFavorite($this->iOwner));
        $this->assertTrue($oModule->getObjectBrowse('favorite', ['user' => bx_get_logged_profile_id(), 'list_id' => $iList])->isError);
        $this->assertFalse($oModule->serviceFavoritesListActions());
        $this->assertFalse($oModule->serviceFavoritesListInfo());

        $this->bxBecomeGuest();
        $this->assertSame([], $this->oQuery->getList($aRead));
        $this->assertSame('', $oModule->serviceBrowseFavorite($this->iOwner));
    }

    public function testMembershipsPreserveUnchangedRowsAndCountOneAuthor(): void
    {
        $iOne = $this->newList();
        $iTwo = $this->newList();
        $oQuery = $this->oQuery;
        $aRead = ['type' => 'object_and_author', 'author_id' => $this->iOwner, 'object_id' => $this->iTarget];
        $aBefore = $oQuery->getList($aRead);
        $iCount = (int)$oQuery->getFavorite($this->iTarget)['count'];
        $aSelected = array_merge($aBefore, [$iOne, $iTwo]);
        $this->assertTrue($oQuery->savePrivateMemberships($this->iTarget, $this->iOwner, $aSelected, $aBefore));
        $this->assertEqualsCanonicalizing($aSelected, $oQuery->getList($aRead));
        $this->assertSame($iCount + ($aBefore ? 0 : 1), (int)$oQuery->getFavorite($this->iTarget)['count']);

        $oModule = BxDolModule::getInstance('bx_persons');
        $oAll = $oModule->getObjectBrowse('favorite', ['user' => $this->iOwner]);
        $this->assertTrue($oAll->aCurrent['distinct']);
        $this->assertArrayNotHasKey('objects_bx_persons_list', $oAll->aCurrent['restriction']);
        $oDefault = $oModule->getObjectBrowse('favorite', ['user' => $this->iOwner, 'list_id' => 0]);
        $this->assertSame(0, $oDefault->aCurrent['restriction']['objects_bx_persons_list']['value']);
        $oList = $oModule->getObjectBrowse('favorite', ['user' => $this->iOwner, 'list_id' => $iOne]);
        $this->assertSame($iOne, $oList->aCurrent['restriction']['objects_bx_persons_list']['value']);
        $this->assertCount(1, $oList->getSearchData());

        $this->assertTrue($oQuery->savePrivateMemberships($this->iTarget, $this->iOwner, $aBefore ?: [$iTwo], $aSelected));
        if(!$aBefore)
            $this->assertTrue($oQuery->undoFavorite($this->iTarget, $this->iOwner));
        $this->assertEqualsCanonicalizing($aBefore, $oQuery->getList($aRead));
        $this->assertSame($iCount, (int)$oQuery->getFavorite($this->iTarget)['count']);
    }

    public function testCannotSaveOwnProfileOrAnUnknownPerson(): void
    {
        $this->bxLoginAsUser();
        $this->assertNotSame(0, $this->oFavorite->favorite()['code']);
        $this->assertNotSame(0, BxDolFavorite::getObjectInstance('bx_persons', 0)->favorite()['code']);
    }
}
