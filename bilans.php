<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$cfg   = appConfig();
$token = gopaasToken();
$rows  = [];
$error = '';
$q     = trim($_GET['q'] ?? '');

try {
    $params = ['rowPerPage' => 50, 'page' => 1];
    if ($q !== '') {
        $params['textSearch'] = $q;
    }
    $result = gopaasGetModuleRows('bilan', $token, $params);
    $rows   = $result['rows'];
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$current   = 'bilans';
$pageTitle = 'Bilans';
require __DIR__ . '/includes/head.php';
renderAppHeader($cfg['appTitle']);
?>
<main class="max-w-screen-xl mx-auto">
    <div class="px-margin-mobile py-4">
        <form method="get" class="mb-4">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
                <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher un bilan…"
                       class="w-full bg-surface-container border border-outline-variant rounded-xl pl-10 pr-4 py-3 text-sm focus:border-secondary-container outline-none">
            </div>
        </form>

        <?php if ($error): renderError($error); endif; ?>

        <div class="space-y-3">
            <?php if (!$error && !$rows): ?>
                <p class="text-center text-on-surface-variant py-12">Aucun bilan trouvé.</p>
            <?php endif; ?>
            <?php foreach ($rows as $row):
                $recordId = gopaasRecordId($row, 'bilan');
                $intitule = gopaasField($row, 'intitulé', gopaasField($row, 'intitule', gopaasField($row, 'nom')));
                $joueur   = gopaasLabel($row, 'joueur', trim(gopaasField($row, 'prenom') . ' ' . gopaasField($row, 'nom')));
                $moyenne  = gopaasField($row, 'moyenne_generale', gopaasField($row, 'moyenne'));
            ?>
                <div class="bg-surface-container rounded-xl p-4 border-l-4 border-primary shadow-md">
                    <a href="<?= htmlspecialchars(gopaasDetailUrl('bilan.php', 'bilan', $row)) ?>" class="block hover:opacity-90">
                        <h3 class="font-semibold text-lg text-on-surface truncate"><?= htmlspecialchars($intitule ?: 'Bilan') ?></h3>
                        <p class="text-sm text-on-surface-variant mt-1"><?= htmlspecialchars($joueur) ?></p>
                        <?php if ($moyenne): ?>
                            <p class="text-primary font-bold mt-2">Moyenne : <?= htmlspecialchars($moyenne) ?></p>
                        <?php endif; ?>
                    </a>
                    <div class="flex gap-2 mt-3">
                        <a href="<?= htmlspecialchars(gopaasDetailUrl('bilan.php', 'bilan', $row)) ?>"
                           class="inline-flex items-center gap-1 px-3 py-2 rounded-full border border-outline-variant text-on-surface-variant text-xs font-bold uppercase">
                            Fiche
                        </a>
                        <?php if ($recordId): ?>
                        <a href="bulletin.php?id=<?= urlencode($recordId) ?>"
                           class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-secondary-container text-on-secondary-container text-xs font-bold uppercase tracking-wide hover:opacity-90">
                            <span class="material-symbols-outlined text-sm">description</span>
                            Bulletin
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
