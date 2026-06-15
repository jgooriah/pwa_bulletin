<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$cfg   = appConfig();
$token = gopaasToken();
$id = gopaasRequestId();
$html  = '';
$error = '';

if ($id === '') {
    $error = 'Bilan introuvable.';
} else {
    try {
        $bilan = gopaasGetModuleItem('bilan', $id, $token);
        $joueurCle = gopaasField($bilan, 'joueur', gopaasField($bilan, 'joueur_id'));
        $joueur = null;
        if ($joueurCle !== '') {
            try {
                $joueur = gopaasGetItem($cfg['tables']['joueur'], $joueurCle, $token);
            } catch (Throwable) {
                // Joueur optionnel si cle invalide
            }
        }
        $context = buildBulletinContext($bilan, $joueur);
        $template = file_get_contents(__DIR__ . '/templates/bulletin/template.html');
        $html = mergeBulletinTemplate($template, $context);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$current   = 'bilans';
$pageTitle = 'Bulletin';
require __DIR__ . '/includes/head.php';
?>
<link rel="stylesheet" href="templates/bulletin/bulletin.css">
<?php renderAppHeader('Bulletin', true, 'bilans.php'); ?>

<?php if ($error): ?>
<main class="px-margin-mobile py-4"><?php renderError($error); ?></main>
<?php else: ?>
<div class="bulletin-toolbar sticky top-16 z-30 bg-surface border-b border-outline-variant px-margin-mobile py-3 flex gap-3">
    <button type="button" onclick="window.print()"
            class="flex-1 inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-secondary-container text-on-secondary-container font-bold text-sm uppercase tracking-wide">
        <span class="material-symbols-outlined text-sm">print</span>
        Imprimer / PDF
    </button>
    <a href="bilans.php"
       class="inline-flex items-center justify-center px-4 py-3 rounded-xl border border-outline-variant text-on-surface-variant text-sm font-medium">
        Retour
    </a>
</div>
<div class="bulletin-page">
    <?= $html ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/nav.php'; ?>
