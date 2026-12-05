<?php

/**
 * Empty or whitespace-only invitation keys (`?icode=`, `?icode=   `, or an array param)
 * must be treated as no key provided in BxInvModule::serviceAccountAddFormCheck() and
 * BxInvResponse::_processAccountAddFormCheck(), rather than triggering `_bx_invites_err_used`
 * on open registration.
 */
class BxInvEmptyKeyTest extends BxDolTestCase
{
    private array $_aGetBackup = [];
    private array $_aPostBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->_aGetBackup = $_GET;
        $this->_aPostBackup = $_POST;

        if (!function_exists('MsgBox'))
            require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';
        if (!class_exists('BxInvModule', false))
            require_once BX_DIRECTORY_PATH_MODULES . 'boonex/invites/classes/BxInvModule.php';
        if (!class_exists('BxInvResponse', false))
            require_once BX_DIRECTORY_PATH_MODULES . 'boonex/invites/classes/BxInvResponse.php';
    }

    protected function tearDown(): void
    {
        $_GET = $this->_aGetBackup;
        $_POST = $this->_aPostBackup;

        parent::tearDown();
    }

    private function bxBuildModule(bool $bByInvitation, bool $bApi, $mixedSessionKey = false): array
    {
        $oConfig = new class($bByInvitation, $mixedSessionKey) {
            public bool $bByInvitation;
            public $mixedKey;
            public int $iUnsetCalls = 0;
            public int $iSetCalls = 0;

            public function __construct(bool $bByInvitation, $mixedKey)
            {
                $this->bByInvitation = $bByInvitation;
                $this->mixedKey = $mixedKey;
            }

            public function getKeyCode(): string
            {
                return 'icode';
            }

            public function getKey()
            {
                return $this->mixedKey;
            }

            public function setKey($sKey): void
            {
                $this->iSetCalls++;
                $this->mixedKey = $sKey;
            }

            public function unsetKey(): void
            {
                $this->iUnsetCalls++;
                $this->mixedKey = false;
            }

            public function isRegistrationByInvitation(): bool
            {
                return $this->bByInvitation;
            }
        };

        $oTemplate = new class {
            public function getBlockRequest(): string
            {
                return '<div class="request-block">Request</div>';
            }
        };

        $oRef = new ReflectionClass(BxInvModule::class);
        $oModule = $oRef->newInstanceWithoutConstructor();
        $this->bxSetProtected($oModule, '_aInstancesStorage', [
            '_oConfig' => $oConfig,
            '_oTemplate' => $oTemplate,
        ], BxDolModule::class);
        $this->bxSetProtected($oModule, '_bIsApi', $bApi, BxInvModule::class);

        return [$oModule, $oConfig];
    }

    public function testEmptyKeyWithOpenRegistrationReturnsEmptyInApiMode(): void
    {
        $_GET = ['api' => 1, 'icode' => ''];
        $_POST = [];

        [$oModule, $oConfig] = $this->bxBuildModule(false, true);

        $this->assertSame('', $oModule->serviceAccountAddFormCheck());
        $this->assertSame(0, $oConfig->iUnsetCalls);
    }

    public function testWhitespaceOnlyKeyWithOpenRegistrationReturnsEmptyInApiMode(): void
    {
        $_GET = ['api' => 1, 'icode' => "   \t\n "];
        $_POST = [];

        [$oModule, $oConfig] = $this->bxBuildModule(false, true);

        $this->assertSame('', $oModule->serviceAccountAddFormCheck());
        $this->assertSame(0, $oConfig->iUnsetCalls);
    }

    public function testEmptyPostKeyWithOpenRegistrationReturnsEmptyOnSite(): void
    {
        $_GET = [];
        $_POST = ['icode' => ''];

        [$oModule, $oConfig] = $this->bxBuildModule(false, false);

        $this->assertSame('', $oModule->serviceAccountAddFormCheck());
        $this->assertSame(0, $oConfig->iUnsetCalls);
    }

    public function testArrayKeyParamIsTreatedAsNoKeyProvided(): void
    {
        $_GET = ['api' => 1, 'icode' => ['unexpected']];
        $_POST = [];

        [$oModule, $oConfig] = $this->bxBuildModule(false, true);

        $this->assertSame('', $oModule->serviceAccountAddFormCheck());
        $this->assertSame(0, $oConfig->iUnsetCalls);
    }

    public function testEmptyKeyWithInviteOnlyDoesNotAddUsedError(): void
    {
        $_GET = ['api' => 1, 'icode' => '   '];
        $_POST = [];

        [$oModule] = $this->bxBuildModule(true, true);

        $this->assertSame(_t('_bx_invites_txt_request_block_text'), $oModule->serviceAccountAddFormCheck());
    }

    public function testEmptyKeyDoesNotUnsetValidSessionKey(): void
    {
        $_GET = ['api' => 1, 'icode' => ''];
        $_POST = [];

        [$oModule, $oConfig] = $this->bxBuildModule(true, true, 'valid-session-key');

        $this->assertSame('', $oModule->serviceAccountAddFormCheck());
        $this->assertSame('valid-session-key', $oConfig->getKey());
        $this->assertSame(0, $oConfig->iUnsetCalls);
    }

    public function testNonEmptyUnknownKeyStillReturnsUsedError(): void
    {
        $_GET = ['api' => 1, 'icode' => 'nonexistent-' . bin2hex(random_bytes(8))];
        $_POST = [];

        [$oModule, $oConfig] = $this->bxBuildModule(false, true);

        $this->assertSame(_t('_bx_invites_err_used'), $oModule->serviceAccountAddFormCheck());
        $this->assertSame(1, $oConfig->iUnsetCalls);
    }

    public function testResponseHandlerIgnoresEmptyApiKey(): void
    {
        $_GET = ['api' => 1];
        $_POST = ['icode' => '   '];

        $oSpyModule = new class {
            public int $iCheckCalls = 0;
            public object $_oConfig;

            public function __construct()
            {
                $this->_oConfig = new class {
                    public function getKeyCode(): string
                    {
                        return 'icode';
                    }

                    public function getKey()
                    {
                        return false;
                    }
                };
            }

            public function serviceAccountAddFormCheck(): string
            {
                $this->iCheckCalls++;
                return '';
            }
        };

        $oRef = new ReflectionClass(BxInvResponse::class);
        $oResponse = $oRef->newInstanceWithoutConstructor();
        $this->bxSetProtected($oResponse, '_oModule', $oSpyModule, BxInvResponse::class);

        $oMethod = new ReflectionMethod(BxInvResponse::class, '_processAccountAddFormCheck');
        $oMethod->setAccessible(true);
        $oMethod->invoke($oResponse, new BxDolAlerts('account', 'add_form_check', 0, 0, []));

        $this->assertSame(0, $oSpyModule->iCheckCalls);
    }
}
