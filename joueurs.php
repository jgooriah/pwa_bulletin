<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

requireLogin();

$cfg   = appConfig();
$token = gopaasToken();
$rows  = [];
$error = '';
$q     = trim($_GET['q'] ?? '');
$cat   = trim($_GET['cat'] ?? '');

$categories = gopaasJoueurCategoryList();

try {
    $params = ['rowPerPage' => 250, 'page' => 1];
    if ($q !== '') {
        $params['textSearch'] = $q;
    }

    $result = gopaasGetModuleRows('joueur', $token, $params);
    $rows   = $result['rows'];

    if ($cat !== '') {
        $rows = gopaasFilterJoueurRows($rows, $cat);
    }
} catch (Throwable $e) {
    handleGopaasAuthError($e);
    $error = $e->getMessage();
}

$current   = 'joueurs';
$pageTitle = 'Joueurs';
require __DIR__ . '/includes/head.php';
renderAppHeader($cfg['appTitle']);
?>
<main class="max-w-screen-xl mx-auto">
    <div class="px-margin-mobile py-4">
        <form method="get" class="mb-4">
            <?php if ($cat !== ''): ?>
                <input type="hidden" name="cat" value="<?= htmlspecialchars($cat) ?>">
            <?php endif; ?>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
                <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher un joueur…"
                       class="w-full bg-surface-container border border-outline-variant rounded-xl pl-10 pr-4 py-3 text-sm focus:border-secondary-container outline-none">
            </div>
        </form>

        <?php renderFilterChips('cat', $categories, $cat, array_filter(['q' => $q])); ?>

        <?php if ($error): renderError($error, 'joueur'); endif; ?>

        <div class="space-y-3">
            <?php if (!$error && !$rows): ?>
                <p class="text-center text-on-surface-variant py-12">
                    <?= $cat !== '' ? 'Aucun joueur dans cette catégorie.' : 'Aucun joueur trouvé.' ?>
                </p>
            <?php endif; ?>
            <?php foreach ($rows as $row):
                $nom        = gopaasField($row, 'nom');
                $prenom     = gopaasField($row, 'prenom');
                $poste      = gopaasLabel($row, 'poste');
                $club       = gopaasLabel($row, 'club');
                $categorie  = gopaasLabel($row, 'categorie', gopaasLabel($row, 'catégorie'));
            ?>
                <?php renderListCard(trim($prenom . ' ' . $nom), $poste, $categorie, gopaasDetailUrl('joueur.php', 'joueur', $row), [
                    ['icon' => 'sports_soccer', 'text' => $club],
                    ['icon' => 'cake', 'text' => gopaasField($row, 'age') ? gopaasField($row, 'age') . ' ans' : ''],
                    ['icon' => 'flag', 'text' => gopaasField($row, 'nationalite')],
                    ['icon' => 'badge', 'text' => gopaasLabel($row, 'statut')],
                ]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
