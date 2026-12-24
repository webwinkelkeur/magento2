<?php

header('Content-Type: application/json');
$endpoint = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$mode = trim(file_get_contents(getenv('FIXTURES') . '/mode'));
if ($mode === 'timeout') {
    sleep(6);
}
if ($mode === 'failure') {
    http_response_code(503);
    exit('private diagnostic');
}
if ($mode === 'error') {
    exit(json_encode(['status' => 'error', 'message' => 'Unavailable <em>fixture</em>']));
}
if ($endpoint === 'magento_sync_url') {
    exit('{}');
}
if (($_GET['code'] ?? '') !== 'fixture.key' || !in_array($_GET['id'] ?? '', ['42', '43'], true)) {
    http_response_code(401);
    exit;
}
switch ($endpoint) {
    case 'ratings_summary.json':
        $data = ['amount' => 127, 'rating_average' => 9.2];
        break;
    case 'webshop.json':
        $data = [
            'name' => 'Shop ' . $_GET['id'], 'logo' => '',
            'languages' => [['main' => true, 'iso' => 'en', 'url' => 'https://example.test/reviews']],
        ];
        break;
    case 'order_permissions.json':
        exit(json_encode(['has_consent' => $mode === 'consent' && !empty($_GET['orderNumber'])]));
    case 'invitations.json':
        file_put_contents(getenv('FIXTURES') . '/posts', json_encode($_POST) . "\n", FILE_APPEND);
        $data = [];
        break;
    default:
        http_response_code(404);
        exit;
}
echo json_encode(['status' => 'success', 'message' => 'OK', 'data' => $data]);
