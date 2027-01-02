<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PrivateFollowsTest extends BxDolIntegrationTestCase
{
    private const OPTION = 'sys_private_follows';

    private array $server;
    private string $setting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server = $_SERVER;
        $this->setting = getParam(self::OPTION);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        setParam(self::OPTION, $this->setting);
        parent::tearDown();
    }

    private function request(int $target): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        $_POST = ['id' => $target, 'token' => (string)BxDolForm::getCsrfToken()];
    }

    public function testGuestCannotReadOrChangePrivateFollows(): void
    {
        setParam(self::OPTION, 'on');
        $this->bxBecomeGuest();
        $this->request(5);
        $connection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->assertTrue($connection->actionAddPrivate()['err']);
        $this->assertTrue($connection->actionRemovePrivate()['err']);
        $this->assertSame('', $connection->getOwnFollowsJoin(4));
        $this->assertFalse($connection->isFollowingPrivately(5));
    }

    public function testRequestsRequireTheCurrentProfileAndWebForm(): void
    {
        setParam(self::OPTION, 'on');
        $this->bxLoginAsAdmin();
        $viewer = (int)bx_get_logged_profile_id();
        $connection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->request($viewer);
        $this->assertTrue($connection->actionAddPrivate()['err']);
        $this->assertTrue($connection->actionRemovePrivate()['err']);

        $this->request($viewer + 1);
        unset($_POST['token']);
        $this->assertTrue($connection->actionAddPrivate()['err']);
        $this->request($viewer + 1);
        unset($_SERVER['HTTP_X_REQUESTED_WITH']);
        $this->assertTrue($connection->actionAddPrivate()['err']);
        $this->request($viewer + 1);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertTrue($connection->actionRemovePrivate()['err']);
    }

    public function testPrivateFollowIsOnlyInTheOwnersListAndDoesNotGrantAccess(): void
    {
        $this->bxLoginAsAdmin();
        $viewer = (int)bx_get_logged_profile_id();
        $db = BxDolDb::getInstance();
        $target = (int)$db->getOne("SELECT p.`id` FROM `sys_profiles` p
            LEFT JOIN `sys_profiles_conn_subscriptions` c ON c.`initiator` = :viewer AND c.`content` = p.`id`
            LEFT JOIN `sys_profiles_conn_private_subscriptions` f ON f.`initiator` = :owner AND f.`content` = p.`id`
            WHERE p.`type` = 'bx_persons' AND p.`status` = 'active' AND p.`id` <> :id AND c.`content` IS NULL AND f.`content` IS NULL
            ORDER BY p.`id` DESC LIMIT 1", ['viewer' => $viewer, 'owner' => $viewer, 'id' => $viewer]);
        if (!$target) {
            $this->markTestSkipped('A second active, unfollowed person is not installed.');
        }
        $connection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->request($target);
        setParam(self::OPTION, '');
        $this->assertTrue($connection->actionAddPrivate()['err']);
        setParam(self::OPTION, 'on');

        $count = $connection->getConnectedInitiatorsCount($target);
        try {
            $this->assertFalse($connection->actionAddPrivate()['err']);
            $this->assertTrue($connection->actionAddPrivate()['err']);
            $this->assertTrue($connection->isFollowingPrivately($target));
            $this->assertFalse($connection->isConnected($viewer, $target));
            $this->assertFalse($connection->addConnection($viewer, $target));
            $this->assertSame($count, $connection->getConnectedInitiatorsCount($target));
            $this->assertNotContains($viewer, $connection->getConnectedInitiators($target));
            $this->assertNotContains($target, $connection->getConnectedContent($viewer));
            $this->assertSame('', $connection->getOwnFollowsJoin($target));

            $join = $connection->getOwnFollowsJoin($viewer);
            $this->assertNotEmpty($join);
            $this->assertSame(1, (int)$db->getOne("SELECT COUNT(*) FROM `sys_profiles` p $join WHERE p.`id` = :target", ['target' => $target]));
            $this->assertStringContainsString('removePrivate', $connection->getElement($target));
            setParam(self::OPTION, '');
            $this->assertFalse($connection->actionRemovePrivate()['err']);
            $this->assertFalse($connection->isFollowingPrivately($target));
            $this->assertStringNotContainsString('addPrivate', $connection->getElement($target));
        } finally {
            $db->query("DELETE FROM `sys_profiles_conn_private_subscriptions` WHERE `initiator` = :viewer AND `content` = :target",
                ['viewer' => $viewer, 'target' => $target]);
        }
    }
}
