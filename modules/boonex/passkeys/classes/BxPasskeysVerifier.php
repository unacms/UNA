<?php defined('BX_DOL') or die('hack attempt');

use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/** The browser only supplies the credential. The site owns the origin, options and account binding. */
final class BxPasskeysVerifier
{
    private $oSerializer;
    private $oFactory;
    private string $sHost;

    public function __construct(string $sOrigin)
    {
        $this->sHost = parse_url($sOrigin, PHP_URL_HOST);
        $this->oSerializer = (new WebauthnSerializerFactory(AttestationStatementSupportManager::create()))->create();
        $this->oFactory = new CeremonyStepManagerFactory();
        $this->oFactory->setAllowedOrigins([$sOrigin]);
    }

    public function options(?string $sName): string
    {
        $sChallenge = random_bytes(32);
        if ($sName === null) {
            $oOptions = PublicKeyCredentialRequestOptions::create($sChallenge, $this->sHost, [], 'required');
        }
        else {
            $oOptions = PublicKeyCredentialCreationOptions::create(
                PublicKeyCredentialRpEntity::create($this->sHost, $this->sHost),
                PublicKeyCredentialUserEntity::create($sName, random_bytes(32), $sName),
                $sChallenge,
                [PublicKeyCredentialParameters::createPk(-7), PublicKeyCredentialParameters::createPk(-257)],
                AuthenticatorSelectionCriteria::create(userVerification: 'required', residentKey: 'required'),
                'none'
            );
        }

        return $this->encode($oOptions);
    }

    public function credential(string $sJson): PublicKeyCredential
    {
        return $this->oSerializer->deserialize($sJson, PublicKeyCredential::class, 'json');
    }

    public function register(PublicKeyCredential $oCredential, string $sOptions): CredentialRecord
    {
        if (!$oCredential->response instanceof AuthenticatorAttestationResponse) {
            throw new InvalidArgumentException('Expected a registration response');
        }

        $oOptions = $this->oSerializer->deserialize($sOptions, PublicKeyCredentialCreationOptions::class, 'json');
        $oValidator = AuthenticatorAttestationResponseValidator::create($this->oFactory->creationCeremony());
        $oRecord = $oValidator->check($oCredential->response, $oOptions, $this->sHost);
        if (!hash_equals($oRecord->publicKeyCredentialId, $oCredential->rawId)) {
            throw new InvalidArgumentException('Credential identifier mismatch');
        }

        return $oRecord;
    }

    public function authenticate(PublicKeyCredential $oCredential, string $sOptions, string $sRecord): CredentialRecord
    {
        $oRecord = $this->oSerializer->deserialize($sRecord, CredentialRecord::class, 'json');
        if (!$oCredential->response instanceof AuthenticatorAssertionResponse ||
            !hash_equals($oRecord->publicKeyCredentialId, $oCredential->rawId) ||
            !hash_equals($oRecord->userHandle, $oCredential->response->userHandle ?? '')) {
            throw new InvalidArgumentException('Unexpected credential');
        }

        $oOptions = $this->oSerializer->deserialize($sOptions, PublicKeyCredentialRequestOptions::class, 'json');
        $oValidator = AuthenticatorAssertionResponseValidator::create($this->oFactory->requestCeremony());
        return $oValidator->check($oRecord, $oCredential->response, $oOptions, $this->sHost, null);
    }

    public function encode(object $oValue): string
    {
        return $this->oSerializer->serialize($oValue, 'json', ['skip_null_values' => true]);
    }
}
