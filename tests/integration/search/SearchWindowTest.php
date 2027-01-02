<?php

require_once __DIR__ . '/../api/ApiV2TestCase.php';

/**
 * The one search (BxDolSearchUnified): the window, the results page, the apps' search_window service and GET /search
 * read one query and show only what the viewer may open, in every scope and through every chip.
 */
class SearchWindowTest extends ApiV2TestCase
{
    protected $_aPosts = [];
    protected $_aCmts = [];
    protected $_mForced;
    protected $_mLogged;

    protected function setUp(): void
    {
        parent::setUp();
        $this->requireModule('bx_posts');
        $this->_mForced = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $this->_mLogged = $GLOBALS['logged'] ?? null;
    }

    protected function tearDown(): void
    {
        BxDolSearchUnified::getInstance()->setApiSections(false);
        unset($GLOBALS['bxDolClasses']['BxDolAiSearchParser']);
        $this->asViewer(0);
        $GLOBALS['glForceCurrentProfileId'] = $this->_mForced;
        $GLOBALS['logged'] = $this->_mLogged;

        $oPosts = BxDolModule::getInstance('bx_posts');
        foreach ($this->_aPosts as $iId)
            $oPosts->serviceDeleteEntity($iId);
        $this->_aPosts = [];

        parent::tearDown();
    }

    /**
     * Search as this profile (0: a guest), in this process.
     */
    protected function asViewer(int $iProfileId): void
    {
        $GLOBALS['glForceCurrentProfileId'] = $iProfileId ?: null;
        $GLOBALS['logged'] = ['member' => $iProfileId > 0, 'admin' => false];
        BxDolDb::getInstance()->cleanMemoryAll();

        // module objects keep the profile they were made for: one request is one viewer on the site
        foreach (['bx_posts', 'bx_groups', 'bx_persons'] as $sModule)
            if (BxDolModuleQuery::getInstance()->isEnabledByName($sModule) && ($oModule = BxDolModule::getInstance($sModule)))
                (function ($iId) { $this->_iProfileId = $iId; })->call($oModule, $iProfileId);
    }

    protected function post(int $iAuthor, string $sTitle, $mView = BX_DOL_PG_ALL): int
    {
        $this->asViewer($iAuthor);
        $a = BxDolModule::getInstance('bx_posts')->serviceEntityAddForcedly($iAuthor, [
            'title' => $sTitle,
            'text' => '<p>' . $sTitle . '</p>',
            'cat' => (string)(array_key_first(BxDolForm::getDataItems('bx_posts_cats')) ?? ''),
            'allow_view_to' => $mView,
        ]);
        $this->assertSame(0, $a['code'] ?? null, 'a post was made: ' . json_encode($a['errors'] ?? $a['message'] ?? ''));
        $this->_aPosts[] = (int)$a['content']['id'];
        return (int)$a['content']['id'];
    }

    protected function comment(int $iAuthor, int $iPost, string $sText): int
    {
        $this->asViewer($iAuthor);
        // a fresh comment form (one an earlier test rendered keeps its CSRF field) and no request params
        $oCmts = BxDolCmts::getObjectInstance('bx_posts', $iPost);
        (function () { $this->_unsetFormObject(); })->call($oCmts);
        $a = BxDolApiV2Search::isolated(function () use ($oCmts, $iAuthor, $sText) {
            return $oCmts->add(['cmt_author_id' => $iAuthor, 'cmt_parent_id' => 0, 'cmt_text' => $sText]);
        });
        $this->assertNotEmpty($a['id'] ?? null, 'a comment was made');
        return (int)$a['id'];
    }

    /**
     * Ids of the posts' group of a search, as [posts, comments] (the comments' text).
     */
    protected function found(array $aIn, int $iViewer): array
    {
        $this->asViewer($iViewer);
        $o = BxDolSearchUnified::getInstance();
        $aRes = $o->search($o->normalize($aIn), 'hits');
        $aGroup = $aRes['group'] ?? null;
        foreach ($aRes['groups'] ?? [] as $a)
            if ($a['name'] == 'bx_posts')
                $aGroup = $a;

        $aPosts = $aCmts = [];
        foreach ($aGroup['items'] ?? [] as $aHit)
            if ($aHit['kind'] == 'comment')
                $aCmts[] = (int)$aHit['id'];
            else
                $aPosts[] = (int)$aHit['id'];

        return [$aPosts, $aCmts, $aGroup['count'] ?? 0];
    }

    public function testEveryScopeShowsOnlyWhatTheViewerMayOpen(): void
    {
        $iOwner = $this->seedPooledPerson();
        $iOther = $this->seedPooledPerson(function ($i) use ($iOwner) { return $i != $iOwner; });
        $sWord = 'srchwin' . bin2hex(random_bytes(4));

        $iPublic = $this->post($iOwner, $sWord . ' public');
        $iPrivate = $this->post($iOwner, $sWord . ' private', BX_DOL_PG_MEONLY);
        $iCmtPublic = $this->comment($iOther, $iPublic, $sWord . ' on public');
        $iCmtPrivate = $this->comment($iOwner, $iPrivate, $sWord . ' on private');

        $aSecret = null;
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups') && BxDolModule::getInstance('bx_posts')->serviceCheckAllowedAddInContext('bx_groups') === CHECK_ACTION_RESULT_ALLOWED) {
            $iSecret = $this->seedGroup($iOwner, 's');
            $aSecret = [$iSecret, $this->post($iOwner, $sWord . ' secret group', -$iSecret)];
        }

