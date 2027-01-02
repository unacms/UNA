<?php defined('BX_DOL') or die('hack attempt');

/**
 * The entry's administrative status stays pending until both decisions are in.
 */
class BxDolContextContentQuery extends BxDolDb implements iBxDolSingleton
{
    public static function getInstance()
    {
        return $GLOBALS['bxDolClasses'][__CLASS__] ??= new self();
    }

    public function enabled($iContext)
    {
        return (bool)$this->getOne("SELECT 1 FROM `sys_context_content_settings` WHERE `context_profile_id` = :context", ['context' => $iContext]);
    }

    public function configure($iContext, $bEnabled)
    {
        return $this->query($bEnabled
            ? "INSERT IGNORE INTO `sys_context_content_settings` SET `context_profile_id` = :context"
            : "DELETE FROM `sys_context_content_settings` WHERE `context_profile_id` = :context", ['context' => $iContext]);
    }

    public function getEntry($sModule, $iId)
    {
        return $this->getRow("SELECT * FROM `sys_context_content` WHERE `module` = :module AND `content_id` = :id",
            ['module' => $sModule, 'id' => $iId]);
    }

    public function pending($iContext, $iAfter = 0)
    {
        return $this->getAll("SELECT * FROM `sys_context_content` WHERE `context_profile_id` = :context AND `approved_datetime` = 0 AND `id` > :after ORDER BY `id` LIMIT 21",
            ['context' => $iContext, 'after' => $iAfter]);
    }

    public function removeEntry($sModule, $iId)
    {
        $this->query("DELETE FROM `sys_context_content` WHERE `module` = :module AND `content_id` = :id",
            ['module' => $sModule, 'id' => $iId]);
    }

    public function enqueue($aReview, $iId)
    {
        // A new queue identity invalidates open review forms on every edit.
        $aReview['content_id'] = $iId;
        $this->query("INSERT INTO `sys_context_content` (`context_profile_id`, `module`, `content_info_object`, `content_id`, `site_pending`, `kind`)
            VALUES (:context, :module, :object, :content_id, :site, :kind)
            ON DUPLICATE KEY UPDATE `id` = VALUES(`id`), `context_profile_id` = VALUES(`context_profile_id`),
                `approved_datetime` = 0, `site_pending` = VALUES(`site_pending`), `kind` = VALUES(`kind`)", $aReview);
    }

    public function review($iContext, $iReview)
    {
        return $this->getRow("SELECT * FROM `sys_context_content` WHERE `context_profile_id` = :context AND `id` = :id AND `approved_datetime` = 0",
            ['context' => $iContext, 'id' => $iReview]);
    }

    // Only the request which changes the entry to active may publish it.
    public function decide($aReview, $aConfig, $bGroup)
    {
        $bEntry = $aReview['kind'] == 'entry';
        $sTable = $aConfig['TABLE_ENTRIES'];
        $sId = $aConfig['FIELD_ID'];
        $sStatus = $aConfig['FIELD_STATUS_ADMIN'];
        $sContext = $aConfig[$bEntry ? 'FIELD_ALLOW_VIEW_TO' : 'FIELD_OWNER_ID'];
        foreach([$sTable, $sId, $sStatus, $sContext] as $sName) {
            if(!preg_match('/^[a-zA-Z0-9_]+$/D', $sName)) {
                return false;
            }
        }

        $sJoin = "UPDATE `sys_context_content` q JOIN `$sTable` e ON e.`$sId` = q.`content_id`";
        $sGuard = "WHERE q.`id` = :id AND e.`$sStatus` = 'pending' AND e.`$sContext` = :context";
        $aParams = ['id' => $aReview['id'], 'context' => ($bEntry ? -1 : 1) * (int)$aReview['context_profile_id']];
        $sDecision = $bGroup ? 'q.`approved_datetime` = UNIX_TIMESTAMP()' : 'q.`site_pending` = 0';
        $sNeeded = $bGroup ? 'q.`approved_datetime` = 0' : 'q.`site_pending` = 1';
        $sWaiting = $bGroup ? 'q.`site_pending` = 1' : 'q.`approved_datetime` = 0';

        if($this->query("$sJoin SET $sDecision $sGuard AND $sNeeded AND $sWaiting", $aParams)) {
            return 'held';
        }

        if($this->query("$sJoin SET $sDecision, e.`$sStatus` = 'active' $sGuard AND $sNeeded AND NOT ($sWaiting)", $aParams)) {
            return 'released';
        }

        return false;
    }
}
