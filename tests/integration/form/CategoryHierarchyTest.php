<?php

class CategoryHierarchyTest extends BxDolIntegrationTestCase
{
    private function row($iId, $sValue, $iParent = 0)
    {
        return ['id' => $iId, 'Value' => $sValue, 'LKey' => '_sys_please_select',
            'Data' => $iParent ? serialize(['category_parent_id' => $iParent, 'icon' => 'folder']) : ''];
    }

    public function testSiblingOrderSelectionAndCounts(): void
    {
        $aRows = [
            '' => $this->row(10, ''),
            4 => $this->row(14, '4', 12),
            3 => $this->row(13, '3', 11),
            1 => $this->row(11, '1'),
            2 => $this->row(12, '2', 11),
            5 => $this->row(15, '5'),
        ];
        $aTree = BxDolCategoryTree::arrange($aRows);
        $this->assertSame(['', 1, 3, 2, 4, 5], array_keys($aTree));
        $this->assertSame(2, $aTree[4]['category_depth']);
        $this->assertSame(['1', '3', '2', '4'], BxDolCategoryTree::branch($aTree, 1));
        $this->assertSame(['2', '4'], BxDolCategoryTree::branch($aTree, '2'));
        $this->assertSame([0, 11, 13, 15], array_keys(BxDolCategoryTree::parentOptions($aRows, 2)));
        $this->assertSame([0, 15], array_keys(BxDolCategoryTree::parentOptions($aRows, 1)));
        $aCounts = BxDolCategoryTree::counts($aTree, [1 => 1, 4 => 5, 5 => 7]);
        $this->assertSame(6, $aCounts[1]);
        $this->assertSame(5, $aCounts[2]);
        $this->assertSame(7, $aCounts[5]);
        $this->assertSame($aRows[4]['Data'], $aTree[4]['Data']);

        $aVisible = BxDolCategoryTree::visibleRows($aTree, [2]);
        $this->assertSame(['1', '3', '4'], BxDolCategoryTree::branch($aVisible, '1'));
        $this->assertSame(1, $aVisible[4]['category_depth']);
        $this->assertArrayNotHasKey(2, $aVisible);
    }

    public function testDeletedOrCircularParentNeverLosesRows(): void
    {
        $aRows = [1 => $this->row(111, '1', 12), 2 => $this->row(12, '2', 11)];
        $aTree = BxDolCategoryTree::arrange($aRows);
        $this->assertSame([2, 1], array_keys($aTree));
        $this->assertArrayNotHasKey('category_parent', $aTree[2]);
        $aRows[1]['id'] = 11;
        $aTree = BxDolCategoryTree::arrange($aRows);
        $this->assertSame([1, 2], array_keys($aTree));
        $this->assertArrayNotHasKey('category_parent', $aTree[1]);
        $this->assertSame(['1', '2'], BxDolCategoryTree::branch($aTree, 1));
    }

    public function testCategoryRestrictionUsesOnlyTheSelectedBranch(): void
    {
        $aRows = [1 => $this->row(11, '1'), 2 => $this->row(12, '2', 11), 3 => $this->row(13, '3')];
        $oCategory = new class($aRows) extends BxDolCategory {
            private $rows;
            public function __construct($aRows) {
                $this->rows = BxDolCategoryTree::arrange($aRows);
                $this->_sObject = 'test';
                $this->_aObject = ['field' => 'cat', 'table' => 'entries'];
            }
            protected function getCategoryRows() { return $this->rows; }
        };
        $oResult = (object)['aCurrent' => []];
        $oCategory->setSearchCondition($oResult, '1');
        $this->assertSame(['1', '2'], $oResult->aCurrent['restriction']['category_test']['value']);
        $this->assertSame('in', $oResult->aCurrent['restriction']['category_test']['operator']);
        $oCategory->setSearchCondition($oResult, '3');
        $this->assertSame('3', $oResult->aCurrent['restriction']['category_test']['value']);
        $this->assertSame('=', $oResult->aCurrent['restriction']['category_test']['operator']);
    }
}
