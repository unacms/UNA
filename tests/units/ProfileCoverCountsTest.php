<?php

class ProfileCoverCountsTest extends BxDolTestCase
{
    public function testProfileConnectionsOmitEmptyCountsAndShareOneGuestPreview(): void
    {
        $oMenu = new class extends BxBaseModGroupsMenuViewMeta {
            public function __construct()
            {
                $this->_bIsApi = $this->_bContentPublic = true;
                $this->_oContentProfile = new class {
                    public function id() { return 123; }
                    public function getUrl() { return BX_DOL_URL_ROOT; }
                };
                $this->_oModule = (object)['_oConfig' => new class {
                    public $CNF = ['OBJECT_CONNECTIONS' => 'cover_members_test'];
                    public function isFriends() { return true; }
                }];
            }

            public function guestPreview($bShowMembers)
            {
                $this->_bIsApi = $this->_bConnectionsPreview = false;
                $this->_aObject['menu_items'] = ['members' => ['active' => $bShowMembers], 'subscribers' => ['active' => 1]];
                $this->_oModule->_oTemplate = new class {
                    public function getConnectionsPreview($iProfile, $aShow)
                    {
                        return implode(',', array_keys(array_filter($aShow))) . ':';
                    }
                };
                $aItem = ['title' => '_sys_menu_item_title_sm_subscribers'];
                $sMembers = $bShowMembers ? $this->_getMenuItemMembers($aItem) : '';
                return [$sMembers, $this->_getMenuItemSubscribers($aItem)];
            }

            public function counts()
            {
                $aItem = ['id' => 1, 'title' => '_sys_menu_item_title_sm_subscribers'];
                return [
                    $this->_getMenuItemFriends(['name' => 'friends'] + $aItem),
                    $this->_getMenuItemSubscribers(['name' => 'subscribers'] + $aItem),
                    $this->_getMenuItemRelations(['name' => 'relations'] + $aItem),
                    $this->_getMenuItemMembers(['name' => 'members'] + $aItem),
                ];
            }
        };
        $oConnection = new class {
            public $count = 0;
            public $lists = 0;
            public function getCounter() { return (string)$this->count; }
            public function getCounterAPI() { return ['count' => $this->count, 'countf' => (string)$this->count]; }
            public function getConnectedListAPI() { ++$this->lists; return []; }
        };
        $aOriginal = [];
        foreach (['sys_profiles_friends', 'sys_profiles_subscriptions', 'sys_profiles_relations', 'cover_members_test'] as $sObject) {
            $sKey = 'BxTemplConnection!' . $sObject;
            $aOriginal[$sKey] = $GLOBALS['bxDolClasses'][$sKey] ?? null;
            $GLOBALS['bxDolClasses'][$sKey] = $oConnection;
        }
        try {
            $this->assertSame([false, false, false, false], $oMenu->counts());
            $this->assertSame(0, $oConnection->lists);
            $oConnection->count = 3;
            $this->assertSame(['3', '3', '3', '3'], array_column($oMenu->counts(), 'title'));
            $this->assertSame(4, $oConnection->lists);
            $this->assertSame(['followers,members:3', '3'], $oMenu->guestPreview(true));
            $this->assertSame(['', 'followers:3'], $oMenu->guestPreview(false));
        } finally {
            foreach ($aOriginal as $sKey => $oOriginal) {
                if ($oOriginal === null)
                    unset($GLOBALS['bxDolClasses'][$sKey]);
                else
                    $GLOBALS['bxDolClasses'][$sKey] = $oOriginal;
            }
        }
    }

