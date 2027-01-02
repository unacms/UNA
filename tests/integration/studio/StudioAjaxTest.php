<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioAjaxTest extends BxDolIntegrationTestCase
{
    public function testAdminReceivesEmptyJson(): void
    {
        $this->bxLoginAsAdmin();
        $this->assertSame('[]', $this->responseBody());
    }

    public function testGuestReceivesNoData(): void
    {
        $this->bxBecomeGuest();
        $this->assertSame('', $this->responseBody());
    }

    public function testMemberReceivesNoData(): void
    {
        $this->bxLoginAs('user');
        $this->assertSame('', $this->responseBody());
    }

    private function responseBody(): string
    {
        ob_start();
        try {
            require BX_DIRECTORY_PATH_ROOT . 'studio/ajax.php';
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
