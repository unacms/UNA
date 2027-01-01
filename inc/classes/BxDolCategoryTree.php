<?php defined('BX_DOL') or die('hack attempt');

/**
 * Category values can be reused when a Studio list entry is deleted. Store the parent
 * row id and resolve it inside the same list, never against another list or the URL.
 */
class BxDolCategoryTree
{
    public static function parentId($aRow)
    {
        $mixedData = $aRow['Data'] ?? '';
        if (is_string($mixedData) && str_contains($mixedData, '"category_parent_id"') && bx_is_serialized($mixedData))
            $mixedData = unserialize($mixedData, ['allowed_classes' => false]);

        return is_array($mixedData) ? (int)($mixedData['category_parent_id'] ?? 0) : 0;
    }

    /** Preorder in Studio sibling order. Invalid edges become roots, including cycles. */
    public static function arrange(array $aRows)
    {
        $aValues = $aParents = [];
        foreach ($aRows as $mKey => $aRow) {
            if (($aRow['Value'] ?? '') === '' || empty($aRow['id']))
                continue;
            if (!empty($aRow['Data']) && ($iParent = self::parentId($aRow)))
                $aParents[$mKey] = $iParent;
        }
        if (!$aParents)
            return $aRows;

        foreach ($aRows as $mKey => $aRow)
            if (($aRow['Value'] ?? '') !== '' && !empty($aRow['id']))
                $aValues[$aRow['id']] = $mKey;

        $aRoots = $aChildren = [];
        foreach ($aRows as $mKey => $aRow) {
            $mParent = $aValues[$aParents[$mKey] ?? 0] ?? null;
            if ($mParent === null || $mParent === $mKey)
                $aRoots[] = $mKey;
            else
                $aChildren[$mParent][] = $mKey;
        }

        $aOrdered = [];
        // A second pass also lists components with no root after a corrupt import.
        foreach ([$aRoots, array_keys($aRows)] as $aStart) {
            foreach ($aStart as $mStart) {
                if (isset($aOrdered[$mStart]))
                    continue;
                $aStack = [[$mStart, null, 0]];
                while ($aStack) {
                    [$mKey, $mParent, $iDepth] = array_pop($aStack);
                    if (isset($aOrdered[$mKey]))
                        continue;
                    $aOrdered[$mKey] = $aRows[$mKey];
                    if ($iDepth) {
                        $aOrdered[$mKey]['category_parent'] = $aRows[$mParent]['Value'];
                        $aOrdered[$mKey]['category_depth'] = $iDepth;
                    }
                    foreach (array_reverse($aChildren[$mKey] ?? []) as $mChild)
                        $aStack[] = [$mChild, $mKey, $iDepth + 1];
                }
            }
        }

        return $aOrdered;
    }

    /** Restricted ancestors contribute neither names nor counts. Keep independently visible children. */
    public static function visibleRows(array $aRows, array $aRestricted)
    {
        $aHidden = array_fill_keys($aRestricted, true);
        $aVisible = $aNearest = [];
        foreach ($aRows as $mKey => $aRow) {
            $mParent = isset($aRow['category_parent']) ? ($aNearest[$aRow['category_parent']] ?? null) : null;
            if (isset($aHidden[$mKey])) {
                $aNearest[$mKey] = $mParent;
                continue;
            }
            $aNearest[$mKey] = $mKey;
            if ($mParent === null)
                unset($aRow['category_parent'], $aRow['category_depth']);
            else {
                $aRow['category_parent'] = $mParent;
                $aRow['category_depth'] = ($aVisible[$mParent]['category_depth'] ?? 0) + 1;
            }
            $aVisible[$mKey] = $aRow;
        }

        return $aVisible;
    }

    public static function parentOptions(array $aRows, $sValue)
    {
        $aRows = self::arrange($aRows);
        $aExcluded = array_fill_keys(self::branch($aRows, $sValue), true);
        $aOptions = [0 => _t('_adm_form_txt_labels_parent_empty')];
        foreach ($aRows as $aRow) {
            if ($aRow['Value'] !== '' && !isset($aExcluded[$aRow['Value']]))
                $aOptions[$aRow['id']] = self::label(_t($aRow['LKey']), $aRow);
        }
        return $aOptions;
    }

    public static function label($sName, array $aRow)
    {
        return str_repeat('› ', min(8, $aRow['category_depth'] ?? 0)) . $sName;
    }

    /** All descendants are contiguous in preorder. */
    public static function branch(array $aRows, $sValue)
    {
        $iDepth = null;
        $aBranch = [];
        foreach ($aRows as $aRow) {
            $iLevel = $aRow['category_depth'] ?? 0;
            if ($iDepth === null) {
                if ((string)$aRow['Value'] !== (string)$sValue)
                    continue;
                $iDepth = $iLevel;
            } elseif ($iLevel <= $iDepth)
                break;

            $aBranch[] = $aRow['Value'];
        }
        return $aBranch;
    }

    public static function counts(array $aRows, array $aCounts)
    {
        foreach (array_reverse($aRows, true) as $aRow) {
            if (isset($aRow['category_parent']) && !empty($aCounts[$aRow['Value']])) {
                $mParent = $aRow['category_parent'];
                $aCounts[$mParent] = ($aCounts[$mParent] ?? 0) + $aCounts[$aRow['Value']];
            }
        }
        return $aCounts;
    }
}
