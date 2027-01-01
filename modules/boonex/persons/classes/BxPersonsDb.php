<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Persons module database queries
 */
class BxPersonsDb extends BxBaseModProfileDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getSkills($iId)
    {
        return $this->getNestedBy(['type' => 'content_id', 'id' => $iId, 'key_name' => 'skill_id'], 'bx_persons_skills');
    }

    public function primeSkills($iId)
    {
        $this->primeContentInfos([$iId]);
        $this->_setScopedRows('bx_persons_skills', 'skill_id', $this->getSkills($iId));
    }

    public function getSkill($iSkill)
    {
        $aSkill = [];
        if ($this->_getScopedRow('bx_persons_skills', 'skill_id', $iSkill, $aSkill)) {
            return $aSkill;
        }

        return $this->getNestedBy(['type' => 'id', 'id' => $iSkill, 'key_name' => 'skill_id'], 'bx_persons_skills');
    }

    public function getSkillForm($sObject, $sDisplay)
    {
        $aForm = [];
        if (!$this->_getScopedRow('sys_form_inputs', $sDisplay, 0, $aForm)) {
            $aForm = BxDolFormQuery::getFormArray($sObject, $sDisplay);
            $this->_setScopedRows('sys_form_inputs', $sDisplay, [$aForm]);
        }
        return $aForm;
    }

    // A rename must invalidate old links as well as the count. Keep the nested
    // row, but give the changed skill a new field vote id.
    public function refreshSkillFields($iContentId, $iAuthor, $aBefore, $bRateable)
    {
        $aAfter = $this->getSkills($iContentId);
        $aChanged = [];
        foreach ($aBefore as $iSkill => $aSkill) {
            if (isset($aAfter[$iSkill]) && $aSkill['skill_name'] !== $aAfter[$iSkill]['skill_name']) {
                $aChanged[] = (int)$iSkill;
            }
        }

        if (!$aChanged) {
            return;
        }

        $this->removeSkillFields($iContentId, $aChanged);
        if ($bRateable) {
            $sIds = implode(',', $aChanged);
            $this->query("INSERT INTO `sys_form_fields_ids` (`object_form`, `module`, `field_name`, `content_id`, `author_id`, `nested_content_id`)
                SELECT 'bx_person', 'bx_persons', 'skills', `content_id`, :author, `skill_id` FROM `bx_persons_skills`
                WHERE `content_id` = :content AND `skill_id` IN ($sIds)", ['author' => $iAuthor, 'content' => $iContentId]);
        }
    }

    public function deleteNestedById($iNestedId, $sTableKey, $sTableName)
    {
        if ($sTableName !== 'bx_persons_skills' || $sTableKey !== 'skill_id') {
            return parent::deleteNestedById($iNestedId, $sTableKey, $sTableName);
        }

        $aSkill = $this->getNestedBy(['type' => 'id', 'id' => $iNestedId, 'key_name' => $sTableKey], $sTableName);
        if (!$aSkill || !parent::deleteNestedById($iNestedId, $sTableKey, $sTableName)) {
            return false;
        }

        $this->removeSkillFields($aSkill['content_id'], [$iNestedId]);
        return true;
    }

    public function removeSkillFields($iContentId, $aSkills = [])
    {
        $sFilter = $aSkills ? " AND `nested_content_id` IN (" . implode(',', array_map('intval', $aSkills)) . ")" : '';
        $aIds = $this->getColumn("SELECT `id` FROM `sys_form_fields_ids` WHERE `object_form` = 'bx_person' AND `field_name` = 'skills'
            AND `module` = 'bx_persons' AND `content_id` = :content" . $sFilter, ['content' => $iContentId]);
        if (!$aIds) {
            return;
        }

        $sIds = implode(',', array_map('intval', $aIds));
        $this->query("DELETE FROM `sys_form_fields_ids` WHERE `id` IN ($sIds)");
        foreach (['sys_form_fields_votes', 'sys_form_fields_votes_track', 'sys_form_fields_reaction', 'sys_form_fields_reaction_track'] as $sTable) {
            $this->query("DELETE FROM `$sTable` WHERE `object_id` IN ($sIds)");
        }
    }
}

/** @} */
