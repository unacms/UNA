<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Reactions settings: mode (solo / few / many), default reaction, reactions per person
 * and free-picked emoji, which are stored as e_<hex> codes.
 */
#[Group('integration')]
class ReactionsModesTest extends BxDolIntegrationTestCase
{
    private const SYSTEM = 'bx_timeline_reactions';
    private const OPTIONS = ['sys_vote_reactions_mode', 'sys_vote_reactions_default', 'sys_vote_reactions_per_user', 'sys_vote_reactions_split_counters', 'sys_vote_reactions_display'];

    private array $_aOptionsBackup = [];
    private int $_iEventId = 0;
    /** The test member's reactions to the event before the test, given back in tearDown. */
    private array $_aReactionsBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::OPTIONS as $sName)
            $this->_aOptionsBackup[$sName] = getParam($sName);
    }

    protected function tearDown(): void
    {
        unset($_GET['value'], $_GET['reaction']);

        if ($this->_iEventId && ($oVote = $this->reactions($this->_iEventId))) {
            $iAuthorId = bx_get_logged_profile_id();
            foreach ($oVote->getReactionsBy($this->_iEventId, $iAuthorId) as $sReaction)
                $oVote->vote(['reaction' => $sReaction]);

            //--- Give back what the member had before the test, in a mode that takes any of it.
            $this->configure('many', 'like', 5);
            $oVote = $this->reactions($this->_iEventId);
            foreach ($this->_aReactionsBackup as $sReaction)
                $oVote->vote(['reaction' => $sReaction]);
        }

        foreach ($this->_aOptionsBackup as $sName => $sValue)
            setParam($sName, $sValue);

        parent::tearDown();
    }

    private function configure(string $sMode, string $sDefault = 'like', int $iPerUser = 1): void
    {
        setParam('sys_vote_reactions_mode', $sMode);
        setParam('sys_vote_reactions_default', $sDefault);
        setParam('sys_vote_reactions_per_user', (string)$iPerUser);
    }

    /**
     * A fresh instance: settings are read in the constructor and instances are cached.
     */
    private function reactions(int $iObjectId = 1): ?BxDolVoteReactions
    {
        if (!BxDolVote::getObjectInstance(self::SYSTEM, $iObjectId, false))
            return null;

        unset($GLOBALS['bxDolClasses']['BxDolVote!' . self::SYSTEM . $iObjectId]);
        $oVote = BxDolVote::getObjectInstance(self::SYSTEM, $iObjectId);

        return $oVote instanceof BxDolVoteReactions ? $oVote : null;
    }

    private function reactionsOrSkip(int $iObjectId = 1): BxDolVoteReactions
    {
        $oVote = $this->reactions($iObjectId);
        if (!$oVote)
            $this->markTestSkipped(self::SYSTEM . ' is not installed.');

        return $oVote;
    }

    public function testSettingsHaveTheirOwnSection(): void
    {
        $oDb = BxDolDb::getInstance();
        $aCategory = $oDb->getRow("SELECT `id`, `caption`, `hidden` FROM `sys_options_categories` WHERE `name` = 'reactions'");
        $this->assertNotEmpty($aCategory, 'Studio > Settings > Global has a Reactions section');
        $this->assertSame(0, (int)$aCategory['hidden']);
        $this->assertNotSame($aCategory['caption'], _t($aCategory['caption']), 'the section has a title');

        $aOptions = $oDb->getPairs("SELECT `name`, `category_id` FROM `sys_options` WHERE `name` IN ('" . implode("', '", self::OPTIONS) . "')", 'name', 'category_id');
        $this->assertSame(self::OPTIONS, array_keys(array_intersect_key(array_flip(self::OPTIONS), $aOptions)), 'all reaction options exist');
        foreach ($aOptions as $sName => $iCategoryId)
            $this->assertSame((int)$aCategory['id'], (int)$iCategoryId, $sName . ' is in the Reactions section');
    }

    public function testWebCounterFollowsSplitSetting(): void
    {
        $oVote = $this->memberOnEventOrSkip('few', 1);
        $sWrapper = 'counter-wrapper-' . BX_DOL_VOTE_TYPE_REACTIONS . '-';

        setParam('sys_vote_reactions_split_counters', 'on');
        $oVote = $this->reactionsOrSkip($this->_iEventId);
        $this->assertStringContainsString($sWrapper . 'divided', $oVote->getCounter(), 'Split counters: a counter per reaction.');
        $this->assertStringContainsString($sWrapper . 'divided', $oVote->getCounter(['show_counter_style' => 'compound']));

        setParam('sys_vote_reactions_split_counters', '');
        $oVote = $this->reactionsOrSkip($this->_iEventId);
        $this->assertStringContainsString($sWrapper . 'compound', $oVote->getCounter(), 'One total, as NEO shows it.');
        $this->assertStringContainsString($sWrapper . 'compound', $oVote->getCounter(['show_counter_style' => 'divided']));

        $this->assertStringNotContainsString($sWrapper . 'compound', $oVote->getCounter(['show_counter_style' => 'simple']), 'A simple counter stays simple.');
    }

    public function testDisplaySettingControlsWebAndApiReactions(): void
    {
        setParam('sys_vote_reactions_display', 'icon');
        $oVote = $this->reactionsOrSkip();
        $aOptions = $oVote->getOptionsAPI();
        $this->assertSame('icon', $oVote->getDisplay());
        $this->assertSame('icon', $aOptions['display']);
        $aByName = array_column($aOptions['items'], null, 'name');
        $this->assertSame('icon', $aByName['like']['use']);
        $this->assertSame('thumbs-up', $aByName['like']['icon']);
        $this->assertSame('laugh', $aByName['joy']['icon']);
        $this->assertSame('smile', $aByName['surprise']['icon']);
        $this->assertSame('frown', $aByName['sadness']['icon']);
        $this->assertSame('#2563eb', $aByName['like']['color']);
        $this->assertSame('#60a5fa', $aByName['like']['color_dark']);
        $this->assertSame('#e11d48', $aByName['love']['color']);
        $this->assertSame('#fb7185', $aByName['love']['color_dark']);
        $this->assertSame('#d97706', $aByName['joy']['color']);
        $this->assertSame('#fbbf24', $aByName['joy']['color_dark']);
        $this->assertSame('#7c3aed', $aByName['surprise']['color']);
        $this->assertSame('#a78bfa', $aByName['surprise']['color_dark']);
        $this->assertSame('#0284c7', $aByName['sadness']['color']);
        $this->assertSame('#38bdf8', $aByName['sadness']['color_dark']);
        $this->assertSame('#dc2626', $aByName['anger']['color']);
        $this->assertSame('#f87171', $aByName['anger']['color_dark']);
        $this->assertArrayNotHasKey('image', $aByName['like'], 'Unused custom SVG image is omitted in icon mode.');

        setParam('sys_vote_reactions_display', 'emoji');
        $oVote = $this->reactionsOrSkip();
        $aOptions = $oVote->getOptionsAPI();
        $this->assertSame('emoji', $aOptions['display']);
        $aByName = array_column($aOptions['items'], null, 'name');
        $this->assertSame('emoji', $aByName['like']['use']);
        $this->assertNotEmpty($aByName['like']['emoji']);

        setParam('sys_vote_reactions_display', 'custom');
        $oVote = $this->reactionsOrSkip();
        $aOptions = $oVote->getOptionsAPI();
        $this->assertSame('custom', $aOptions['display']);
        $aByName = array_column($aOptions['items'], null, 'name');
        $aRaw = $oVote->getReaction('like');
        $this->assertSame($aRaw['use'], $aByName['like']['use']);
    }

    public function testEmojiValidation(): void
    {
        foreach (['😀', '❤️', '👍🏽', '🏳️‍🌈', '1️⃣', '🇺🇦'] as $sEmoji)
            $this->assertTrue(BxDolVoteReactions::isEmoji($sEmoji), $sEmoji . ' is an emoji.');

        foreach (['', 'a', 'like', '😀😀', '<b>', '😀 '] as $sText)
            $this->assertFalse(BxDolVoteReactions::isEmoji($sText), '"' . $sText . '" is not one emoji.');
    }

    public function testEmojiCodeRoundTrip(): void
    {
        $this->assertSame('e_1f600', BxDolVoteReactions::encodeEmoji('😀'));
        $this->assertSame('e_2764_fe0f', BxDolVoteReactions::encodeEmoji('❤️'));
        $this->assertSame('❤️', BxDolVoteReactions::decodeEmoji('e_2764_fe0f'));

        foreach (['e_', 'e_zz', 'e_61', 'like', 'e_d800', 'e_110000'] as $sCode)
            $this->assertFalse(BxDolVoteReactions::decodeEmoji($sCode), $sCode . ' is not an emoji code.');
    }

    public function testFewModeTakesOnlyListedReactions(): void
    {
        $this->configure('few');
        $oVote = $this->reactionsOrSkip();

        $this->assertSame('like', $oVote->normalizeReaction('like'));
        $this->assertFalse($oVote->normalizeReaction('😀'));
        $this->assertFalse($oVote->normalizeReaction('e_1f600'));
        $this->assertFalse($oVote->normalizeReaction('nope'));
    }

    public function testManyModeTakesAnyEmoji(): void
    {
        $this->configure('many');
        $oVote = $this->reactionsOrSkip();

        $this->assertSame('e_1f600', $oVote->normalizeReaction('😀'));
        $this->assertSame('e_1f600', $oVote->normalizeReaction('e_1f600'));
        $this->assertSame('like', $oVote->normalizeReaction('👍'), 'An emoji on the list is that reaction.');
        $this->assertFalse($oVote->normalizeReaction('text'));
        $this->assertFalse($oVote->normalizeReaction('👨‍👩‍👧‍👦'), 'Codes longer than the column are refused.');

        $aReaction = $oVote->getReaction('e_1f600');
        $this->assertIsArray($aReaction);
        $this->assertSame('😀', $aReaction['emoji']);
    }

    public function testOnlyManyModeOffersTheSearchableCatalog(): void
    {
        foreach(['few', 'solo', 'many'] as $sMode) {
            $this->configure($sMode, 'like');
            $sPopup = $this->reactionsOrSkip()->_getDoVotePopup();
            $this->assertSame($sMode === 'many', str_contains($sPopup, 'bx-reaction-picker'));
            $this->assertSame($sMode === 'many', str_contains($sPopup, 'reaction-emoji.json'));
        }
    }

    public function testPickerCatalogUsesSupportedEmojiAndTranslatedGroups(): void
    {
        $this->configure('many');
        $oVote = $this->reactionsOrSkip();
        $sPopup = $oVote->_getDoVotePopup();
        $aGroups = json_decode(file_get_contents(BX_DIRECTORY_PATH_ROOT . 'inc/js/reaction-emoji.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($aGroups);
        foreach($aGroups as $aGroup) {
            $this->assertStringContainsString('data-group="' . $aGroup['id'] . '"', $sPopup);
            $this->assertNotEmpty($aGroup['emojis']);
            foreach($aGroup['emojis'] as [$sEmoji, $sName]) {
                $this->assertNotEmpty($sName);
                $this->assertNotFalse($oVote->normalizeReaction($sEmoji), $sName);
            }
        }
    }

    public function testPickerIncludesPersonalSelectionAndLimit(): void
    {
        $oVote = $this->memberOnEventOrSkip('many', 2);
        $this->assertSame(0, (int)$oVote->vote(['reaction' => 'love'])['code']);
        $this->assertSame(0, (int)$oVote->vote(['reaction' => '🚀'])['code']);
        $sPopup = $oVote->_getDoVotePopup();
        $this->assertStringContainsString('data-full="1"', $sPopup);
        $this->assertStringContainsString('bx-vr-do-chosen', $sPopup);
        $this->assertStringContainsString(_t('_vote_err_reactions_limit', 2), $sPopup);
        $this->assertSame(1, preg_match('/data-chosen="([^"]+)"/', $sPopup, $aMatches));
        $this->assertContains('🚀', json_decode(html_entity_decode($aMatches[1]), true));
        $this->assertSame(0, (int)$oVote->vote(['reaction' => 'love'])['code']);
        $this->assertStringContainsString('data-full="0"', $oVote->_getDoVotePopup());

        $this->configure('many', 'like', 1);
        $this->assertStringContainsString('data-full="0"', $this->reactionsOrSkip($this->_iEventId)->_getDoVotePopup());
    }

    public function testSoloModeKeepsOnlyTheDefault(): void
    {
        $this->configure('solo', 'love');
        $oVote = $this->reactionsOrSkip();

        $this->assertSame('solo', $oVote->getMode());
        $this->assertSame('love', $oVote->getDefaultReaction());
        $this->assertSame(1, $oVote->getPerUser());
        $this->assertSame('love', $oVote->normalizeReaction('love'));
        $this->assertFalse($oVote->normalizeReaction('like'));
    }

    public function testUnknownDefaultMeansNone(): void
    {
        $this->configure('few', 'no_such_reaction');
        $this->assertSame('', $this->reactionsOrSkip()->getDefaultReaction());
    }

    /**
     * The test member on the latest timeline event, with their reactions to it set aside (tearDown gives them back),
     * in the given mode.
     */
    private function memberOnEventOrSkip(string $sMode, int $iPerUser): BxDolVoteReactions
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $iEventId = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `bx_timeline_events` WHERE `active` = 1 ORDER BY `id` DESC LIMIT 1");
        if (!$iEventId)
            $this->markTestSkipped('There are no timeline events to react to.');

        $this->bxLoginAsUser();
        $this->configure($sMode, 'like', $iPerUser);
        $oVote = $this->reactionsOrSkip($iEventId);
        if (!$oVote->isAllowedVote())
            $this->markTestSkipped('The test user may not react to timeline events: ' . strip_tags((string)$oVote->msgErrAllowedVote()));

        $this->_iEventId = $iEventId;
        $this->_aReactionsBackup = $oVote->getReactionsBy($iEventId, bx_get_logged_profile_id());
        foreach ($this->_aReactionsBackup as $sReaction)
            $oVote->vote(['reaction' => $sReaction]);

        return $oVote;
    }

    /**
     * The reaction a classic web request (`actionVote`) asks for, as `_getVoteData` reads it, or false.
     */
    private function webVoteReaction(BxDolVoteReactions $oVote, string $sReaction)
    {
        $_GET['value'] = '1';
        $_GET['reaction'] = $sReaction;
        $aData = (new ReflectionMethod($oVote, '_getVoteData'))->invoke($oVote);

        return $aData === false ? false : $aData['reaction'];
    }

    public function testWebTakesBackLeftoverReaction(): void
    {
        $oVote = $this->memberOnEventOrSkip('many', 2);
        $this->assertSame(0, (int)$oVote->vote(['reaction' => '😀'])['code']);

        //--- Few mode no longer offers the emoji, but its owner can still send it back to take it back.
        $this->configure('few', 'like', 2);
        $oVote = $this->reactionsOrSkip($this->_iEventId);
        $this->assertSame('e_1f600', $this->webVoteReaction($oVote, 'e_1f600'));
        $this->assertSame('e_1f600', $this->webVoteReaction($oVote, '😀'));
        $this->assertFalse($this->webVoteReaction($oVote, 'e_1f602'), 'An emoji one does not have is refused.');
        $this->assertSame('love', $this->webVoteReaction($oVote, 'love'));

        $aResult = $oVote->vote(['reaction' => $this->webVoteReaction($oVote, 'e_1f600')]);
        $this->assertSame(0, (int)$aResult['code']);
        $this->assertSame([], $aResult['api']['reactions']);
    }

    public function testMemberReactionsWithLimitAndReplace(): void
    {
        //--- Two reactions allowed: both stay, a third is refused, giving one again takes it back.
        $oVote = $this->memberOnEventOrSkip('many', 2);

        $this->assertSame(0, (int)$oVote->vote(['reaction' => 'like'])['code']);
        $aResult = $oVote->vote(['reaction' => '😀']);
        $this->assertSame(0, (int)$aResult['code']);
        $this->assertSame(['like', 'e_1f600'], $aResult['api']['reactions']);
        $this->assertSame(1, (int)$aResult['api']['counter']['count_e_1f600']);

        $aResult = $oVote->vote(['reaction' => 'love']);
        $this->assertSame(BX_DOL_OBJECT_ERR_DUPLICATE, (int)$aResult['code']);

        $aResult = $oVote->vote(['reaction' => 'e_1f600']);
        $this->assertSame(0, (int)$aResult['code']);
        $this->assertSame(['like'], $aResult['api']['reactions']);

        //--- One reaction allowed: a new one replaces the old one.
        $this->configure('few', 'like', 1);
        $oVote = $this->reactionsOrSkip($this->_iEventId);

        $aResult = $oVote->vote(['reaction' => 'love']);
        $this->assertSame(0, (int)$aResult['code']);
        $this->assertSame(['love'], $aResult['api']['reactions']);
        $this->assertSame('love', $aResult['api']['reaction']);

        //--- Few mode refuses a free emoji.
        $this->assertSame(BX_DOL_OBJECT_ERR_WRONG_DATE, (int)$oVote->vote(['reaction' => '😀'])['code']);

        //--- Reactions the settings no longer offer can still be taken back.
        $this->configure('many', 'like', 2);
        $oVote = $this->reactionsOrSkip($this->_iEventId);
        $this->assertSame(['love', 'e_1f600'], $oVote->vote(['reaction' => '😀'])['api']['reactions']);

        $this->configure('solo', 'like');
        $oVote = $this->reactionsOrSkip($this->_iEventId);
        $this->assertSame(BX_DOL_OBJECT_ERR_WRONG_DATE, (int)$oVote->vote(['reaction' => 'e_1f602'])['code'], 'An emoji one does not have is refused.');

        $aResult = $oVote->vote(['reaction' => 'e_1f600']);
        $this->assertSame(0, (int)$aResult['code']);
        $this->assertSame(['love'], $aResult['api']['reactions']);

        $aResult = $oVote->vote(['reaction' => 'love']);
        $this->assertSame(0, (int)$aResult['code'], 'Solo mode with "like" still takes back "love".');
        $this->assertSame([], $aResult['api']['reactions']);
    }
}
