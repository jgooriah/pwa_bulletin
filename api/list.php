<?php

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/auth.php';

if (empty($_SESSION['gopaas_token'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Non authentifié']);
    exit;
}

$cfg   = appConfig();
$token = gopaasToken();
$view  = $_GET['view'] ?? '';
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));

if (!isset($cfg['listViews'][$view]) && !isset($cfg['tables'][$view])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Vue inconnue']);
    exit;
}

try {
    $params = ['rowPerPage' => 50, 'page' => $page];
    if ($q !== '') {
        $params['textSearch'] = $q;
    }
    $result = gopaasGetModuleRows($view, $token, $params);
    echo json_encode(['ok' => true, 'rows' => $result['rows'], 'total' => $result['total']], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
