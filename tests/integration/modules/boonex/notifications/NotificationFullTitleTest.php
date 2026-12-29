<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class NotificationFullTitleTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');
    }

    private function render(string $title, bool $includeCaption = true, bool $checkPrivacy = false): string
    {
        $template = BxDolModule::getInstance('bx_notifications')->_oTemplate;
        $event = [
            'id' => 0, 'date' => time(), 'author_id' => 0, 'owner_id' => 0, 'object_owner_id' => 0,
            'type' => 'sys_fixture', 'action' => 'added', 'processed' => 1, 'object_id' => 0,
            'content' => [
                'entry_caption' => $title, 'entry_url' => BX_DOL_URL_ROOT, 'entry_sample' => 'Post',
                'lang_key' => $includeCaption ? '_bx_ntfs_txt_object_post_common' : '_bx_ntfs_txt_and'
            ],
        ];
        return $template->getPost($event, ['perform_privacy_check' => $checkPrivacy]);
    }

    public function testShortenedCaptionUsesVisibleCharactersAndKeepsFullTitle(): void
    {
        $limit = (int)getParam('bx_notifications_content_chars');
        $prefix = str_repeat('é', $limit - 1) . '&';
        $title = $prefix . ' "Title" and more';
        $html = $this->render($title);
        $this->assertStringContainsString('title="' . htmlspecialchars_adv($title) . '" data-bx-tooltip-title', $html);
        $this->assertStringContainsString(htmlspecialchars_adv($prefix) . '&#8230;', $html);
        $this->assertStringNotContainsString('data-bx-tooltip-title', $this->render($prefix));
    }

    public function testOmittedCaptionCannotAppearInATooltip(): void
    {
        $title = str_repeat('Hidden ', 50);
        $html = $this->render($title, false);
        $this->assertStringNotContainsString('Hidden', $html);
        $this->assertStringNotContainsString('data-bx-tooltip-title', $html);
    }

    public function testNoRenderedTitleForAnInaccessibleEvent(): void
    {
        $this->bxBecomeGuest();
        $this->assertSame('', $this->render(str_repeat('Hidden ', 50), true, true));
    }
}
