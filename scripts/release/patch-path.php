<?php

// PHP treats the uppercase A and B in historic UNA packs as unknown qualifiers.
function unaPatchBefore(string $sLeft, string $sRight): bool
{
    $aQualifiers = ['.A' => '.alpha', '.B' => '.beta'];
    return version_compare(strtr($sLeft, $aQualifiers), strtr($sRight, $aQualifiers), '<');
}

/**
 * A system patch contains a single forward path. When there is a direct
 * stable release, prefer it over walking through its pre-releases.
 */
function unaPatchPath(string $sRoot, string $sFrom, string $sTo): array
{
    $sVersion = '/^\d+\.\d+\.\d+(?:\.(?:A|B|RC)\d+)?$/D';
    if (!preg_match($sVersion, $sFrom) || !preg_match($sVersion, $sTo) || !unaPatchBefore($sFrom, $sTo)) {
        throw new InvalidArgumentException("Invalid patch range $sFrom to $sTo");
    }

    // Read literal paths once. Workspace names can contain glob metacharacters.
    $aEntries = scandir($sRoot);
    if ($aEntries === false) {
        throw new RuntimeException("Cannot read upgrade folder $sRoot");
    }
    $aQueue = [$sFrom => []];
    $aSeen = [$sFrom => true];
    while ($aQueue) {
        $sStart = array_key_first($aQueue);
        $aSteps = array_shift($aQueue);
        foreach ($aEntries as $sStep) {
            if (!str_starts_with($sStep, "$sStart-") || !is_dir("$sRoot/$sStep")) {
                continue;
            }
            [, $sEnd] = explode('-', $sStep, 2);
            if (isset($aSeen[$sEnd]) || !preg_match($sVersion, $sEnd)
                || !unaPatchBefore($sStart, $sEnd) || unaPatchBefore($sTo, $sEnd)) {
                continue;
            }

            $aPath = [...$aSteps, $sStep];
            if ($sEnd === $sTo) {
                return $aPath;
            }

            $aSeen[$sEnd] = true;
            $aQueue[$sEnd] = $aPath;
        }
    }
    throw new RuntimeException("No continuous upgrade path from $sFrom to $sTo");
}

function unaPatchIncludes(string $sRoot, string $sFrom, string $sTo): string
{
    $aIncludes = [];
    foreach (unaPatchPath($sRoot, $sFrom, $sTo) as $sStep) {
        foreach (['check.php', 'files/inc/version.inc.php'] as $sFile) {
            if (!is_file("$sRoot/$sStep/$sFile")) {
                throw new RuntimeException("Incomplete upgrade step $sStep, missing $sFile");
            }
        }
        $aIncludes[] = "files/$sStep/**/*";
    }
    return implode(',', $aIncludes);
}

// Phing captures stdout as the fileset patterns. Diagnostics go to stderr.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        echo unaPatchIncludes(dirname(__DIR__, 2) . '/upgrade/files', $argv[1] ?? '', $argv[2] ?? '');
    } catch (Throwable $oError) {
        fwrite(STDERR, $oError->getMessage() . PHP_EOL);
        exit(1);
    }
}
