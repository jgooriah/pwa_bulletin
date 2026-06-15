<?php

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/auth.php';

if (empty($_SESSION['gopaas_token'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Non authentifié']);
    exit;
}

$cle = trim($_GET['id'] ?? $_GET['cle'] ?? '');
if ($cle === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'cle requise']);
    exit;
}

$cfg   = appConfig();
$token = gopaasToken();

try {
    $bilan = gopaasGetModuleItem('bilan', $cle, $token);
    $joueurCle = gopaasField($bilan, 'joueur', gopaasField($bilan, 'joueur_id'));
    $joueur = null;
    if ($joueurCle !== '') {
        try {
            $joueur = gopaasGetItem($cfg['tables']['joueur'], $joueurCle, $token);
        } catch (Throwable) {
        }
    }
    $context = buildBulletinContext($bilan, $joueur);
    $template = file_get_contents(dirname(__DIR__) . '/templates/bulletin/template.html');
    $html = mergeBulletinTemplate($template, $context);

    echo json_encode([
        'ok'      => true,
        'html'    => $html,
        'context' => $context,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
