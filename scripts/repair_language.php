<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Audit an installed language after a missing or incomplete language pack update.
 * Use the language code and module URI. Install the matching pack version first.
 *   php scripts/repair_language.php en system
 *   php scripts/repair_language.php en system --apply
 * Existing translations, including intentionally empty ones, are never reset.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 3 && !($argc === 4 && $argv[3] === '--apply')) {
    fwrite(STDERR, "Usage: php scripts/repair_language.php LANGUAGE MODULE_URI [--apply]\n");
    exit(2);
}

require_once __DIR__ . '/../inc/header.inc.php';

$bApply = $argc === 4;
try {
    $aKeys = BxDolStudioLanguagesUtils::getInstance()->repairMissingTranslations($argv[1], $argv[2], $bApply);
    foreach ($aKeys as $sKey)
        echo $sKey, PHP_EOL;
    printf("%d missing translations. %s\n", count($aKeys), $bApply
        ? 'Repair complete and language cache rebuilt.'
        : 'Dry run. Use --apply to repair and recompile.');
} catch (InvalidArgumentException | BxDolStudioLanguageRepairException $oError) {
    fwrite(STDERR, $oError->getMessage() . PHP_EOL);
    exit(1);
}
