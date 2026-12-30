<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** One disposable, private listing thumbnail per entry. Never fetch in a listing request. */
class BxShopifyListingImage
{
    private const FRESH = 86400;
    private const RETRY = 900;
    private const SIZE = 640;
    private const GUARD = "<?php exit; ?>\n";

    public function __construct(private $oModule)
    {
    }

    private function key(int $iId, string $sPart = 'info'): string
    {
        return $this->oModule->_oDb->genDbCacheKey('bx_shopify_listing_' . $iId . '_' . $sPart);
    }

    // Only the small metadata belongs in the regular DB cache. Never compile thumbnails into OPcache.
    private function imageCache()
    {
        $oCache = $this->oModule->_oDb->getDbCacheObject();
        return $oCache instanceof BxDolCacheFile ? bx_instance('BxDolCacheFileHtml') : $oCache;
    }

    private function source(array $aEntry, array $aSettings): string
    {
        return hash('sha256', serialize([(int)$aEntry['author'], $aEntry['code'], $aSettings['domain'], $aSettings['access_token']]));
    }

    private function published($aEntry): bool
    {
        return !empty($aEntry['author']) && ($aEntry['status'] ?? '') === 'active' && ($aEntry['status_admin'] ?? '') === 'active';
    }

    private function current(array $aEntry, array $aSettings): ?array
    {
        if (!$aSettings || !$this->published($aEntry))
            return null;

        $aInfo = $this->oModule->_oDb->getDbCacheObject()->getData($this->key($aEntry['id']), self::FRESH);
        return $aInfo && $aInfo['until'] > time() && $aInfo['source'] === $this->source($aEntry, $aSettings) ? $aInfo : null;
    }

    public function schedule(array $aEntry): void
    {
        $iId = (int)$aEntry['id'];
        if ($iId < 1 || !$this->published($aEntry) || trim($aEntry['code']) === '')
            return;

        $aSettings = $this->oModule->getSettings($aEntry['author']);
        if (!$aSettings || $this->current($aEntry, $aSettings))
            return;

        $oJobs = BxDolBackgroundJobs::getInstance();
        $sName = 'bx_shopify_listing_' . $iId;
        if (!$oJobs->exists($sName))
            $oJobs->add($sName, [$this->oModule->getName(), 'cache_listing_image', [$iId]]);
    }

    public function remove(int $iId): void
    {
        $oCache = $this->oModule->_oDb->getDbCacheObject();
        $oCache->delData($this->key($iId));
        $this->imageCache()->delData($this->key($iId, 'image'));
        BxDolBackgroundJobs::getInstance()->delete('bx_shopify_listing_' . $iId);
    }

    public function url(array $aEntry, array $aSettings): string
    {
        $aInfo = $this->current($aEntry, $aSettings);
        return empty($aInfo['version']) ? '' : BX_DOL_URL_ROOT . $this->oModule->_oConfig->getBaseUri()
            . 'listing_image/' . (int)$aEntry['id'] . '/' . $aInfo['version'];
    }

    public function read(int $iId, string $sVersion): string
    {
        $aEntry = $this->oModule->_oDb->getContentInfoById($iId);
        if (!$this->published($aEntry) || $this->oModule->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED)
            return '';

        $aInfo = $this->current($aEntry, $this->oModule->getSettings($aEntry['author']));
        if (!$sVersion || ($aInfo['version'] ?? '') !== $sVersion)
            return '';

        $oCache = $this->imageCache();
        $sData = $oCache->getData($this->key($iId, 'image'), self::FRESH);
        if ($oCache instanceof BxDolCacheFileHtml && $sData && str_starts_with($sData, self::GUARD))
            $sData = get_mb_substr($sData, get_mb_len(self::GUARD), null);
        return $sData && hash('sha256', $sData) === $sVersion ? base64_decode($sData, true) : '';
    }

    public function refresh(int $iId): void
    {
        $oDb = $this->oModule->_oDb;
        $aEntry = $oDb->getContentInfoById($iId, true);
        if (!$this->published($aEntry))
            return;

        $aSettings = $this->oModule->getSettings($aEntry['author']);
        if (!$aSettings || $this->current($aEntry, $aSettings))
            return;

        $sSource = $this->source($aEntry, $aSettings);
        $sImage = $this->download(trim($aEntry['code']), $aSettings);

        // A merchant can edit or remove an entry while the worker is waiting for Shopify.
        $aLatest = $oDb->getContentInfoById($iId, true);
        if (!$this->published($aLatest) || !($aLatestSettings = $this->oModule->getSettings($aLatest['author']))
            || $this->source($aLatest, $aLatestSettings) !== $sSource)
            return;

        $oCache = $this->imageCache();
        $sImageKey = $this->key($iId, 'image');
        $sVersion = '';
        $sGuard = $oCache instanceof BxDolCacheFileHtml ? self::GUARD : '';
        if ($sImage && $oCache->setData($sImageKey, $sGuard . $sImage, self::FRESH))
            $sVersion = hash('sha256', $sImage);
        else
            $oCache->delData($sImageKey);

        $iTtl = $sVersion ? self::FRESH : self::RETRY;
        $oDb->getDbCacheObject()->setData($this->key($iId), ['source' => $sSource, 'version' => $sVersion, 'until' => time() + $iTtl], $iTtl);
    }

