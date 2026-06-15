<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$cfg   = appConfig();
$token = gopaasToken();
$id = gopaasRequestId();
$item  = null;
$error = '';

if ($id === '') {
    $error = 'Match introuvable.';
} else {
    try {
        $item = gopaasGetModuleItem('match', $id, $token);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$current   = 'matchs';
$pageTitle = 'Détail match';
require __DIR__ . '/includes/head.php';
renderAppHeader('Détail match', true, 'index.php');
?>
<main class="max-w-3xl mx-auto px-margin-mobile py-4">
    <?php if ($error): renderError($error); endif; ?>
    <?php if ($item): ?>
        <?php
        $domicile  = gopaasLabel($item, 'equipe_domicile', gopaasLabel($item, 'domicile', gopaasField($item, 'nom')));
        $exterieur = gopaasLabel($item, 'equipe_exterieur', gopaasLabel($item, 'exterieur'));
        $scoreD    = gopaasField($item, 'score_domicile', gopaasField($item, 'score_local'));
        $scoreE    = gopaasField($item, 'score_exterieur', gopaasField($item, 'score_visiteur'));
        ?>
        <section class="relative rounded-xl overflow-hidden mb-6 aspect-[16/9] bg-surface-container-high border border-outline-variant">
            <div class="absolute inset-0 bg-gradient-to-t from-background via-background/80 to-transparent flex flex-col items-center justify-center text-center p-6">
                <p class="text-xs uppercase tracking-widest text-on-surface-variant mb-2"><?= htmlspecialchars(gopaasLabel($item, 'competition', gopaasLabel($item, 'ligue'))) ?></p>
                <div class="flex items-center justify-center gap-6 w-full max-w-md">
                    <div class="flex-1 text-center">
                        <span class="material-symbols-outlined text-4xl text-primary mb-2">shield</span>
                        <p class="font-display font-bold text-secondary text-lg"><?= htmlspecialchars($domicile) ?></p>
                    </div>
                    <div class="font-display text-4xl font-bold text-secondary-container">
                        <?= htmlspecialchars(($scoreD !== '' ? $scoreD : '–') . ' - ' . ($scoreE !== '' ? $scoreE : '–')) ?>
                    </div>
                    <div class="flex-1 text-center">
                        <span class="material-symbols-outlined text-4xl text-primary mb-2">shield</span>
                        <p class="font-display font-bold text-secondary text-lg"><?= htmlspecialchars($exterieur) ?></p>
                    </div>
                </div>
                <p class="text-sm text-on-surface-variant mt-4 inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">location_on</span>
                    <?= htmlspecialchars(gopaasLabel($item, 'lieu', gopaasLabel($item, 'stade'))) ?>
                </p>
            </div>
        </section>

        <div class="bg-surface-container rounded-xl p-5 border border-outline-variant space-y-4">
            <h2 class="font-display text-lg font-bold text-secondary uppercase tracking-tight border-b border-outline-variant pb-2">Informations</h2>
            <?php
            $fields = [
                'Date' => gopaasField($item, 'date', gopaasField($item, 'date_match')),
                'Statut' => gopaasLabel($item, 'statut', gopaasLabel($item, 'etat')),
                'Arbitre' => gopaasField($item, 'arbitre'),
                'Notes' => gopaasField($item, 'notes', gopaasField($item, 'commentaire')),
            ];
            foreach ($fields as $label => $val):
                if ($val === '') continue;
            ?>
                <div>
                    <p class="text-xs uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars($label) ?></p>
                    <p class="text-on-surface mt-1"><?= nl2br(htmlspecialchars($val)) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
