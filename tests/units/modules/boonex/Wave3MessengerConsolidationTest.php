<?php

/**
 * Wave 3 UI Consolidation tests: UNA Messenger nav menus, conversation lists,
 * popups, global CSS leak prevention, and NEO Messenger/Chat parity.
 */
class Wave3MessengerConsolidationTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testUnaMessengerNavMenusUseCanonicalNonInvertedDom(): void
    {
        $sNav = self::read('modules/boonex/messenger/template/menu_vertical_more_less_bx_messenger_nav_menu.html');
        $this->assertStringContainsString('flex flex-col gap-1', $sNav, 'Messenger nav uses 4px vertical gap.');
        $this->assertStringNotContainsString('space-y-2', $sNav, 'Legacy 8px space-y-2 gap removed.');
        $this->assertStringContainsString('rounded-xl', $sNav, 'Messenger nav rows use 12px corners.');
        $this->assertMatchesRegularExpression('/<div class="bx-menu-item-cnt bx-stl-mil-wo-gaps">\s*<a /s', $sNav, 'DOM order is div > a (not inverted a > div).');
        $this->assertStringContainsString('bx-messenger-unread-badge', $sNav);
        $this->assertStringContainsString('ms-auto', $sNav);

        $sGroups = self::read('modules/boonex/messenger/template/menu_profile_followings_bx_messenger_groups_menu.html');
        $this->assertStringContainsString('flex flex-col gap-1', $sGroups);
        $this->assertMatchesRegularExpression('/<div class="bx-menu-item-link bx-stl-mil-wo-gaps rounded-xl">\s*<a /s', $sGroups, 'Groups menu DOM is div > a.');

        $sSub = self::read('modules/boonex/messenger/template/menu_profile_followings_bx_messenger_groups_menu_subitems.html');
        $this->assertStringContainsString('flex flex-col gap-1', $sSub);
        $this->assertMatchesRegularExpression('/<div class="bx-menu-item-cnt bx-stl-mil-wo-gaps rounded-xl">\s*<a /s', $sSub, 'Groups subitems DOM is div > a.');

        $sGroupItem = self::read('modules/boonex/messenger/template/groups-list-item.html');
        $this->assertMatchesRegularExpression('/<div class="bx-menu-item-cnt bx-stl-mil-wo-gaps rounded-xl">\s*<a /s', $sGroupItem, 'Group list item DOM is div > a.');
    }

    public function testUnaMessengerHasNoGlobalBorderRadiusLeakOrPopupTypo(): void
    {
        $sMainCss = self::read('modules/boonex/messenger/template/css/tailwind/components/main.css');
        $this->assertDoesNotMatchRegularExpression('/^section \.bx-db-container\s*\{/m', $sMainCss, 'Unscoped global section .bx-db-container border-radius: 0 leak is removed.');
        $this->assertStringContainsString('.bx-messenger-main-columns-block section .bx-db-container', $sMainCss);

        $sPopup = self::read('modules/boonex/messenger/template/popup-menu-item.html');
        $this->assertStringNotContainsString(' lex ', $sPopup, 'Fixed lex -> flex typo.');
        $this->assertStringNotContainsString('title="__title__"', $sPopup, 'No redundant OS tooltip on visible label.');
        $this->assertStringContainsString('rounded-xl', $sPopup);
        $this->assertStringContainsString('w-8 h-8 rounded-full', $sPopup);
        $this->assertStringContainsString('min-h-[2.75rem]', $sPopup);

        $sJotItem = self::read('modules/boonex/messenger/template/menu_custom_item_bx_messenger_jot_menu.html');
        $this->assertStringContainsString('bx-stl-mii', $sJotItem);
        $this->assertStringNotContainsString('bx-stl-mii-sm', $sJotItem);
        $this->assertStringNotContainsString('title="__title_attr__"', $sJotItem);
    }

    public function testUnaMessengerUsesSoftAccentActiveRedUnreadBadgesAndSlidingHighlight(): void
    {
        $sMenuCol = self::read('modules/boonex/messenger/template/css/tailwind/components/menu-column.css');
        $sLotBriefs = self::read('modules/boonex/messenger/template/css/tailwind/components/lot-briefs.css');
        $sTalksList = self::read('modules/boonex/messenger/template/css/tailwind/components/talks-list.css');
        $sNavGroups = self::read('modules/boonex/messenger/template/nav-groups-menu.html');
        $sLotsHtml = self::read('modules/boonex/messenger/template/lots-briefs.html');
        $sJs = self::read('modules/boonex/messenger/js/messenger.js');
        $sNavJs = self::read('modules/boonex/messenger/js/nav-menu.js');
        $sJotMenuJs = self::read('modules/boonex/messenger/js/jot-menu.js');

        // Soft-accent active state + solid accent 32x32 icon circle in nav; red unread attention badges.
        $this->assertStringContainsString('bg-blue-200/60 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 font-medium', $sMenuCol);
        $this->assertStringContainsString('bg-blue-600 dark:bg-blue-500 text-white', $sMenuCol);
        $this->assertStringContainsString('bg-red-600 text-white', $sMenuCol);
        $this->assertStringNotContainsString('dark:bg-gray-900', $sMenuCol);

        // Conversation rows: inset rounded-xl, soft accent active fill (no solid bg-blue-600), red unread & neutral muted pills.
        $this->assertStringNotContainsString('@apply bg-blue-600', $sLotBriefs, 'Conversation active row no longer uses solid bg-blue-600.');
        $this->assertStringContainsString('@apply bg-blue-200/60 dark:bg-blue-900/60;', $sLotBriefs);
        $this->assertStringContainsString('@apply text-blue-700 dark:text-blue-300 font-medium;', $sLotBriefs);
        $this->assertStringContainsString('bg-red-600 text-white', $sLotBriefs);
        $this->assertStringContainsString('.bx-messenger-jots-snip.muted-lot .bx-messenger-jots-snip-info-bubble', $sLotBriefs);
        $this->assertStringContainsString('tabular-nums', $sLotBriefs);

        $this->assertStringNotContainsString('bg-red-400', $sNavGroups, 'Legacy bg-red-400 text-gray-800 unread badge removed.');
        $this->assertStringContainsString('bg-red-600 text-white', $sNavGroups);

        $this->assertStringContainsString('rounded-xl', $sLotsHtml);
        $this->assertStringContainsString('__count__', $sLotsHtml);

        // Sliding hover highlight & synchronized 150ms cubic-bezier(0.22, 1, 0.36, 1) motion.
        $this->assertStringContainsString('flex flex-col gap-1 p-2', $sTalksList);
        $this->assertStringContainsString('.bx-messenger-items-list > ul.bx-menu-highlight-list::before', $sTalksList);
        $this->assertStringContainsString('150ms cubic-bezier(0.22, 1, 0.36, 1)', $sTalksList);
        $this->assertStringContainsString('bx_menu_highlight_list', $sJs);
        $this->assertStringContainsString('bx-menu-item-active', $sJs);
        $this->assertStringContainsString('bx-menu-item-active', $sNavJs);
        $this->assertStringContainsString('bx_menu_highlight', $sJotMenuJs);
    }

    public function testUnaMessengerPhpDefaultsInboxActiveAndPrefetchesMutedLots(): void
    {
        $sMainMenu = self::read('modules/boonex/messenger/classes/BxMessengerMainMenu.php');
        $sDb = self::read('modules/boonex/messenger/classes/BxMessengerDb.php');
        $sTemplate = self::read('modules/boonex/messenger/classes/BxMessengerTemplate.php');
        $sServices = self::read('modules/boonex/messenger/classes/BxMessengerServices.php');

        $this->assertStringContainsString("\$this->setSelected(\$this->_sModule, 'inbox');", $sMainMenu);
        $this->assertStringContainsString('public function getMutedLots($iProfileId, $aLotIds)', $sDb);
        $this->assertStringContainsString("'allowed_classes' => false", $sDb);
        $this->assertStringContainsString('getMutedLots($iProfileId, $aLotIds)', $sTemplate);
        $this->assertStringContainsString("'muted-lot'", $sTemplate);
        $this->assertStringContainsString("'muted' => \$this->_isMutedLot(", $sServices);
    }

    public function testNeoMessengerAndChatMatchWave3CanonicalSpec(): void
    {
        $sConvoItem = self::read('neo/packages/app/components/elements/chat/parts/convos-list-item.tsx');
        $sConvoList = self::read('neo/packages/app/components/elements/chat/parts/convos-list.tsx');
        $sHeaders = self::read('neo/packages/app/components/elements/messenger/parts/headers.tsx');
        $sItemJot = self::read('neo/packages/app/components/elements/messenger/parts/item-jot.tsx');
        $sConvoSettings = self::read('neo/packages/app/components/elements/messenger/parts/convo-settings.tsx');
        $sConvoFiles = self::read('neo/packages/app/components/elements/messenger/parts/convo-files.tsx');
        $sItemConvo = self::read('neo/packages/app/components/elements/messenger/parts/item-convo.js');

        // Unread badge is RED (bg-destructive text-white), muted is neutral (bg-muted text-muted-foreground), never blue bg-primary.
        $this->assertStringNotContainsString('bg-primary rounded-full', $sConvoItem, 'Unread badge is red, not blue bg-primary.');
        $this->assertStringContainsString("muted ? 'bg-muted' : 'bg-destructive'", $sConvoItem);
        $this->assertStringContainsString("muted ? 'text-muted-foreground font-medium' : 'text-white font-semibold'", $sConvoItem);
        $this->assertStringContainsString('tabular-nums', $sConvoItem);

        // Active conversation shifts title to text-accent-foreground with constant font-medium, and fixes extraCount sm:start-8.
        $this->assertStringContainsString("selected ? 'text-accent-foreground' : 'text-foreground'", $sConvoItem);
        $this->assertStringContainsString('bg-accent-200/60 dark:bg-accent-900/60 neo-menu-current', $sConvoItem);
        $this->assertStringContainsString('font-medium', $sConvoItem);
        $this->assertStringContainsString('start-10 sm:start-8', $sConvoItem, 'extraCount badge aligns on sm: breakpoint.');
        $this->assertStringContainsString('muted={item.muted == 1}', $sItemConvo);

        // Sliding hover highlight wired onto ConvosList and ConvoFiles.
        $this->assertStringContainsString('useMenuHighlight', $sConvoList);
        $this->assertStringContainsString('MENU_HIGHLIGHT_CLASS', $sConvoList);
        $this->assertStringContainsString('useMenuHighlight', $sConvoFiles);
        $this->assertStringContainsString('MENU_HIGHLIGHT_CLASS', $sConvoFiles);

        // ConvoActionsMenu gear open state + destructive styling on Delete/Clear.
        $this->assertStringContainsString("delete: { id: 'delete', title: 'Delete chat', icon: 'Trash', destructive: true }", $sHeaders);
        $this->assertStringContainsString("clear: { id: 'clear', title: 'Clear history', icon: 'Eraser', destructive: true }", $sHeaders);
        $this->assertStringContainsString('buttonProps={{', $sHeaders);

        // Message ... menu items include icons and destructive flag for remove.
        $this->assertStringContainsString("save: 'Bookmark'", $sItemJot);
        $this->assertStringContainsString("edit: 'Pencil'", $sItemJot);
        $this->assertStringContainsString("remove: 'Trash2'", $sItemJot);
        $this->assertStringContainsString("destructive: aItem.name === 'remove'", $sItemJot);

        // The switch owns the entire row, with a single accessible target and its track last.
        $this->assertStringContainsString('justify-between', $sConvoSettings);
        $this->assertMatchesRegularExpression('/<Switch key=\{option.key\} size="small" label=\{option.value\}.*?\{option.value\}<\/Text>\s*<\/Switch>/s', $sConvoSettings);
        $sSwitch = self::read('neo/packages/app/ui/atoms/switcher.tsx');
        $this->assertLessThan(strpos($sSwitch, 'width: track.width'), strpos($sSwitch, '{children}'));
    }
}
