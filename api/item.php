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
$table = $_GET['table'] ?? '';
$id    = trim($_GET['id'] ?? $_GET['cle'] ?? '');

if (!isset($cfg['tables'][$table]) || $id === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Paramètres invalides']);
    exit;
}

try {
    $item = gopaasGetModuleItem($table, $id, $token);
    echo json_encode(['ok' => true, 'item' => $item], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
