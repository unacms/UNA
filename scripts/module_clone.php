<?php
// The offline Git reader supplies committed blobs. No database or installed site is needed.
if (PHP_SAPI !== 'cli' || $argc !== 3)
    exit(1);

define('BX_DOL', true);
require dirname(__DIR__) . '/modules/boonex/developer/classes/BxDevModuleClone.php';

try {
    $input = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
    $clone = new BxDevModuleClone($argv[1], $argv[2]);
    $files = $clone->transform(array_map('base64_decode', $input));
    echo json_encode(array_map('base64_encode', $files), JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
