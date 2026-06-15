<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$cfg   = appConfig();
$token = gopaasToken();
$id = gopaasRequestId();
$item  = null;
$linkedRows = [];
$error = '';

if ($id === '') {
    $error = 'Observation introuvable.';
} else {
    try {
        $item = gopaasGetModuleItem('observation', $id, $token);
        $obsCle = gopaasField($item, 'cle');
        if ($obsCle === '') {
            $obsCle = gopaasRecordId($item, 'observation');
        }
        $linked = gopaasGetLinkedRows('observation', $obsCle, $token, ['rowPerPage' => 50]);
        $linkedRows = $linked['rows'];
    } catch (Throwable $e) {
        handleGopaasAuthError($e);
        $error = $e->getMessage();
    }
}

$current   = 'observations';
$pageTitle = 'Observation';
require __DIR__ . '/includes/head.php';
renderAppHeader('Observation', true, 'observations.php');
?>
<main class="max-w-3xl mx-auto px-margin-mobile py-4">
    <?php if ($error): renderError($error); endif; ?>
    <?php if ($item): ?>
        <div class="bg-surface-container rounded-xl p-5 border border-outline-variant space-y-4">
            <h2 class="font-display text-xl font-bold text-primary"><?= htmlspecialchars(trim(gopaasField($item, 'prenom') . ' ' . gopaasField($item, 'nom')) ?: 'Observation') ?></h2>
            <?php foreach ([
                'Joueur' => gopaasLabel($item, 'joueur'),
                'Formation' => gopaasField($item, 'formation'),
                'Type de contrôle' => gopaasLabel($item, 'controle_type', gopaasLabel($item, 'type')),
                'Date' => gopaasField($item, 'date'),
                'Heure' => gopaasField($item, 'heure'),
                'Bilan' => gopaasLabel($item, 'bilan'),
            ] as $label => $val):
                if ($val === '') continue;
            ?>
                <div>
                    <p class="text-xs uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars($label) ?></p>
                    <p class="text-on-surface mt-1"><?= nl2br(htmlspecialchars($val)) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <h3 class="font-display text-lg font-bold text-secondary mb-3 mt-6">Bilans liés</h3>
        <div class="space-y-3">
            <?php if (!$linkedRows): ?>
                <p class="text-on-surface-variant text-sm">Aucun bilan lié.</p>
            <?php endif; ?>
            <?php foreach ($linkedRows as $row):
                $rowId = gopaasRecordId($row, $cfg['linkedChildModules']['observation'] ?? 'bilan');
            ?>
                <a href="bulletin.php?id=<?= urlencode($rowId) ?>" class="block bg-surface-container rounded-xl p-4 border-l-4 border-secondary-container hover:bg-surface-container-high transition-colors">
                    <p class="font-semibold"><?= htmlspecialchars(gopaasField($row, 'intitulé', gopaasField($row, 'intitule', 'Bilan'))) ?></p>
                    <p class="text-sm text-primary font-bold mt-1">Moyenne : <?= htmlspecialchars(gopaasField($row, 'moyenne_generale', gopaasField($row, 'moyenne', '—'))) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
