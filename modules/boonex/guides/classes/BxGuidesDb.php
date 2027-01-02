<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module database queries
 */
class BxGuidesDb extends BxBaseModTextDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getProgress(int $iGuide, int $iProfile, int $iRevision): int
    {
        return (int)$this->getOne("SELECT `percent` FROM `bx_guides_progress`
            WHERE `guide_id` = :guide AND `profile_id` = :profile AND `revision` = :revision",
            ['guide' => $iGuide, 'profile' => $iProfile, 'revision' => $iRevision]);
    }

    public function saveProgress(int $iGuide, int $iProfile, int $iRevision, int $iPercent): bool
    {
        // A late request or rereading an earlier step must not undo progress.
        return $this->query("INSERT INTO `bx_guides_progress` (`guide_id`, `profile_id`, `revision`, `percent`)
            VALUES (:guide, :profile, :revision, :percent) ON DUPLICATE KEY UPDATE
            `percent` = IF(`revision` < VALUES(`revision`), VALUES(`percent`),
                IF(`revision` = VALUES(`revision`), GREATEST(`percent`, VALUES(`percent`)), `percent`)),
            `revision` = GREATEST(`revision`, VALUES(`revision`))",
            ['guide' => $iGuide, 'profile' => $iProfile, 'revision' => $iRevision, 'percent' => $iPercent]) !== false;
    }

    public function clearGuideProgress(int $iGuide): void
    {
        $this->query("DELETE FROM `bx_guides_progress` WHERE `guide_id` = :guide", ['guide' => $iGuide]);
    }

    public function clearReaderProgress(int $iProfile): void
    {
        $this->query("DELETE FROM `bx_guides_progress` WHERE `profile_id` = :profile", ['profile' => $iProfile]);
    }
}

/** @} */
