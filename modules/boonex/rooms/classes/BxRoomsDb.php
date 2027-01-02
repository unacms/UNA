<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxRoomsDb extends BxDolModuleDb
{
    // A host's browser renews this lease only while connected.
    public const LEASE_SECONDS = 120;

    public function reserve($iHost, &$bCreated = null)
    {
        $iNow = time();
        $this->query("DELETE FROM `bx_rooms_listings` WHERE `expires` <= :now ORDER BY `expires` LIMIT 20", ['now' => $iNow]);
        $this->query("DELETE FROM `bx_rooms_listings` WHERE `host` = :host AND `expires` <= :now", ['host' => $iHost, 'now' => $iNow]);
        $bCreated = (bool)$this->query("INSERT IGNORE INTO `bx_rooms_listings` (`host`, `room`, `expires`) VALUES (:host, :room, :expires)", [
            'host' => $iHost,
            'room' => bin2hex(random_bytes(32)),
            'expires' => $iNow + self::LEASE_SECONDS,
        ]);
        if (!$bCreated) {
            // Allow a returning host a full connection interval without publishing a pending room.
            $this->query("UPDATE `bx_rooms_listings` SET `expires` = :expires WHERE `host` = :host AND `expires` > :now",
                ['expires' => $iNow + self::LEASE_SECONDS, 'host' => $iHost, 'now' => $iNow]);
        }
        return $this->getByHost($iHost);
    }

    public function getByHost($iHost)
    {
        return $this->getRow("SELECT * FROM `bx_rooms_listings` WHERE `host` = :host AND `expires` > :now",
            ['host' => $iHost, 'now' => time()]);
    }

    public function getListed($iId)
    {
        return $this->getRow("SELECT * FROM `bx_rooms_listings` WHERE `id` = :id AND `listed` = 1 AND `expires` > :now",
            ['id' => $iId, 'now' => time()]);
    }

    public function getPage($iBefore, $iLimit)
    {
        $aParams = ['now' => time()];
        $sBefore = '';
        if ($iBefore > 0) {
            $sBefore = ' AND `id` < :before';
            $aParams['before'] = (int)$iBefore;
        }
        return $this->getAll("SELECT `id`, `host` FROM `bx_rooms_listings` WHERE `listed` = 1 AND `expires` > :now" .
            $sBefore . " ORDER BY `id` DESC LIMIT " . (int)$iLimit, $aParams);
    }

    public function publish($iHost, $iId)
    {
        $iNow = time();
        $this->query("UPDATE `bx_rooms_listings` SET `listed` = 1, `expires` = :expires
            WHERE `id` = :id AND `host` = :host AND `expires` > :now", [
            'id' => $iId, 'host' => $iHost, 'now' => $iNow, 'expires' => $iNow + self::LEASE_SECONDS,
        ]);
        // Two tabs may renew in the same second, so an unchanged row can be valid.
        $aRow = $this->getListed($iId);
        return $aRow && (int)$aRow['host'] === (int)$iHost;
    }

    public function unlist($iHost, $iId)
    {
        return $this->query("DELETE FROM `bx_rooms_listings` WHERE `id` = :id AND `host` = :host",
            ['id' => $iId, 'host' => $iHost]);
    }
}
