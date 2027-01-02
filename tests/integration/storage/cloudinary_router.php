<?php

// Local Cloudinary double. Never serve the fixture from an installed site.
if (PHP_SAPI !== 'cli-server' || ($_POST['api_key'] ?? null) !== '123' || empty($_POST['signature'])) {
    http_response_code(400);
    exit;
}

header('Content-Type: application/json');
switch ($_SERVER['REQUEST_URI']) {
    case '/v1_1/una-demo/raw/upload':
        if (!is_uploaded_file($_FILES['file']['tmp_name'] ?? '') || $_POST['overwrite'] !== 'false') {
            http_response_code(400);
            exit;
        }
        echo json_encode(['public_id' => $_POST['public_id'], 'type' => $_POST['type'],
            'resource_type' => 'raw', 'bytes' => $_FILES['file']['size']]);
        break;
    case '/v1_1/una-demo/raw/rename':
        echo json_encode(['public_id' => $_POST['to_public_id'], 'type' => $_POST['to_type'], 'resource_type' => 'raw']);
        break;
    case '/v1_1/una-demo/raw/destroy':
        echo json_encode(['result' => 'ok']);
        break;
    default:
        http_response_code(404);
}
