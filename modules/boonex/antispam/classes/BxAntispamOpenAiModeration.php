<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

final class BxAntispamOpenAiModeration
{
    private ClientInterface $oClient;

    public function __construct(?ClientInterface $oClient = null)
    {
        $this->oClient = $oClient ?? new Client();
    }

    /** Only the saved, publicly readable title and body can leave the site. */
    public function publicText(BxBaseModTextModule $oModule, array $aEntry): string
    {
        $aConfig = $oModule->_oConfig->CNF;
        if (!$this->isPublished($aConfig, $aEntry) || !$oModule->supportsPublicModeration($aEntry)
            || !$this->allowsGuests($oModule->getName()) || !$this->allowsGuestFilter($aConfig, $aEntry)) {
            return '';
        }

        $aText = [];
        foreach (['FIELD_TITLE', 'FIELD_TEXT'] as $sKey) {
            if (isset($aConfig[$sKey], $aEntry[$aConfig[$sKey]])) {
                $aText[] = bx_strip_tags_with_spaces($aEntry[$aConfig[$sKey]]);
            }
        }

        return trim(implode("\n", $aText));
    }

    private function isPublished(array $aConfig, array $aEntry): bool
    {
        foreach (['FIELD_STATUS', 'FIELD_STATUS_ADMIN', 'FIELD_ALLOW_VIEW_TO', 'FIELD_AUTHOR'] as $sKey) {
            if (!isset($aConfig[$sKey], $aEntry[$aConfig[$sKey]])) {
                return false;
            }
        }

        $iPublished = isset($aConfig['FIELD_PUBLISHED']) ? (int)($aEntry[$aConfig['FIELD_PUBLISHED']] ?? 0) : time();
        return $aEntry[$aConfig['FIELD_STATUS']] === BX_BASE_MOD_TEXT_STATUS_ACTIVE
            && $aEntry[$aConfig['FIELD_STATUS_ADMIN']] === BX_BASE_MOD_TEXT_STATUS_ACTIVE
            && $iPublished > 0 && $iPublished <= time()
            && (int)$aEntry[$aConfig['FIELD_AUTHOR']] > 0
            && !empty($aConfig['OBJECT_PRIVACY_VIEW'])
            && BxDolPrivacy::getObjectInstance($aConfig['OBJECT_PRIVACY_VIEW'])
            && (string)$aEntry[$aConfig['FIELD_ALLOW_VIEW_TO']] === BX_DOL_PG_ALL;
    }

    private function allowsGuests(string $sModule): bool
    {
        // A profile id of zero can fall back to the signed-in author.
        $iView = BxDolAcl::getInstance()->getMembershipActionId('view entry', $sModule);
        $aRule = $iView ? BxDolAclQuery::getInstance()->getAction(MEMBERSHIP_ID_NON_MEMBER, $iView) : [];
        $iNow = time();
        return isset($aRule['id'])
            && (empty($aRule['allowed_period_start']) || $iNow >= $aRule['allowed_period_start'])
            && (empty($aRule['allowed_period_end']) || $iNow <= $aRule['allowed_period_end']);
    }

    private function allowsGuestFilter(array $aConfig, array $aEntry): bool
    {
        $sFilter = $aConfig['FIELD_CF'] ?? '';
        $oFilter = BxDolContentFilter::getInstance();
        if (!$sFilter || !$oFilter->isEnabled()) {
            return true;
        }

        $iValue = (int)($aEntry[$sFilter] ?? -1);
        $iValue = $iValue ?: (int)$oFilter->getDefaultValue();
        return $iValue > 0 && $oFilter->isAllowedBySetting($iValue) && in_array((string)$iValue, $oFilter->getUnauthenticated(), true);
    }

    /**
     * A null result means no verdict. It must never be treated as a positive match.
     */
    public function isFlagged(#[\SensitiveParameter] string $sKey, #[\SensitiveParameter] string $sText): ?bool
    {
        if (trim($sText) === '' || !preg_match('/^[!-~]+$/D', $sKey)) {
            return null;
        }

        try {
            $oResponse = $this->oClient->request('POST', 'https://api.openai.com/v1/moderations', [
                'allow_redirects' => false,
                'http_errors' => false,
                'connect_timeout' => 2,
                'timeout' => 5,
                'headers' => ['Authorization' => 'Bearer ' . $sKey],
                'json' => ['model' => 'omni-moderation-latest', 'input' => $sText],
            ]);
            if ($oResponse->getStatusCode() !== 200) {
                return null;
            }

            $aReply = json_decode((string)$oResponse->getBody(), true, 32, JSON_THROW_ON_ERROR);
            $mixedFlagged = $aReply['results'][0]['flagged'] ?? null;
        } catch (GuzzleException | InvalidArgumentException | JsonException) {
            // Provider exceptions can contain credentials or the submitted text.
            $mixedFlagged = null;
        }

        return is_bool($mixedFlagged) ? $mixedFlagged : null;
    }
}