    private function download(string $sCode, array $aSettings): string
    {
        $sHost = preg_replace('~^(?:https?://)?([^/]+).*$~i', '$1', trim($aSettings['domain']));
        $sToken = $aSettings['access_token'];
        if ($sCode === '' || !filter_var($sHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || bx_remote_url_is_site(rtrim($sHost, '.'), 443) || preg_match('/[[:cntrl:]]/', $sToken))
            return '';

        // As in fetchProductByCode, a numeric handle is the fallback for a missing product ID.
        $sFields = ' { images(first: 1) { nodes { url(transform: {preferredContentType: JPG, maxWidth: ' . self::SIZE . ', maxHeight: ' . self::SIZE . '}) } } }';
        $aVariables = ['handle' => $sCode];
        $sQuery = 'query ($handle: String!';
        $sById = '';
        if (ctype_digit($sCode)) {
            $sQuery .= ', $id: ID!';
            $sById = 'byId: product(id: $id)' . $sFields;
            $aVariables['id'] = 'gid://shopify/Product/' . $sCode;
        }
        $sQuery .= ') { ' . $sById . ' byHandle: product(handle: $handle)' . $sFields . ' }';
        $sApi = 'https://' . $sHost . '/api/' . BxShopifyConfig::API_VERSION . '/graphql.json';
        $aReply = json_decode($this->request($sApi, ['query' => $sQuery, 'variables' => $aVariables],
            $sToken ? ['X-Shopify-Storefront-Access-Token: ' . $sToken] : []), true);
        if (!empty($aReply['errors']))
            return '';

        $aProduct = $aReply['data']['byId'] ?? $aReply['data']['byHandle'] ?? [];
        $sUrl = $aProduct['images']['nodes'][0]['url'] ?? '';
        if (!is_string($sUrl) || !preg_match('~^https://cdn\.shopify\.com/[^\s\\\\]+$~iD', $sUrl))
            return '';

        $sData = $this->request($sUrl);
        $aSize = $sData !== '' ? @getimagesizefromstring($sData) : false;
        if (!$aSize || !in_array($aSize[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)
            || max($aSize[0], $aSize[1]) > self::SIZE || !function_exists('imagecreatefromstring'))
            return '';

        // Keep only decoded pixels. Never serve the remote response or its metadata.
        $oImage = @imagecreatefromstring($sData);
        if (!$oImage)
            return '';

        if ($aSize[2] !== IMAGETYPE_JPEG) {
            // JPEG has no alpha channel. Composite transparent product cutouts onto white.
            $oCanvas = imagecreatetruecolor($aSize[0], $aSize[1]);
            if (!$oCanvas || !imagefill($oCanvas, 0, 0, imagecolorallocate($oCanvas, 255, 255, 255))
                || !imagecopy($oCanvas, $oImage, 0, 0, 0, 0, $aSize[0], $aSize[1]))
                return '';
            $oImage = $oCanvas;
        }

        ob_start();
        try {
            return imagejpeg($oImage) ? base64_encode(ob_get_contents()) : '';
        } finally {
            ob_end_clean();
        }
    }

    protected function request(string $sUrl, array $aPayload = [], array $aHeaders = []): string
    {
        if (!function_exists('curl_init'))
            return '';

        $sBody = '';
        $iStatus = 0;
        $iLimit = $aPayload ? 65536 : 2097152;
        $bOk = bx_file_get_contents($sUrl, $aPayload, $aPayload ? 'post-json' : 'get', $aHeaders, $iStatus, [], 6, [
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXFILESIZE => $iLimit,
            CURLOPT_WRITEFUNCTION => static function ($rCurl, $sChunk) use (&$sBody, $iLimit) {
                $iBytes = mb_strlen($sChunk, '8bit');
                if (mb_strlen($sBody, '8bit') + $iBytes > $iLimit)
                    return 0;
                $sBody .= $sChunk;
                return $iBytes;
            },
        ]);
        return $bOk !== false && $iStatus === 200 ? $sBody : '';
    }
}
