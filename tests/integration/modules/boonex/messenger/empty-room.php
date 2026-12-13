<?php
if (PHP_SAPI !== 'cli-server')
    exit;
header('Content-Type: application/json');
echo json_encode(['participants' => []]);
