<?php

use PHPUnit\Framework\Attributes\Group;

/** Context membership is independent of authorship. No deletion is exercised. */
#[Group('integration')]
class ContextEntrySelectionTest extends BxDolIntegrationTestCase
{
    public function testUnsupportedModulesSkipQueries(): void
    {
        $oDb = $this->getMockBuilder(BxBaseModGeneralDb::class)
            ->disableOriginalConstructor()->onlyMethods(['getOne', 'getColumn'])->getMock();
        $oDb->expects($this->never())->method('getOne');
        $oDb->expects($this->never())->method('getColumn');
        $oConfig = new ReflectionProperty(BxBaseModGeneralDb::class, '_oConfig');
        $aFields = ['TABLE_ENTRIES' => 'entries', 'FIELD_ID' => 'id', 'FIELD_ALLOW_VIEW_TO' => 'audience'];
        foreach (array_keys($aFields) as $sMissing) {
            $oConfig->setValue($oDb, (object)['CNF' => array_diff_key($aFields, [$sMissing => true])]);
            if ($sMissing !== 'FIELD_ID') {
                $this->assertSame(0, $oDb->getEntriesNumByContext(17));
            }
            $this->assertSame([], $oDb->getEntryIdsByContext(17, 0, 50, 5));
        }
    }

    public function testRangeAppliesToBothAlternatives(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Posts is not installed.');
        }

        $oDb = new ContextAlternativeDb(BxDolModule::getInstance('bx_posts')->_oConfig);
        $iContext = random_int(10000000, 99999999);
        $aIds = [];
        try {
            $aIds[] = ContextEntryFixtureDb::post(1, '-' . $iContext, 'active');
            $aIds[] = ContextEntryFixtureDb::post($iContext, '3', 'active');
            $aIds[] = ContextEntryFixtureDb::post(1, '-' . $iContext, 'active');
            $this->assertSame([$aIds[1]], $oDb->getEntryIdsByContext($iContext, $aIds[0], $aIds[1], 3));
        } finally {
            ContextEntryFixtureDb::remove('bx_posts_posts', $aIds);
        }
    }

    public function testOnlyExactContextEntriesInStableBatches(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Posts is not installed.');
        }

        $oDb = BxDolModule::getInstance('bx_posts')->_oDb;
        $iContext = random_int(10000000, 99999999);
        $sAudience = '-' . $iContext;
        $aIds = [];
        try {
            foreach ([$sAudience, '3', $sAudience . '0', $sAudience . ',3', '-0' . $iContext, $sAudience . ' ', $sAudience, $sAudience] as $i => $sView) {
                $aIds[] = ContextEntryFixtureDb::post(in_array($i, [1, 6], true) ? $iContext : 1, $sView, $i === 7 ? 'awaiting' : 'active');
            }
            $this->assertSame(3, (int)$oDb->getEntriesNumByContext($iContext));
            $this->assertSame([$aIds[0], $aIds[6]], $oDb->getEntryIdsByContext($iContext, 0, $aIds[7], 2));
            $this->assertSame([$aIds[7]], $oDb->getEntryIdsByContext($iContext, $aIds[6], $aIds[7], 2));
            $this->assertSame([], $oDb->getEntryIdsByContext($iContext, $aIds[6], $aIds[6], 2));
            $this->assertSame([], $oDb->getEntryIdsByContext(0, 0, $aIds[7], 2));
            $this->assertSame([], $oDb->getEntryIdsByContext(-3, 0, $aIds[7], 2));
            $this->assertSame([], $oDb->getEntryIdsByContext($iContext, 0, $aIds[7], 0));
            $this->assertSame(0, (int)$oDb->getEntriesNumByContext(-3));
            $this->assertSame([], $oDb->getEntryIdsByContext($iContext, 'not an ID', $aIds[7], 1));
            $this->assertSame([], $oDb->getEntryIdsByContext($iContext, 0, $aIds[7], '1 more'));
            $this->assertSame([], $oDb->getEntryIdsByContext($iContext, 0, $aIds[7] . 'x', 1));
            $this->assertSame(0, (int)$oDb->getEntriesNumByContext($iContext . 'x'));

            // Moving the last item out and publishing a new one must leave
            // no candidates in the remainder of the original range.
            ContextEntryFixtureDb::moveOutside($aIds[7]);
            $aIds[] = ContextEntryFixtureDb::post(2, $sAudience, 'active');
            $this->assertSame([], $oDb->getEntryIdsByContext((string)$iContext, $aIds[6], $aIds[7], 2));
            $this->assertSame([$aIds[8]], $oDb->getEntryIdsByContext($iContext, $aIds[6], $aIds[8], 2));
        } finally {
            ContextEntryFixtureDb::remove('bx_posts_posts', $aIds);
        }
    }

    public function testTimelineSkipsMirrorsAndOutsideUpdates(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline')) {
            $this->markTestSkipped('Timeline is not installed.');
        }

        $oDb = BxDolModule::getInstance('bx_timeline')->_oDb;
        $iContext = random_int(10000000, 99999999);
        $aIds = [];
        try {
            $aIds[] = ContextEntryFixtureDb::event($iContext, 1, false);
            $aIds[] = ContextEntryFixtureDb::event($iContext, 2, true);
            $aIds[] = ContextEntryFixtureDb::event(0, $iContext, false);
            $aIds[] = ContextEntryFixtureDb::event($iContext, 3, false, 'awaiting');
            $this->assertSame(2, (int)$oDb->getEntriesNumByContext($iContext));
            $this->assertSame([$aIds[0], $aIds[3]], $oDb->getEntryIdsByContext($iContext, 0, $aIds[3], 3));
            $this->assertSame([$aIds[0]], $oDb->getEntryIdsByContext($iContext, 0, $aIds[2], 3));
        } finally {
            ContextEntryFixtureDb::remove('bx_timeline_events', $aIds);
        }
    }
}

