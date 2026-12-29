<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SearchExtendedCreatedDateTest extends BxDolIntegrationTestCase
{
    public function testLocalCalendarDaysIncludeClockChanges(): void
    {
        $this->assertSame([0, null], BxDolSearchExtended::createdRange(['1970-01-01', ''], 'UTC'));
        $this->assertSame([null, 86400], BxDolSearchExtended::createdRange(['', '1970-01-01'], 'UTC'));
        foreach(['2026-10-04' => 23, '2026-04-05' => 25] as $sDay => $iHours) {
            [$iStart, $iEnd] = BxDolSearchExtended::createdRange([$sDay, $sDay], 'Australia/Sydney');
            $this->assertSame($iHours * 3600, $iEnd - $iStart);
        }
    }

    public function testInvalidBoundsAreRejected(): void
    {
        foreach([false, [], ['2026-01-01'], [[], ''], ['2026-02-29', ''], ['today', ''], ['2026-04-02', '2026-04-01']] as $mixedInvalid)
            $this->assertNull(BxDolSearchExtended::createdRange($mixedInvalid, 'UTC'));

        $this->assertNull(BxDolSearchExtended::createdRange(['2026-01-01', ''], 'unknown'));
    }

    public function testCreatedFieldIsOptInAndAppliesBeforePagination(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts are not installed.');

        $this->bxBecomeGuest();
        $oInfo = BxDolContentInfo::getObjectInstance('bx_posts');
        $aField = $oInfo->getSearchableFieldsExtended()['sys_created'];
        $this->assertSame(0, $aField['active']);
        $this->assertSame('datepicker_range', $aField['search_type']);
        $oDb = BxDolDb::getInstance();
        $iAuthor = (int)$oDb->getOne("SELECT `id` FROM `sys_profiles` WHERE `status` = 'active' LIMIT 1");
        $this->assertGreaterThan(0, $iAuthor);
        $sTitle = uniqid('created_range_');
        $iStart = strtotime('2026-10-03 14:00:00 UTC');
        $aIds = [];
        try {
            foreach([-1, 0, 82799, 82800] as $iOffset) {
                $oDb->query("INSERT INTO `bx_posts_posts` SET `author` = :author, `added` = :added, `changed` = :changed, `published` = :published, `title` = :title, `text` = '', `allow_view_to` = 3, `status` = 'active', `status_admin` = 'active'", [
                    'author' => $iAuthor,
                    'added' => $iStart + $iOffset,
                    'changed' => time(),
                    'published' => time(),
                    'title' => $sTitle,
                ]);
                $aIds[$iOffset] = (int)$oDb->lastId();
            }

            $aParams = [
                'title' => ['value' => $sTitle, 'operator' => '='],
                'sys_created' => ['value' => ['2026-10-04', '2026-10-04'], 'timezone' => 'Australia/Sydney', 'operator' => 'between'],
            ];
            $aFirst = $oInfo->getSearchResultExtended($aParams, 0, 1);
            $aSecond = $oInfo->getSearchResultExtended($aParams, 1, 1);
            $this->assertCount(1, $aFirst);
            $this->assertCount(1, $aSecond);
            $this->assertEqualsCanonicalizing([$aIds[0], $aIds[82799]], array_merge($aFirst, $aSecond));
            $this->assertSame([], $oInfo->getSearchResultExtended($aParams, 2, 1));

            $aParams['sys_created']['value'] = ['', '2026-10-03'];
            $this->assertEquals([$aIds[-1]], $oInfo->getSearchResultExtended($aParams, 0, 10));
            $aParams['sys_created']['value'] = ['2026-10-05', ''];
            $this->assertEquals([$aIds[82800]], $oInfo->getSearchResultExtended($aParams, 0, 10));
            $aParams['sys_created']['value'] = ['2026-10-05', '2026-10-04'];
            $this->assertSame([], $oInfo->getSearchResultExtended($aParams, 0, 10));
        }
        finally {
            foreach($aIds as $iId)
                $oDb->query('DELETE FROM `bx_posts_posts` WHERE `id` = :id', ['id' => $iId]);
            $oDb->cleanMemoryAll();
        }
    }
}
