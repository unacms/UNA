<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ClassMeetingTest extends BxDolIntegrationTestCase
{
    private const LESSON = ['id' => 28, 'title' => 'Arts & culture'];
    private const API = 'https://conference.example.test/bigbluebutton/api';
    private const SESSION = 'https://conference.example.test/html5client/join?sessionToken=example';

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_classes'))
            $this->markTestSkipped('Classes is not installed.');

        bx_import('Meeting', 'bx_classes');
    }

    private function meeting(): BxClssMeeting
    {
        $oMeeting = new class(self::API, 'fixture') extends BxClssMeeting {
            public array $calls = [];
            public array $replies = [];

            protected function request(string $sUrl): string
            {
                $this->calls[] = $sUrl;
                return array_shift($this->replies) ?? '';
            }
        };
        $sId = hash('sha256', BX_DOL_URL_ROOT . ':28');
        $oMeeting->replies = [
            "<response><returncode>SUCCESS</returncode><meetingID>$sId</meetingID><moderatorCount>1</moderatorCount><createTime>12345</createTime></response>",
            '<response><returncode>SUCCESS</returncode><url>' . self::SESSION . '</url></response>',
        ];
        return $oMeeting;
    }

    public function testOnlyInstructorCreatesAndBothJoinAsTheCurrentProfile(): void
    {
        foreach ([true, false] as $bInstructor) {
            $oMeeting = $this->meeting();
            $this->assertSame(self::SESSION, $oMeeting->join(self::LESSON, 7, 'Renée & Jo', $bInstructor));
            $this->assertCount(2, $oMeeting->calls);
            foreach ([$bInstructor ? 'create' : 'getMeetingInfo', 'join'] as $i => $sMethod) {
                $sUrl = $oMeeting->calls[$i];
                $this->assertStringStartsWith(self::API . '/' . $sMethod . '?', $sUrl);
                [$sQuery, $sChecksum] = explode('&checksum=', parse_url($sUrl, PHP_URL_QUERY));
                $this->assertSame(hash('sha256', $sMethod . $sQuery . 'fixture'), $sChecksum);
                parse_str($sQuery, $aParams);
                $this->assertSame(hash('sha256', BX_DOL_URL_ROOT . ':28'), $aParams['meetingID']);
                if ($sMethod === 'create') {
                    $this->assertSame(self::LESSON['title'], $aParams['name']);
                    $this->assertSame('false', $aParams['record']);
                }
            }
            $this->assertSame('12345', $aParams['createTime']);
            $this->assertSame('7', $aParams['userID']);
            $this->assertSame('Renée & Jo', $aParams['fullName']);
            $this->assertSame('false', $aParams['redirect']);
            $this->assertSame($bInstructor ? 'MODERATOR' : 'VIEWER', $aParams['role']);
        }
    }

    public function testWaitForInstructorAndRejectInvalidReplies(): void
    {
        $oMeeting = $this->meeting();
        $sInfo = $oMeeting->replies[0];
        foreach ([
            ['<response><returncode>FAILED</returncode><messageKey>notFound</messageKey></response>', ''],
            [str_replace('>1<', '>0<', $sInfo), ''],
            [str_replace('12345', 'invalid', $sInfo), null],
            ['<!DOCTYPE response>' . $sInfo, null],
            ['<response>', null],
            ['', null],
        ] as [$sReply, $sExpected]) {
            $oMeeting = $this->meeting();
            $oMeeting->replies[0] = $sReply;
            $this->assertSame($sExpected, $oMeeting->join(self::LESSON, 7, 'Jo', false));
            $this->assertCount(1, $oMeeting->calls);
        }
    }

    public function testRejectInvalidConfigurationAndUnsafeSessionDestinations(): void
    {
        foreach (['http://conference.example.test', 'https://user@conference.example.test', 'https://a.test?b'] as $sApi)
            $this->assertFalse((new BxClssMeeting($sApi, 'fixture'))->isConfigured());
        $this->assertFalse((new BxClssMeeting(self::API, ''))->isConfigured());
        foreach (['http://conference.example.test', 'https://another.test', 'https://conference.example.test:8443',
            'https://user@conference.example.test', '//another.test', self::API . '/join?checksum=example'] as $sUrl) {
            $oMeeting = $this->meeting();
            $oMeeting->replies[1] = str_replace(self::SESSION, $sUrl, $oMeeting->replies[1]);
            $this->assertNull($oMeeting->join(self::LESSON, 7, 'Jo', false));
        }
    }
}