        // global, the module, title only: an outsider and a guest never get the private ones, nor count them
        foreach ([['keyword' => $sWord], ['keyword' => $sWord, 'section' => 'bx_posts'], ['keyword' => $sWord, 'tab' => 'bx_posts'], ['keyword' => $sWord, 'title_only' => 1]] as $aIn)
            foreach ([$iOther, 0] as $iViewer) {
                list($aPosts, $aCmts, $iCount) = $this->found($aIn, $iViewer);
                $this->assertSame([$iPublic], $aPosts, json_encode($aIn) . ' as ' . $iViewer);
                $this->assertNotContains($iCmtPrivate, $aCmts, 'no comment on a private post');
                $this->assertSame(count($aPosts) + count($aCmts), $iCount, 'the count is what may be opened');
            }

        // comments come with their module in the "All" view and its tab; one module starts with just its entries
        list(, $aCmts) = $this->found(['keyword' => $sWord, 'tab' => 'bx_posts'], $iOther);
        $this->assertSame([$iCmtPublic], $aCmts);
        // with their own date, so they take their place among the newest
        $this->asViewer($iOther);
        $aHits = BxDolSearchUnified::getInstance()->search(BxDolSearchUnified::getInstance()->normalize(['keyword' => $sWord, 'tab' => 'bx_posts', 'sort' => 'new']), 'hits')['group']['items'];
        foreach ($aHits as $aHit)
            $this->assertGreaterThan(0, $aHit['date'], $aHit['kind'] . ' ' . $aHit['id']);
        list(, $aCmts) = $this->found(['keyword' => $sWord, 'section' => 'bx_posts'], $iOther);
        $this->assertSame([], $aCmts);

        $aWithComments = ['keyword' => $sWord, 'section' => 'bx_posts', 'comments' => 1];
        foreach([0, $iOther] as $iViewer) {
            list(, $aCmts) = $this->found($aWithComments, $iViewer);
            $this->assertSame([$iCmtPublic], $aCmts);
        }
        list(, $aCmts) = $this->found($aWithComments, $iOwner);
        $this->assertEqualsCanonicalizing([$iCmtPublic, $iCmtPrivate], $aCmts);
        foreach([['title_only' => 1], ['filters' => ['cat' => '1']]] as $aFilter) {
            list(, $aCmts) = $this->found($aWithComments + $aFilter, $iOwner);
            $this->assertSame([], $aCmts);
        }

        $aLegacy = ['keyword' => $sWord, 'section' => ['bx_posts_cmts']];
        list($aPosts, $aCmts, $iCount) = $this->found($aLegacy, 0);
        $this->assertSame([], $aPosts);
        $this->assertSame([$iCmtPublic], $aCmts);
        $this->assertSame(1, $iCount);
        $oSearch = BxDolSearchUnified::getInstance();
        $aQuery = $oSearch->normalize($aLegacy);
        $oClassic = new BxTemplSearch('bx_posts_cmts');
        $oClassic->setCustomSearchCondition(['keyword' => $sWord]);
        $sComments = $oClassic->response();
        $this->assertStringNotContainsString($sWord . ' on private', $sComments);
        $this->assertStringContainsString($sWord . ' on public', $sComments);

        $this->assertSame('bx_posts_cmts', $oSearch->toUrlParams($aQuery)['section']);
        $this->assertSame($aQuery, $oSearch->normalize($oSearch->toUrlParams($aQuery)));

        // the owner gets every one of them
        list($aPosts, $aCmts) = $this->found(['keyword' => $sWord, 'tab' => 'bx_posts'], $iOwner);
        $this->assertEqualsCanonicalizing(array_merge([$iPublic, $iPrivate], $aSecret ? [$aSecret[1]] : []), $aPosts);
        $this->assertEqualsCanonicalizing([$iCmtPublic, $iCmtPrivate], $aCmts);

        // "Created by"
        list($aPosts) = $this->found(['keyword' => $sWord, 'author' => $iOther], $iOwner);
        $this->assertSame([], $aPosts, 'not a post of theirs');

