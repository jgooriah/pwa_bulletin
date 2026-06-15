<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$token = gopaasToken();
$id    = gopaasRequestId();
$item  = null;
$error = '';

if ($id === '') {
    $error = 'Bilan introuvable.';
} else {
    try {
        $item = gopaasGetModuleItem('bilan', $id, $token);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$current   = 'bilans';
$pageTitle = 'Fiche bilan';
require __DIR__ . '/includes/head.php';
renderAppHeader('Fiche bilan', true, 'bilans.php');
?>
<main class="max-w-3xl mx-auto px-margin-mobile py-4">
    <?php if ($error): renderError($error); endif; ?>
    <?php if ($item): ?>
        <div class="bg-surface-container rounded-xl p-5 border border-outline-variant mb-4">
            <h2 class="font-display text-xl font-bold text-primary mb-2">
                <?= htmlspecialchars(gopaasField($item, 'intitulé', gopaasField($item, 'intitule', 'Bilan'))) ?>
            </h2>
            <p class="text-on-surface-variant"><?= htmlspecialchars(gopaasLabel($item, 'joueur')) ?></p>
            <?php if (gopaasField($item, 'moyenne_generale', gopaasField($item, 'moyenne'))): ?>
                <p class="text-primary font-bold text-2xl mt-3">
                    <?= htmlspecialchars(gopaasField($item, 'moyenne_generale', gopaasField($item, 'moyenne'))) ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="bg-surface-container rounded-xl p-5 border border-outline-variant space-y-4 mb-4">
            <?php foreach ([
                'Tactique' => gopaasField($item, 'tactique', gopaasField($item, 'appreciation_tactique')),
                'Physique' => gopaasField($item, 'physique', gopaasField($item, 'appreciation_physique')),
                'Technique' => gopaasField($item, 'technique', gopaasField($item, 'appreciation_technique')),
                'Mental' => gopaasField($item, 'mental', gopaasField($item, 'appreciation_mental')),
            ] as $label => $val):
                if ($val === '') continue;
            ?>
                <div>
                    <p class="text-xs uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars($label) ?></p>
                    <p class="text-on-surface mt-1"><?= nl2br(htmlspecialchars($val)) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <a href="bulletin.php?id=<?= urlencode(gopaasRecordId($item, 'bilan') ?: $id) ?>"
           class="flex items-center justify-center gap-2 w-full py-4 rounded-xl bg-secondary-container text-on-secondary-container font-bold text-sm uppercase tracking-wide">
            <span class="material-symbols-outlined">description</span>
            Générer le bulletin
        </a>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
