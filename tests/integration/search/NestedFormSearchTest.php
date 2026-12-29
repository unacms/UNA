<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

require_once __DIR__ . '/../account/BxDolAccountTestCase.php';
require_once __DIR__ . '/../api/ApiV2Seeds.php';

class NestedFormSearchTest extends BxDolAccountTestCase
{
    use ApiV2Seeds;

    protected function requireModule(string $sName): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sName))
            $this->markTestSkipped($sName . ' is not installed.');
    }

    protected function tearDown(): void
    {
        try {
            self::seedRemovePeople();
        } finally {
            parent::tearDown();
        }
    }

    private const FIELD = 'nested__skills__skill_name';

    // Full page renders define BX_API_PAGE, which deliberately omits the result
    // rows. This test submits the standalone search endpoint in its own request.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSkillsAreOptInAndPageByPerson(): void
    {
        $this->requireModule('bx_persons');
        $oDb = BxDolDb::getInstance();
        $oModule = BxDolModule::getInstance('bx_persons');
        $aConfig = $oModule->_oConfig->CNF;
        $iFirst = $this->seedPooledPerson();
        $iSecond = $this->seedPooledPerson(fn($i) => $i !== $iFirst);
        $iOne = (int)BxDolProfile::getInstance($iFirst)->getContentId();
        $iTwo = (int)BxDolProfile::getInstance($iSecond)->getContentId();
        $sWord = 'Skill' . bin2hex(random_bytes(6));
        $aRows = $aSkills = $aOriginal = [];
        $aGet = $_GET;
        $aParent = &$oDb->fromMemory('sys_objects_form_bx_person', 'getRow', "SELECT * FROM sys_objects_form WHERE object = 'bx_person'");
        $sParams = $aParent['params'];
        try {
            foreach (['bx_person_add', 'bx_person_view'] as $sDisplay) {
                $aOld = $oDb->getRow("SELECT id, active, visible_for_levels FROM sys_form_display_inputs
                    WHERE display_name = :display AND input_name = 'skills'", ['display' => $sDisplay]);
                if ($aOld) {
                    $aOriginal[$sDisplay] = $aOld;
                    $aRows[$sDisplay] = $aOld['id'];
                    $oDb->query('UPDATE sys_form_display_inputs SET active = 1, visible_for_levels = 2147483647 WHERE id = :id',
                        ['id' => $aOld['id']]);
                    continue;
                }
                $oDb->query("INSERT INTO sys_form_display_inputs (display_name, input_name, active, `order`)
                    VALUES (:display, 'skills', 1, 99)", ['display' => $sDisplay]);
                $aRows[$sDisplay] = $oDb->lastId();
            }

            foreach ([$iOne => ['alpha', 'beta'], $iTwo => ['gamma']] as $iPerson => $aWords)
                foreach ($aWords as $sSuffix) {
                    $oDb->query("INSERT INTO bx_persons_skills (content_id, skill_name) VALUES (:id, :name)",
                        ['id' => $iPerson, 'name' => $sWord . $sSuffix]);
                    $aSkills[] = $oDb->lastId();
                }

            // Opt in for this request only, without changing the installed form's parameters.
            $aParent['params'] = '';
            $this->assertSame([], BxDolSearchExtendedQuery::getNestedFields($aConfig));
            $aParent['params'] = serialize(['searchable_nested_forms' => ['bx_person_skills']]);
            $this->assertSame([self::FIELD], array_keys(BxDolSearchExtendedQuery::getNestedFields($aConfig)));

            $aFilter = [self::FIELD => ['value' => $sWord, 'operator' => '=']];
            $aIds = array_map('intval', $oModule->serviceGetSearchResultExtended($aFilter));
            $this->assertEqualsCanonicalizing([$iOne, $iTwo], $aIds);
            $this->assertSame([$aIds[1]], array_map('intval', $oModule->serviceGetSearchResultExtended($aFilter, 1, 1)));
            $this->assertSame([], $oModule->serviceGetSearchResultExtended($aFilter, 2, 1));
            $this->assertSame([], $oModule->serviceGetSearchResultExtended(['nested__skills__content_id' => ['value' => $iOne]]));

            $this->assertSame([], $oModule->serviceGetSearchResultExtended([self::FIELD => ['value' => [[$sWord]]]]));
            $this->assertSame([], $oModule->serviceGetSearchResultExtended([self::FIELD => ['value' => [$sWord, 'beta']]]));

            $_GET['api'] = 1;
            unset($GLOBALS['bxDolClasses']['BxDolSearchExtended!bx_persons']);
            $oSearch = BxDolSearchExtended::getObjectInstance('bx_persons');
            $sForm = json_encode($oSearch->getForm());
            $this->assertStringContainsString(self::FIELD, $sForm);
            $this->assertStringContainsString('block_header', $sForm);
            $this->assertStringNotContainsString('bx_persons_skills', $sForm);
            $aResults = $oSearch->getResults(['cond' => [self::FIELD => $sWord . 'beta']]);
            $this->assertCount(1, $aResults[0]['data']['data']);

            $oDb->query('UPDATE sys_form_display_inputs SET active = 0 WHERE id = :id', ['id' => $aRows['bx_person_view']]);
            $this->assertSame([], BxDolSearchExtendedQuery::getNestedFields($aConfig));
            $this->assertSame([], $oModule->serviceGetSearchResultExtended($aFilter));
        } finally {
            $_GET = $aGet;
            $aParent['params'] = $sParams;
            foreach ($aRows as $sDisplay => $iRow) {
                if (isset($aOriginal[$sDisplay]))
                    $oDb->query('UPDATE sys_form_display_inputs SET active = :active, visible_for_levels = :visible_for_levels WHERE id = :id',
                        $aOriginal[$sDisplay]);
                else
                    $oDb->query('DELETE FROM sys_form_display_inputs WHERE id = :id', ['id' => $iRow]);
            }
            foreach ($aSkills as $iSkill)
                $oDb->query('DELETE FROM bx_persons_skills WHERE skill_id = :id', ['id' => $iSkill]);
            unset($GLOBALS['bxDolClasses']['BxDolSearchExtended!bx_persons']);
            foreach (['bx_person_add', 'bx_person_edit'] as $sDisplay)
                BxDolForm::unSetObjectInstance('bx_person', $sDisplay, false, 'nested_search');
        }
    }
}