    public function testProfileViewsArePublicAggregateTextOnly(): void
    {
        $oMenu = new class extends BxBaseModProfileMenuViewMeta {
            public function __construct()
            {
                $this->_bIsApi = true;
                $this->_oContentProfile = new stdClass();
                $this->_oModule = (object)['_oConfig' => (object)['CNF' => [
                    'OBJECT_VIEWS' => 'profile_cover_test', 'FIELD_ID' => 'id', 'FIELD_VIEWS' => 'views',
                    'OBJECT_VOTES' => 'profile_cover_test', 'FIELD_VOTES' => 'votes',
                    'OBJECT_REACTIONS' => 'profile_cover_test', 'FIELD_REACTIONS' => 'reactions',
                    'OBJECT_SCORES' => 'profile_cover_test', 'FIELD_SCORE' => 'score',
                    'FIELD_SCORE_UP' => 'up', 'FIELD_SCORE_DOWN' => 'down',
                    'OBJECT_COMMENTS' => 'profile_cover_test', 'FIELD_COMMENTS' => 'comments'
                ]]];
            }

            public function counts($iReactions = 2)
            {
                $this->_aContentInfo = ['id' => 123, 'votes' => 8, 'reactions' => $iReactions, 'score' => -2,
                    'up' => 1, 'down' => 3, 'comments' => 7];
                $aItem = ['id' => 18, 'title' => '_sys_menu_item_title_sm_reactions'];
                return [
                    $this->_getMenuItemVotes(['name' => 'votes'] + $aItem),
                    $this->_getMenuItemReactions(['name' => 'reactions'] + $aItem),
                    $this->_getMenuItemScores(['name' => 'scores'] + $aItem),
                    $this->_getMenuItemComments(['name' => 'comments'] + $aItem)
                ];
            }

            public function views($iViews)
            {
                $this->_aContentInfo = ['id' => 123, 'views' => $iViews];
                return $this->_getMenuItemViews(['id' => 17, 'name' => 'views', 'title' => '']);
            }
        };

        $aObjects = ['BxDolView', 'BxDolVote', 'BxDolScore', 'BxDolCmts'];
        $oView = new class {
            public $enabled = true;
            public $allowed = true;
            public function isAllowedViewView() { return $this->allowed; }
            public function isAllowedVoteView() { return $this->allowed; }
            public function isViewAllowed() { return $this->allowed ? CHECK_ACTION_RESULT_ALLOWED : false; }
            public function getCommentsCountAll($iId, $bRecalculate) { return $bRecalculate ? 4 : 7; }
            public function isEnabled() { return $this->enabled; }
        };
        foreach ($aObjects as $sClass)
            $GLOBALS['bxDolClasses'][$sClass . '!profile_cover_test123'] = $oView;
        try {
            $this->assertFalse($oMenu->views(23));
            $this->assertSame([false, false, false, false], $oMenu->counts());
            $oMenu->setContentPublic(true);
            $this->assertFalse($oMenu->views(0));
            foreach ([1, 23] as $iCount) {
                $aItem = $oMenu->views($iCount);
                $this->assertSame(_tn('_view_n_views', $iCount), $aItem['title']);
                $this->assertSame('views', $aItem['name']);
                $this->assertSame('text', $aItem['content_type']);
                $this->assertSame('', $aItem['link']);
                $this->assertArrayNotHasKey('list', $aItem);
            }
            $this->assertSame([
                _tn('_vote_n_votes', 8), _tn('_vote_n_reactions', 2),
                _t('_sys_score_n_score', -2), _tn('_cmt_txt_n_comments', 4)
            ], array_column($oMenu->counts(), 'title'));
            $this->assertSame(_tn('_vote_n_reactions', 1), $oMenu->counts(1)[1]['title']);
            $oView->allowed = false;
            $this->assertFalse($oMenu->views(23));
            $this->assertSame([false, false, false, false], $oMenu->counts());
            $oView->allowed = true;
            $oView->enabled = false;
            $this->assertFalse($oMenu->views(23));
            $this->assertSame([false, false, false, false], $oMenu->counts());
        } finally {
            foreach ($aObjects as $sClass)
                unset($GLOBALS['bxDolClasses'][$sClass . '!profile_cover_test123']);
        }
    }
}
