<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * A creation form owns a temporary identity, never a visible module entry.
 * Ghosts use the negative draft ID, leaving zero for legacy unattached
 * uploads and positive IDs for saved entries.
 */
class BxDolContentDraftQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }


    public function reserve($iProfile, $sModule, $sDisplay, $iContext)
    {
        if ($iProfile <= 0)
            return false;

        $sToken = bin2hex(random_bytes(16));
        $iLifetime = (int)getParam('sys_security_form_token_lifetime');
        if (!$this->query("INSERT INTO `sys_content_drafts` SET `token` = :token, `profile_id` = :profile,
            `module` = :module, `display` = :display, `context_id` = :context, `expires` = :expires", [
            'token' => $sToken, 'profile' => $iProfile, 'module' => $sModule, 'display' => $sDisplay,
            'context' => $iContext, 'expires' => $iLifetime > 0 ? time() + $iLifetime : strtotime('+1 day')
        ]))
            return false;

        return ['id' => (int)$this->lastId(), 'token' => $sToken];
    }

    public function resume($sToken, $iProfile, $sModule, $sDisplay, $iContext)
    {
        if (!is_string($sToken) || !preg_match('/^[a-f0-9]{32}$/D', $sToken))
            return false;

        return $this->getRow("SELECT `id`, `token` FROM `sys_content_drafts` WHERE `token` = :token
            AND `profile_id` = :profile AND `module` = :module AND `display` = :display
            AND `context_id` = :context AND `claimed` = 0 AND `expires` > :now", [
            'token' => $sToken, 'profile' => $iProfile, 'module' => $sModule,
            'display' => $sDisplay, 'context' => $iContext, 'now' => time()
        ]);
    }

    public function isOpen($iId, $iProfile)
    {
        return (bool)$this->getOne("SELECT 1 FROM `sys_content_drafts` WHERE `id` = :id
            AND `profile_id` = :profile AND `claimed` = 0 AND `expires` > :now",
            ['id' => $iId, 'profile' => $iProfile, 'now' => time()]);
    }

    // Only one submission may cross the insertion boundary.
    public function claim($sToken, $iProfile)
    {
        return 1 === $this->query("UPDATE `sys_content_drafts` SET `claimed` = 1 WHERE `token` = :token
            AND `profile_id` = :profile AND `claimed` = 0 AND `expires` > :now",
            ['token' => $sToken, 'profile' => $iProfile, 'now' => time()]);
    }

    public function finish($sToken, $iProfile, $bSaved)
    {
        $sQuery = $bSaved ? "DELETE FROM `sys_content_drafts`" : "UPDATE `sys_content_drafts` SET `claimed` = 0";
        return $this->query($sQuery . " WHERE `token` = :token AND `profile_id` = :profile AND `claimed` = 1",
            ['token' => $sToken, 'profile' => $iProfile]);
    }

    public function prune()
    {
        return $this->query("DELETE FROM `sys_content_drafts` WHERE `expires` <= :now", ['now' => time()]);
    }
}