class ContextEntryFixtureDb
{
    public static function post($iAuthor, $sView, $sStatus)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET `author`=:author, `allow_view_to`=:view, `status`=:status,
            `added`=UNIX_TIMESTAMP(), `changed`=UNIX_TIMESTAMP(), `published`=UNIX_TIMESTAMP(), `thumb`=0, `thumb_data`='',
            `title`='Context selection fixture', `cat`=0, `multicat`='', `abstract`='', `text`='', `labels`='', `location`=''",
            ['author' => $iAuthor, 'view' => $sView, 'status' => $sStatus]);
        return (int)$oDb->lastId();
    }

    public static function moveOutside($iId)
    {
        BxDolDb::getInstance()->query("UPDATE `bx_posts_posts` SET `allow_view_to`=:view WHERE `id`=:id",
            ['view' => BX_DOL_PG_ALL, 'id' => $iId]);
    }

    public static function event($iOwner, $iObject, $bSystem, $sStatus = 'active')
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_timeline_events` SET `owner_id`=:owner, `system`=:system, `object_id`=:object,
            `type`=:type, `action`=:action, `content`='Context selection fixture', `title`='', `description`='',
            `labels`='', `location`='', `date`=UNIX_TIMESTAMP(), `status`=:status", [
                'owner' => $iOwner, 'system' => (int)$bSystem, 'object' => $iObject, 'status' => $sStatus,
                'type' => $bSystem ? 'bx_posts' : 'timeline_common_post', 'action' => $bSystem ? 'added' : ''
            ]);
        return (int)$oDb->lastId();
    }

    public static function remove($sTable, $aIds)
    {
        $oDb = BxDolDb::getInstance();
        if ($aIds) {
            $oDb->query("DELETE FROM `" . $sTable . "` WHERE `id` IN (" . $oDb->implode_escape($aIds) . ")");
        }
    }
}

class ContextAlternativeDb extends BxBaseModGeneralDb
{
    protected function getContextEntryFilter($iProfileId)
    {
        return ['`allow_view_to` = :view OR `author` = :author', ['view' => '-' . $iProfileId, 'author' => $iProfileId]];
    }
}
