<?php

use Webauthn\Exception\WebauthnException;

/** Public responses from an ephemeral Chrome virtual authenticator on community.example. No private key. */
class PasskeysVerifierTest extends BxDolTestCase
{
    private BxPasskeysVerifier $oVerifier;
    private array $aFixture;

    protected function setUp(): void
    {
        parent::setUp();
        bx_import('Verifier', ['path' => 'boonex/passkeys/', 'class_prefix' => 'BxPasskeys']);
        $this->oVerifier = new BxPasskeysVerifier('https://community.example');
        $this->aFixture = json_decode(file_get_contents(__DIR__ . '/../../fixtures/passkeys.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testDiscoverableCredentialsRequireUserVerification(): void
    {
        $aEnrollment = json_decode($this->oVerifier->options('Member'), true);
        $aRequest = json_decode($this->oVerifier->options(null), true);
        $this->assertSame('required', $aEnrollment['authenticatorSelection']['residentKey']);
        $this->assertSame('required', $aEnrollment['authenticatorSelection']['userVerification']);
        $this->assertSame('required', $aRequest['userVerification']);
        $this->assertSame('community.example', $aRequest['rpId']);
        $this->assertSame([], $aRequest['allowCredentials']);
        $this->assertNotSame($aRequest['challenge'], json_decode($this->oVerifier->options(null), true)['challenge']);
    }

    private function register(): string
    {
        return $this->oVerifier->encode($this->oVerifier->register(
            $this->oVerifier->credential(json_encode($this->aFixture['registration'])),
            json_encode($this->aFixture['enrollment'])
        ));
    }

    private function signIn(string $sRecord): Webauthn\CredentialRecord
    {
        return $this->oVerifier->authenticate(
            $this->oVerifier->credential(json_encode($this->aFixture['assertion'])),
            json_encode($this->aFixture['request']),
            $sRecord
        );
    }

    public function testRoundTripAndSignatureCounter(): void
    {
        $oUpdated = $this->signIn($this->register());
        $this->assertGreaterThan(0, $oUpdated->counter);
        $this->expectException(WebauthnException::class);
        $this->signIn($this->oVerifier->encode($oUpdated));
    }

    public function testRejectsDifferentChallenge(): void
    {
        $this->aFixture['request']['challenge'] = $this->aFixture['enrollment']['challenge'];
        $sRecord = $this->register();
        $this->expectException(WebauthnException::class);
        $this->signIn($sRecord);
    }

    public function testRejectsDifferentOriginEvenWithSameHost(): void
    {
        $sRecord = $this->register();
        $this->oVerifier = new BxPasskeysVerifier('https://community.example:8443');
        $this->expectException(WebauthnException::class);
        $this->signIn($sRecord);
    }

    public function testRejectsWrongUserHandle(): void
    {
        $this->aFixture['assertion']['response']['userHandle'] = $this->aFixture['request']['challenge'];
        $sRecord = $this->register();
        $this->expectException(InvalidArgumentException::class);
        $this->signIn($sRecord);
    }
}
