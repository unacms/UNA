<?php
/**
 * Run php scripts/template-style-classes.php after changing a template's
 * BxTemplConfig or LESS. Studio reads only the generated module metadata.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

final class TemplateStyleClasses
{
    public static function build(string $sRoot, string $sTemplate): array
    {
        $sConfig = '';
        foreach (token_get_all(file_get_contents($sTemplate . '/scripts/BxTemplConfig.php')) as $token) {
            if (is_string($token) || !in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $sConfig .= is_string($token) ? $token : $token[1];
            }
        }
        if (!preg_match('/\$sName\s*=\s*\'([\w-]+)\'/', $sConfig, $aModule)) {
            return [];
        }

        // Only direct assignments from a setting. Computed values and arbitrary
        // custom PHP cannot be reliably traced without executing the template.
        preg_match_all('/\[\'aLessConfig\'\]\[\'([\w-]+)\'\]\s*=\s*\$this->\w+\(\$sName\s*\.\s*\'(_\w+)\'/',
            $sConfig, $aSettings, PREG_SET_ORDER);
        $aClasses = [];
        foreach (array_merge(glob($sRoot . '/template/css/[!_]*.less'), glob($sTemplate . '/css/[!_]*.less')) as $sFile) {
            self::collect(file_get_contents($sFile), $aClasses);
        }

        $aResult = [];
        foreach ($aSettings as [, $sVariable, $sSuffix]) {
            if (isset($aClasses[$sVariable])) {
                $sOption = $aModule[1] . $sSuffix;
                $aResult[$sOption] = ($aResult[$sOption] ?? []) + $aClasses[$sVariable];
            }
        }

        ksort($aResult);
        return array_map(static fn($aSet) => array_keys($aSet), $aResult);
    }

    private static function collect(string $sLess, array &$aClasses): void
    {
        $sLess = preg_replace('~/\*.*?\*/|^\h*//[^\n]*~ms', '', $sLess);
        $sLess = str_replace('.@{bx-root-class-name}', '', $sLess);
        // Inspect leaf rules, including grouped selectors inside media queries.
        preg_match_all('/([^{};]+)\{([^{}]*)\}/', $sLess, $aRules, PREG_SET_ORDER);
        foreach ($aRules as [, $sSelectors, $sBody]) {
            // Negative selectors and attribute values are not classes to apply.
            $sSelectors = preg_replace('/:(?:not|has)\([^()]*\)|\[[^\]]*\]/', '', $sSelectors);
            preg_match_all('/\.([a-zA-Z_][\w-]*)/', $sSelectors, $aNames);
            preg_match_all('/@([\w-]+)/', $sBody, $aVariables);
            $aSet = array_fill_keys($aNames[0], true);
            if ($aSet) {
                foreach ($aVariables[1] as $sVariable) {
                    $aClasses[$sVariable] = ($aClasses[$sVariable] ?? []) + $aSet;
                }
            }
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $sRoot = dirname(__DIR__);
    foreach (glob($sRoot . '/modules/*/*/data/template/system/scripts/BxTemplConfig.php') as $sConfig) {
        $sTemplate = dirname($sConfig, 2);
        $aIndex = TemplateStyleClasses::build($sRoot, $sTemplate);
        if ($aIndex) {
            $aLines = [];
            foreach ($aIndex as $sKey => $aClasses) {
                $aLines[] = '  ' . json_encode($sKey) . ': ' . json_encode($aClasses);
            }
            $sFile = $sTemplate . '/style-classes.json';
            if (file_put_contents($sFile, "{\n" . implode(",\n", $aLines) . "\n}\n") === false) {
                exit(1);
            }
            echo $sFile, ' ', count($aIndex), PHP_EOL;
        }
    }
}