        if ($aSecret) {
            // a context the viewer may see: what is posted in it, with or without a keyword
            foreach (['', $sWord] as $sKeyword) {
                list($aPosts) = $this->found(['keyword' => $sKeyword, 'context' => $aSecret[0]], $iOwner);
                $this->assertSame([$aSecret[1]], $aPosts, 'in the group: "' . $sKeyword . '"');
            }

            // one the viewer may not see: no scope chip, no results, not even its name
            $this->asViewer($iOther);
            $o = BxDolSearchUnified::getInstance();
            $aScope = $o->getScope($o->normalize(['keyword' => $sWord, 'context' => $aSecret[0]]));
            $this->assertNull($aScope['context']);
            $this->assertNotContains('context', array_column($aScope['chips'], 'name'));
            // nor as "Created by"
            $aScope = $o->getScope($o->normalize(['keyword' => $sWord, 'author' => $aSecret[0]]));
            $aAuthor = array_values(array_filter($aScope['chips'], function ($a) { return $a['name'] == 'author'; }))[0];
            $this->assertSame([0, ''], [$aAuthor['value'], $aAuthor['value_title']]);
            $this->assertSame(0, $o->normalize(['author' => $aSecret[0]])['author'], 'and no hidden filter either');
            list($aPosts, , $iCount) = $this->found(['keyword' => $sWord, 'context' => $aSecret[0]], $iOther);
            $this->assertSame([[], 0], [$aPosts, $iCount]);
        }
    }

    public function testTheModuleScopeHasItsSearchFieldsAsChips(): void
    {
        $iOwner = $this->seedPooledPerson();
        $this->asViewer($iOwner);
        $o = BxDolSearchUnified::getInstance();

        $aScope = $o->getScope($o->normalize(['section' => 'bx_posts']));
        $this->assertSame('module', $aScope['scope']);
        $this->assertSame(['section', 'bx_posts'], [$aScope['chips'][0]['name'], $aScope['chips'][0]['value']]);
        $aNames = array_column($aScope['chips'], 'name');
        foreach (['allow_view_to', 'cf', 'author'] as $sName)
            $this->assertSame(1, count(array_keys($aNames, $sName)) + ($sName == 'author' ? 0 : 1), 'no chip of the privacy, content filter or author fields: ' . $sName);

        $aCats = array_values(array_filter($aScope['chips'], function ($a) { return $a['name'] == 'cat'; }));
        if (!$aCats)
            $this->markTestSkipped('Posts has no category search field on this site.');
        $this->assertSame('options', $aCats[0]['type']);
        $this->assertNotEmpty($aCats[0]['options']);

        // a category narrows the module's results the way its search form does
        $sWord = 'srchcat' . bin2hex(random_bytes(4));
        $iPost = $this->post($iOwner, $sWord . ' post');
        $sCat = (string)BxDolDb::getInstance()->getOne("SELECT `cat` FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iPost]);
        $sOther = '';
        foreach ($aCats[0]['options'] as $a)
            if ($a['value'] !== $sCat)
                $sOther = $a['value'];

        list($aPosts) = $this->found(['keyword' => $sWord, 'section' => 'bx_posts', 'filters' => json_encode(['cat' => [$sCat]])], $iOwner);
        $this->assertSame([$iPost], $aPosts);
        if ($sOther !== '') {
            list($aPosts) = $this->found(['keyword' => $sWord, 'section' => 'bx_posts', 'filters' => json_encode(['cat' => [$sOther]])], $iOwner);
            $this->assertSame([], $aPosts);
        }
    }

    public function testOnlyTheScopeAndSetFiltersShowAsChipsTheRestAreInFilter(): void
    {
        $iOwner = $this->seedPooledPerson();
        $this->asViewer($iOwner);
        $o = BxDolSearchUnified::getInstance();
        $oWindow = new BxTemplSearchWindow();

        // nothing set: no chip, only "+ Filter", which lists Title only, Created by and Date, then the modules
        $aParts = $oWindow->getParts($o->normalize(['keyword' => 'garden']));
        $this->assertStringNotContainsString('bx-search-window-chip-active', $aParts['chips']);
        $this->assertStringContainsString('bx-search-window-chip-add', $aParts['chips']);
        $this->assertStringContainsString('data-add="toggle" data-value="title_only"', $aParts['chips']);
        $this->assertStringContainsString('data-add="field" data-value="author"', $aParts['chips']);
        $this->assertStringContainsString('data-add="field" data-value="date"', $aParts['chips']);
        $this->assertStringContainsString('data-add="section"', $aParts['chips']);
        $this->assertStringContainsString('bx-search-window-date-preset', $aParts['chips'], 'Date opens on its presets');
        $this->assertStringContainsString('bx-form-input-small', $aParts['chips'], 'the name field is the small field');

        // a set filter is a chip with its remove button, and leaves "+ Filter"
        $aParts = $oWindow->getParts($o->normalize(['keyword' => 'garden', 'title_only' => 1, 'author' => $iOwner]));
        $this->assertStringContainsString('data-remove="title_only"', $aParts['chips']);
        $this->assertStringContainsString('data-remove="author"', $aParts['chips']);
        $this->assertStringContainsString('bx-btn-group', $aParts['chips']);
        $this->assertStringNotContainsString('__group__', $aParts['chips']);
        $this->assertStringContainsString('data-name="author" data-value="' . $iOwner . '"', $aParts['chips']);
        $this->assertStringNotContainsString('__name__', $aParts['chips']);
        $this->assertStringNotContainsString('data-add="toggle" data-value="title_only"', $aParts['chips']);

        // the scope chip shows where the window was opened
        $aParts = $oWindow->getParts($o->normalize(['section' => 'bx_posts']));
        $this->assertStringContainsString('bx-search-window-chip-scope', $aParts['chips']);
        $this->assertStringNotContainsString('data-add="section"', $aParts['chips'], 'a module scope offers no other module');
    }

    public function testAScopedSearchButtonReadsSearchAndIsNamedForItsScope(): void
    {
        $sButton = BxDolCover::getInstance(BxDolTemplate::getInstance())->getSearchButton(['section' => '', 'context' => 12, 'author' => 0, 'title' => 'Search in Garden club']);
        $this->assertStringContainsString('aria-label="Search in Garden club"', $sButton, 'the accessible name keeps the scope');
        $this->assertStringContainsString('title="Search in Garden club"', $sButton);
        $this->assertStringContainsString('<span class="bx-btn-icon-mobile-label">' . _t('_Search') . '</span>', $sButton, 'the visible label is just "Search"');
        $this->assertStringContainsString('data-search-context="12"', $sButton);
    }

    public function testNothingFoundIsSaidInRowsOnlyAfterASearch(): void
    {
        $iOwner = $this->seedPooledPerson();
        $this->asViewer($iOwner);
        $o = BxDolSearchUnified::getInstance();
        $oWindow = new BxTemplSearchWindow();

        // a person's Search, nothing typed: the hint, no empty state
        $aParts = $oWindow->getParts($o->normalize(['author' => $iOwner]));
        $this->assertStringNotContainsString('bx-empty-state-rows', $aParts['results']);
        $this->assertStringContainsString('bx-search-window-hint', $aParts['results']);

        // words that find nothing: the list says so in its own rows, and the status region too
        $sWord = 'zzq' . bin2hex(random_bytes(5));
        $aParts = $oWindow->getParts($o->normalize(['keyword' => $sWord]));
        $this->assertStringContainsString('bx-empty-state-rows', $aParts['results']);
        $this->assertStringContainsString(_t('_sys_search_window_no_results_for', $sWord), $aParts['results']);
        $this->assertSame(_t('_sys_search_window_no_results_for', $sWord), $aParts['count']);
        $this->assertStringNotContainsString('bx-msg-box-state', $aParts['results'], 'not the centred card');
    }

    public function testCommentFilterUsesTheModuleScopeAndSurvivesLinks(): void
    {
        $o = BxDolSearchUnified::getInstance();
        $oWindow = new BxTemplSearchWindow();
        $aIn = ['section' => 'bx_posts', 'keyword' => 'garden'];
        $aParts = $oWindow->getParts($o->normalize($aIn));
        $this->assertStringContainsString('data-add="toggle" data-value="comments"', $aParts['chips']);
        $aQuery = $o->normalize($aIn + ['comments' => '1']);
        $aParts = $oWindow->getParts($aQuery);
        $this->assertStringContainsString('data-remove="comments"', $aParts['chips']);
        $this->assertStringContainsString('comments=1', $aParts['results_url']);
        $this->assertSame($aQuery, $o->normalize($o->toUrlParams($aQuery)));
        foreach([[], ['section' => 'system'], $aIn + ['title_only' => 1], $aIn + ['filters' => ['cat' => 1]]] as $aOther)
            $this->assertNotContains('comments', array_column($o->getScope($o->normalize($aOther))['chips'], 'name'));
    }

    public function testClassicKeywordSearchOffersOneChoiceAndKeepsExplicitCommentLinks(): void
    {
        $o = new BxTemplSearch();
        $aForm = (new ReflectionMethod($o, '_getForm'))->invoke($o, ['section' => 'bx_posts', 'keyword' => 'garden']);
        $this->assertArrayHasKey('bx_posts', $aForm['inputs']['section']['values']);
        $this->assertArrayNotHasKey('bx_posts_cmts', $aForm['inputs']['section']['values']);
        $this->assertSame('checkbox', $aForm['inputs']['comments']['type']);
        $o = new BxTemplSearch('bx_posts');
        $this->assertFalse($o->getSearchResultObject('bx_posts_cmts'));
        $o->includeComments();
        $this->assertNotFalse($o->getSearchResultObject('bx_posts'));
        $this->assertNotFalse($o->getSearchResultObject('bx_posts_cmts'));
        $this->assertFalse($o->getSearchResultObject('bx_persons_cmts'));

        $o = new BxTemplSearch(['bx_posts_cmts']);
        $o->includeComments();
        $this->assertFalse($o->getSearchResultObject('bx_posts'));
        $this->assertNotFalse($o->getSearchResultObject('bx_posts_cmts'));
    }

    public function testOneQueryFormat(): void
    {
        $o = BxDolSearchUnified::getInstance();

        $a = $o->normalize([
            'keyword' => ' garden ',
            'section' => 'bx_posts,no_such_module,bx_posts',
            'context' => '-5',
            'date_from' => '2026-13-45 or 1=1',
            'filters' => ['cat' => ['1', ''], 'bad name' => 'x'],
            'sort' => 'random',
            'unknown' => 'dropped',
        ]);
        $this->assertSame('garden', $a['keyword']);
        $this->assertSame(['bx_posts'], $a['section'], 'only searched modules, once each');
        $this->assertSame(0, $a['context']);
        $this->assertSame('', $a['date_from']);
        $this->assertSame(['cat' => ['1']], $a['filters']);
        $this->assertSame('best', $a['sort']);
        $this->assertSame(0, $a['comments'], 'one module searches entries by default');
        $this->assertSame(1, $o->normalize([])['comments'], 'global search includes comments by default');
        $this->assertArrayNotHasKey('unknown', $a);

        // field filters belong to one module
        $this->assertSame([], $o->normalize(['filters' => ['cat' => '1']])['filters']);

        // the URL params give the same query back, so a results link can be shared
        $aIn = ['keyword' => 'garden', 'section' => 'bx_posts', 'date_from' => '2026-01-01', 'date_to' => '2026-01-31', 'filters' => json_encode(['cat' => ['1']]), 'sort' => 'new', 'title_only' => 1, 'comments' => 0];
        $aQuery = $o->normalize($aIn);
        $this->assertSame($aQuery, $o->normalize($o->toUrlParams($aQuery)));
        $this->assertStringContainsString('searchKeyword.php?', $o->getResultsUrl($aQuery));

        // nothing asked: no results, and no rows read
        $this->assertFalse($o->hasQuery($o->normalize([])));
        $this->assertSame(['groups' => [], 'total' => 0, 'total_more' => false], $o->search($o->normalize([])));
    }

    public function testGroupHeadingsFollowTheSearchWindowMode(): void
    {
        $sWord = 'srchheading' . bin2hex(random_bytes(4));
        $this->post($this->seedPooledPerson(), $sWord);
        $this->asViewer(0);

        // Another test may have created the Posts singleton in API mode, which returns arrays instead of HTML.
        $oPosts = BxDolModule::getInstance('bx_posts');
        $bApi = $this->bxGetProtected($oPosts, '_bIsApi', BxBaseModGeneralModule::class);
        try {
            $this->bxSetProtected($oPosts, '_bIsApi', false, BxBaseModGeneralModule::class);
            $aQuery = BxDolSearchUnified::getInstance()->normalize(['keyword' => $sWord, 'section' => 'bx_posts']);
            $oWindow = new BxTemplSearchWindow();
            foreach (['page' => 2, 'explore' => 3, 'popup' => 3] as $sMode => $iLevel) {
                $sPattern = '~<section[^>]*bx-search-window-group[^>]*>\s*<h' . $iLevel . '\b[^>]*>.*?</h' . $iLevel . '>~s';
                $this->assertMatchesRegularExpression($sPattern, $oWindow->getBody($aQuery, $sMode !== 'popup', $sMode), $sMode);
                $aParts = (new BxTemplSearchWindow())->getParts($aQuery, false, $sMode);
                $this->assertMatchesRegularExpression($sPattern, $aParts['results'], $sMode);
            }
        } finally {
            $this->bxSetProtected($oPosts, '_bIsApi', $bApi, BxBaseModGeneralModule::class);
        }
    }

    public function testTheApiGivesTheSameSearch(): void
    {
        $iOwner = $this->seedPooledPerson();
        $sWord = 'srchapi' . bin2hex(random_bytes(4));
        $iPublic = $this->post($iOwner, $sWord . ' public');
        $iPrivate = $this->post($iOwner, $sWord . ' private', BX_DOL_PG_MEONLY);
        $this->asViewer(0);

        // API v2, as a guest: the schema, and never the private one
        $a = $this->http('GET', 'search?q=' . $sWord . '&section=bx_posts');
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSchema('SearchResults', $a['json']);
        $this->assertSame('module', $a['json']['scope']);
        $aIds = array_column($a['json']['groups'][0]['items'] ?? [], 'id');
        $this->assertSame([(string)$iPublic], $aIds);
        $this->assertNotContains((string)$iPrivate, $aIds);

        // the apps' service (api.php)
        $_GET['api'] = 1;
        try {
            $aBlocks = bx_srv('system', 'search_window', [['params' => ['keyword' => $sWord, 'section' => 'bx_posts']]], 'TemplServicesSearch');
        }
        finally {
            unset($_GET['api']);
        }
        $aData = $aBlocks[0]['data'] ?? [];
        $this->assertSame(['keyword' => $sWord, 'section' => 'bx_posts'], $aData['query']);
        $this->assertSame('module', $aData['scope']['scope']);
        $this->assertSame([$iPublic], array_map('intval', array_column($aData['results']['group']['items'], 'id')));
    }

    public function testAHitSaysWhichProfileItIsAndWhatACommentSays(): void
    {
        $iOwner = $this->seedPooledPerson();
        $sWord = 'srchhit' . bin2hex(random_bytes(4));
        $iPost = $this->post($iOwner, $sWord . ' post');
        $sLong = str_repeat('Plenty to say here. ', 8);
        $iCmt = $this->comment($iOwner, $iPost, '<p>' . $sWord . ' <b>bold</b> and &amp; ' . $sLong . '</p>');
        $this->asViewer(0);

        // several modules: the apps' list (Studio > API) does not narrow them
        $sOption = getParam('sys_api_search_sections');
        setParam('sys_api_search_sections', 'bx_persons');
        try {
            $a = $this->http('GET', 'search?q=' . $sWord . '&section=bx_persons,bx_posts');
        }
        finally {
            setParam('sys_api_search_sections', $sOption);
        }
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSchema('SearchResults', $a['json']);
        $aGroup = array_values(array_filter($a['json']['groups'], function ($g) { return $g['name'] == 'bx_posts'; }))[0] ?? null;
        $this->assertNotNull($aGroup, 'the posts group, though the apps\' list leaves Posts out');
        $this->assertSame(2, $aGroup['count'], 'the post and its comment');
        $aByKind = array_column($aGroup['items'], null, 'kind');
        $this->assertSame((string)$iPost, $aByKind['content']['id']);
        $this->assertNull($aByKind['content']['profile_id']);
        $this->assertSame((string)$iCmt, $aByKind['comment']['id']);
        $this->assertNull($aByKind['comment']['profile_id']);
        // a comment's title is the start of its text, as plain text on one line
        $sTitle = $aByKind['comment']['title'];
        $this->assertStringStartsWith($sWord . ' bold and & Plenty to say here.', $sTitle);
        $this->assertSame(BxDolSearchUnified::EXCERPT_MAX, mb_strlen($sTitle));
        $this->assertStringEndsWith('…', $sTitle);

        $oSearch = BxDolSearchUnified::getInstance();
        $aQuery = $oSearch->normalize(['keyword' => $sWord, 'section' => 'bx_posts', 'comments' => 1]);
        $aPage = $aQuery;
        $aPage['per_page'] = 1;
        $aFirst = $oSearch->search($aPage, 'hits')['group'];
        $this->assertNotEmpty($aFirst['cursor']);
        $aPage['cursor'] = $aFirst['cursor'];
        $aNext = $oSearch->search($aPage, 'hits')['group'];
        $this->assertEqualsCanonicalizing(['comment', 'content'], array_column(array_merge($aFirst['items'], $aNext['items']), 'kind'));

        $aApp = $oSearch->search($aQuery, 'api');
        $aComment = array_column($aApp['group']['items'], null, 'search_kind')['comment'];
        $this->assertSame($iCmt, (int)$aComment['id']);
        $this->assertSame($sTitle, $aComment['title']);
        $this->assertStringEndsWith('#cid=' . $iCmt, $aComment['url']);

        foreach(['' => 1, '&comments=false' => 1, '&comments=true' => 2] as $sSuffix => $iCount) {
            $a = $this->http('GET', 'search?q=' . $sWord . '&section=bx_posts' . $sSuffix);
            $this->assertSame(200, $a['status']);
            $this->assertSame($iCount, $a['json']['total'], $sSuffix);
        }

        // without comments: the entries alone, in the hits and the count
        $a = $this->http('GET', 'search?q=' . $sWord . '&section=bx_persons,bx_posts&comments=false');
        $this->assertSame(200, $a['status'], $a['body']);
        $aGroup = array_values(array_filter($a['json']['groups'], function ($g) { return $g['name'] == 'bx_posts'; }))[0] ?? null;
        $this->assertSame(1, $aGroup['count']);
        $this->assertSame(['content'], array_column($aGroup['items'], 'kind'));
        $this->assertSame(0, $a['json']['query']['comments'] ?? null, 'the query says so');

        // a person: a profile, with its profile id beside its entry's id
        $oOwner = BxDolProfile::getInstance($iOwner);
        $sName = $oOwner->getDisplayName();
        $a = $this->http('GET', 'search?q=' . rawurlencode($sName) . '&section=bx_persons,bx_posts&comments=false&limit=50');
        $this->assertSame(200, $a['status'], $a['body']);
        $aPeople = array_values(array_filter($a['json']['groups'], function ($g) { return $g['name'] == 'bx_persons'; }))[0]['items'] ?? [];
        $aHit = array_values(array_filter($aPeople, function ($h) use ($iOwner) { return $h['profile_id'] === (string)$iOwner; }))[0] ?? null;
        if (!$aHit && count($aPeople) >= BxDolSearchUnified::ALL_PER_GROUP)
            $this->markTestSkipped('Other people with this name come first.');
        $this->assertNotNull($aHit, 'the person is found');
        $this->assertSame('profile', $aHit['kind']);
        $this->assertSame((string)$oOwner->getContentId(), $aHit['id']);

        // a group is a profile too, though members don't act as it
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            $iGroup = (int)BxDolDb::getInstance()->getOne("SELECT `p`.`id` FROM `sys_profiles` AS `p` INNER JOIN `bx_groups_data` AS `g` ON `g`.`id` = `p`.`content_id` WHERE `p`.`type` = 'bx_groups' AND `p`.`status` = 'active' AND `g`.`allow_view_to` = :view ORDER BY `p`.`id` LIMIT 1", ['view' => BX_DOL_PG_ALL]);
            if ($iGroup) {
                $oGroup = BxDolProfile::getInstance($iGroup);
                $a = $this->http('GET', 'search?q=' . rawurlencode($oGroup->getDisplayName()) . '&section=bx_groups');
                $this->assertSame(200, $a['status'], $a['body']);
                $aHit = array_values(array_filter($a['json']['groups'][0]['items'] ?? [], function ($h) use ($iGroup) { return $h['profile_id'] === (string)$iGroup; }))[0] ?? null;
                $this->assertNotNull($aHit, 'the group is found with its profile id');
                $this->assertSame('profile', $aHit['kind']);
                $this->assertSame((string)$oGroup->getContentId(), $aHit['id']);
            }
        }
    }

    public function testTheAppsGlobalSearchHasItsModulesAndASectionKeepsItsOwn(): void
    {
        $sOption = getParam('sys_api_search_sections');
        setParam('sys_api_search_sections', 'bx_persons');
        try {
            $o = BxDolSearchUnified::getInstance();
            $o->setApiSections(true);
            $aScope = $o->getScope($o->normalize([]));
            $this->assertNotContains('bx_posts', array_column($aScope['groups'], 'name'), 'global search: the listed modules');
            $this->assertSame(['bx_persons'], array_keys($o->getGlobalModules()), 'and the AI reader\'s choices');

            // a section's Search searches its module even when the apps' global search leaves it out
            $aQuery = $o->normalize(['section' => 'bx_posts']);
            $this->assertSame(['bx_posts'], $aQuery['section']);
            $this->assertSame('module', $o->getScope($aQuery)['scope']);
        }
        finally {
            setParam('sys_api_search_sections', $sOption);
        }
    }

    public function testExactKeywordForPublicPostOnly(): void
    {
        $iOwner = $this->seedPooledPerson();
        $sWord = 'guesttag' . bin2hex(random_bytes(4));
        $iTag = $this->post($iOwner, $sWord . ' reading club');
        $iOther = $this->post($iOwner, 'Literature club');
        $iPrivate = $this->post($iOwner, 'Reading list', BX_DOL_PG_MEONLY);
        $iText = $this->post($iOwner, 'A story about ' . $sWord);
        $oTags = BxDolMetatags::getObjectInstance('bx_posts');
        $oTags->keywordsAddOne($iTag, $sWord);
        $oTags->keywordsAddOne($iOther, $sWord);
        $oTags->keywordsAddOne($iPrivate, $sWord);
        $this->asViewer(0);
        $aParams = ['keyword' => $sWord, 'section' => 'bx_posts'];
        $oService = new BxTemplServicesSearch();
        $aTag = ['type' => 'keyword'] + $aParams;
        $sLimit = getParam('sys_per_page_search_keyword_single');
        $mOriginal = $_GET['api'] ?? null;
        try {
            unset($_GET['api']);
            setParam('sys_per_page_search_keyword_single', '2');
            $oWeb = new BxTemplSearch('bx_posts');
            $oWeb->setMetaType('keyword');
            $oWeb->setDataProcessing(true);
            $oWeb->setCustomSearchCondition(['keyword' => $sWord]);
            $aWeb = $oWeb->response();

            // Even when the newest tagged post is private, only visible hits count toward a page.
            $_GET['api'] = 1;
            $aResult = $oService->serviceSearchWindow(['params' => $aTag])[0]['data']['results'];
            setParam('sys_per_page_search_keyword_single', '1');
            $aFirst = $oService->serviceSearchWindow(['params' => $aTag])[0]['data']['results']['group'];
            $this->assertNotEmpty($aFirst['cursor']);
            $aTag['cursor'] = $aFirst['cursor'];
            $aSecond = $oService->serviceSearchWindow(['params' => $aTag])[0]['data']['results']['group'];
        } finally {
            setParam('sys_per_page_search_keyword_single', $sLimit);
            if ($mOriginal === null)
                unset($_GET['api']);
            else
                $_GET['api'] = $mOriginal;
        }

        $this->assertSame([$iOther, $iTag], array_map('intval', array_column($aWeb['bx_posts'], 'id')));
        $this->assertSame([$iOther, $iTag], array_map('intval', array_column($aResult['group']['items'], 'id')));
        $this->assertSame(2, $aResult['group']['count']);
        $this->assertCount(1, $aFirst['items']);
        $this->assertCount(1, $aSecond['items']);
        $this->assertSame('', $aSecond['cursor']);
        $this->assertSame([$iOther, $iTag], [(int)$aFirst['items'][0]['id'], (int)$aSecond['items'][0]['id']]);
        [$aPosts] = $this->found($aParams, 0);
        $this->assertContains($iText, $aPosts);
        $this->assertNotContains($iPrivate, $aPosts);
    }

    public function testGuestTagAndGlobalSectionsAreIndependentOfCacheOrder(): void
    {
        $oDb = BxDolDb::getInstance();
        $sCache = getParam('sys_db_cache_enable');
        try {
            setParam('sys_db_cache_enable', 'on');
            $oDb->cleanCache('sys_objects_search');
            $aAll = BxDolSearch::getSections();
            $aGlobal = array_filter($aAll, static function($aSection) {
                return !empty($aSection['GlobalSearch']);
            });
            $this->assertSame($aGlobal, BxDolSearch::getSections(true));

            $oDb->cleanCache('sys_objects_search');
            $this->assertSame($aGlobal, BxDolSearch::getSections(true));
            $this->assertSame($aAll, BxDolSearch::getSections());
        } finally {
            $oDb->cleanCache('sys_objects_search');
            setParam('sys_db_cache_enable', $sCache);
        }
    }

    public function testGuestHashtagsIgnoreTheAppTextSectionList(): void
    {
        $iOwner = $this->seedPooledPerson();
        $sWord = 'exacttag' . bin2hex(random_bytes(4));
        $oTags = BxDolMetatags::getObjectInstance('bx_posts');
        foreach (['First', 'Second'] as $sTitle)
            $oTags->keywordsAddOne($this->post($iOwner, $sTitle . ' ' . $sWord), $sWord);

        $this->asViewer(0);
        $sSections = getParam('sys_api_search_sections');
        $sLimit = getParam('sys_per_page_search_keyword_plural');
        $sSingle = getParam('sys_per_page_search_keyword_single');
        $aGet = $_GET;
        try {
            $_GET['api'] = 1;
            setParam('sys_api_search_sections', 'bx_persons');
            setParam('sys_per_page_search_keyword_plural', '1');
            setParam('sys_per_page_search_keyword_single', '2');
            $oService = new BxTemplServicesSearch();
            $aTag = $oService->serviceSearchWindow(['params' => ['keyword' => $sWord, 'type' => 'keyword']])[0]['data']['results'];
            $aTab = $oService->serviceSearchWindow(['params' => ['keyword' => $sWord, 'type' => 'keyword', 'tab' => 'bx_posts']])[0]['data']['results'];
            $this->assertCount(2, $aTab['group']['items']);
            $aText = $oService->serviceSearchWindow(['params' => ['keyword' => $sWord]])[0]['data']['results'];
            $aGroups = array_column($aTag['groups'], null, 'name');
            $this->assertCount(1, $aGroups['bx_posts']['items']);
            $this->assertSame(2, $aGroups['bx_posts']['count']);
            $this->assertNotContains('bx_posts', array_column($aText['groups'], 'name'));
        } finally {
            $_GET = $aGet;
            setParam('sys_api_search_sections', $sSections);
            setParam('sys_per_page_search_keyword_plural', $sLimit);
            setParam('sys_per_page_search_keyword_single', $sSingle);
        }
    }

    public function testGuestTagPagesIncludeReadableContextsAndSkipPrivateRows(): void
    {
        $iOwner = $this->seedPooledPerson();
        $this->asViewer($iOwner);
        $iPublic = $this->seedGroup($iOwner);
        $iSecret = $this->seedGroup($iOwner, 's');
        $sWord = 'contexttag' . bin2hex(random_bytes(4));
        $aIds = [];
        foreach ([BX_DOL_PG_ALL, -$iPublic, -$iSecret, BX_DOL_PG_MEONLY, BX_DOL_PG_ALL] as $i => $iPrivacy) {
            $aIds[$i] = $this->post($iOwner, 'Reading club ' . $i, $iPrivacy);
            BxDolMetatags::getObjectInstance('bx_posts')->keywordsAddOne($aIds[$i], $sWord);
        }
        $this->asViewer(0);
        $aGet = $_GET;
        try {
            unset($_GET['api']);
            $_GET['per_page'] = 2;
            foreach ([0 => [$aIds[4], $aIds[1]], 4 => [$aIds[0]]] as $iStart => $aExpected) {
                $_GET['start'] = $iStart;
                $oWeb = new BxTemplSearch('bx_posts');
                $oWeb->setMetaType('keyword');
                $oWeb->setDataProcessing(true);
                $oWeb->setCustomSearchCondition(['keyword' => $sWord]);
                $this->assertSame($aExpected, array_map('intval', array_column($oWeb->response()['bx_posts'], 'id')));
            }

            $_GET = ['api' => 1];
            $aParams = ['type' => 'keyword', 'section' => 'bx_posts', 'keyword' => $sWord, 'per_page' => 2];
            $oService = new BxTemplServicesSearch();
            $aFirst = $oService->serviceSearchWindow(['params' => $aParams])[0]['data']['results']['group'];
            $this->assertSame([$aIds[4], $aIds[1]], array_map('intval', array_column($aFirst['items'], 'id')));
            $this->assertSame(3, $aFirst['count']);
            $aParams['cursor'] = $aFirst['cursor'];
            $aNext = $oService->serviceSearchWindow(['params' => $aParams])[0]['data']['results']['group'];
            $this->assertSame([$aIds[0]], array_map('intval', array_column($aNext['items'], 'id')));
        } finally {
            $_GET = $aGet;
        }

    }

    public function testTheAiFillsTheModuleAndTheDatesOnlyWhenAModelIsOn(): void
    {
        $o = BxDolSearchUnified::getInstance();
        $aQuery = $o->normalize(['keyword' => 'posts about gardens in january 2026']);

        // no judge model (as installed): the words as typed
        $GLOBALS['bxDolClasses']['BxDolAiSearchParser'] = new SearchWindowTestParser(false);
        $this->assertSame($aQuery, BxTemplServicesSearch::applySearchAi($aQuery, true));

        // a model (mocked: the parser's answer for those words) fills the chips, and leaves a chosen module alone
        $GLOBALS['bxDolClasses']['BxDolAiSearchParser'] = new SearchWindowTestParser(true);
        $a = BxTemplServicesSearch::applySearchAi($aQuery, true);
        $this->assertSame(['gardens', ['bx_posts'], '2026-01-01', '2026-01-31', 'created'], [$a['keyword'], $a['section'], $a['date_from'], $a['date_to'], $a['date_field']]);
        $this->assertSame($aQuery, BxTemplServicesSearch::applySearchAi($aQuery, false), 'not asked');
        $aChosen = $o->normalize(['keyword' => 'gardens', 'section' => 'bx_posts']);
        $this->assertSame($aChosen, BxTemplServicesSearch::applySearchAi($aChosen, true));
    }

    public function testExploreIsTheSearchPage(): void
    {
        $aBlock = BxDolDb::getInstance()->getRow("SELECT `active`, `active_api`, `order`, `content` FROM `sys_pages_blocks` WHERE `object` = 'sys_explore' AND `module` = 'system' AND `title_system` = '_sys_page_block_title_system_search_window'");
        $this->assertNotEmpty($aBlock, 'Explore has the search block (install SQL, migration 2026112593)');
        $this->assertSame(['1', '1', '0'], [(string)$aBlock['active'], (string)$aBlock['active_api'], (string)$aBlock['order']], 'on for the site and the apps, first');

        // a tab for everyone, second after Home (migration 2026112596)
        $aTab = BxDolDb::getInstance()->getRow("SELECT `visible_for_levels`, `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_tabbar' AND `name` = 'explore'");
        if ($aTab)
            $this->assertSame(['2147483647', '2'], [(string)$aTab['visible_for_levels'], (string)$aTab['order']]);

        // the apps get the window with the page's query; the site the window in Explore mode
        $_GET['api'] = 1;
        $_GET['keyword'] = 'garden';
        try {
            $aBlocks = (new BxTemplServicesSearch())->serviceGetBlockSearchWindow();
        }
        finally {
            unset($_GET['api'], $_GET['keyword']);
        }
        $this->assertSame('static', $aBlocks[0]['type'] ?? '', 'older apps draw nothing for an element they lack');
        $this->assertEquals(['element' => 'search_window', 'mode' => 'explore', 'query' => (object)['keyword' => 'garden'], 'focus' => 0], $aBlocks[0]['data']);

        $sHtml = (new BxTemplServicesSearch())->serviceGetBlockSearchWindow();
        $this->assertStringContainsString('data-mode="explore"', $sHtml);
        $this->assertStringNotContainsString('bx-search-window-hint', $sHtml, 'Explore shows its featured blocks until a search, not a hint');

        // the page is the search: no section Search of its own (the system's "Pages" search is in the apps' sections)
        $oSearch = BxDolSearchUnified::getInstance();
        $oSearch->setApiSections(true);
        try {
            $this->assertSame([], BxDolPage::getObjectInstanceByURI('explore')->getSearchAction());
        }
        finally {
            $oSearch->setApiSections(false);
        }
    }

    public function testAPageSearchesItsSectionUnlessTheSectionTurnedItOff(): void
    {
        $oPage = BxDolPage::getObjectInstanceByURI('posts-home');
        if (!$oPage || $oPage->getSection() === '')
            $this->markTestSkipped('Posts home is in no section on this site.');

        $this->asViewer(0);
        $aSearch = $oPage->getSearchAction();
        $this->assertSame(['bx_posts', 0, 0], [$aSearch['section'] ?? '', $aSearch['context'] ?? 0, $aSearch['author'] ?? 0]);
        $this->assertNotSame('', $aSearch['title']);

        $sSection = $oPage->getSection();
        $aRow = BxDolPageQuery::getSection($sSection);
        try {
            BxDolPageQuery::setSection($sSection, 'bx_posts', ['search' => 0]);
            $this->assertFalse(BxDolPage::getObjectInstanceByURI('posts-home')->isSectionSearch());
            $this->assertSame([], BxDolPage::getObjectInstanceByURI('posts-home')->getSearchAction());
        }
        finally {
            if ($aRow)
                BxDolPageQuery::setSection($sSection, 'bx_posts', ['search' => (int)($aRow['search'] ?? 1)]);
            else
                BxDolDb::getInstance()->query("DELETE FROM `sys_pages_sections` WHERE `object` = :object", ['object' => $sSection]);
            BxDolDb::getInstance()->cleanMemory('sys_pages_sections');
        }
    }
}

/**
 * The search parser with a judge model or without one, answering as a model would for "posts about gardens in january 2026".
 */
class SearchWindowTestParser extends BxDolAiSearchParser
{
    protected $_bOn;

    public function __construct($bOn)
    {
        $this->_bOn = $bOn;
    }

    public function isAvailable(): bool
    {
        return $this->_bOn;
    }

    public function parse(string $sQuery, array $aOptions = []): array
    {
        return [
            'query' => $sQuery,
            'keyword' => 'gardens',
            'section' => isset($aOptions['sections']['bx_posts']) ? 'bx_posts' : '',
            'section_title' => '',
            'date' => ['field' => 'created', 'mode' => 'absolute', 'anchor' => '', 'from' => '2026-01-01', 'to' => '2026-01-31'],
            'confidence' => ['section' => 1, 'date' => 1, 'keyword' => 1],
            'judge' => ['model' => 'mock', 'ms' => 0, 'usage' => []],
        ];
    }
}
