<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxAntispamMaxMind
{
    protected $oReader;
    protected $aCountries = [];

    public function __construct()
    {
        // Only the host can select a database. Never take a path from the grid or a Studio request.
        $sFile = getenv('UNA_MAXMIND_COUNTRY_DB');
        if(!$sFile || !preg_match('~^(?:/[^/]|[A-Za-z]:[\\\\/]).*\.mmdb$~iD', $sFile))
            return;

        try {
            if(is_file($sFile) && is_readable($sFile) && class_exists(\MaxMind\Db\Reader::class)) {
                $oReader = new \MaxMind\Db\Reader($sFile);
                if(in_array($oReader->metadata()->databaseType, ['GeoLite2-Country', 'GeoIP2-Country'], true))
                    $this->oReader = $oReader;
            }
        }
        catch(Throwable $e) {
            // A missing or damaged database must not prevent access to the block log.
            $this->oReader = null;
        }
    }

    public function isAvailable()
    {
        return $this->oReader !== null;
    }

    public function getCountry($sIp)
    {
        if(!$this->isAvailable() || !filter_var($sIp, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE))
            return '';

        if(isset($this->aCountries[$sIp]))
            return $this->aCountries[$sIp];

        try {
            $aRecord = $this->oReader->get($sIp);
            $sCode = $aRecord['country']['iso_code'] ?? '';
            return $this->aCountries[$sIp] = is_string($sCode) && preg_match('/^[A-Z]{2}$/D', $sCode) ? $sCode : '';
        }
        catch(Throwable $e) {
            $this->oReader = null;
            return '';
        }
    }
}
