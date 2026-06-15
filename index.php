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
    $result = gopaasGetMatchRows($token, $params);
    $rows   = $result['rows'];
} catch (Throwable $e) {
    handleGopaasAuthError($e);
    $error = $e->getMessage();
}

$current   = 'matchs';
$pageTitle = 'Matchs';
require __DIR__ . '/includes/head.php';
renderAppHeader($cfg['appTitle']);
?>
<main class="max-w-screen-xl mx-auto">
    <div class="px-margin-mobile py-4">
        <form method="get" class="mb-4">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
                <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher un match…"
                       class="w-full bg-surface-container border border-outline-variant rounded-xl pl-10 pr-4 py-3 text-sm focus:border-secondary-container outline-none">
            </div>
        </form>

        <?php if ($error): renderError($error, 'match'); endif; ?>

        <div class="space-y-3">
            <?php if (!$error && !$rows): ?>
                <p class="text-center text-on-surface-variant py-12">Aucun match trouvé.</p>
            <?php endif; ?>
            <?php foreach ($rows as $row):
                $domicile  = gopaasLabel($row, 'equipe_domicile', gopaasLabel($row, 'domicile', gopaasField($row, 'nom')));
                $exterieur = gopaasLabel($row, 'equipe_exterieur', gopaasLabel($row, 'exterieur'));
                $scoreD    = gopaasField($row, 'score_domicile', gopaasField($row, 'score_local'));
                $scoreE    = gopaasField($row, 'score_exterieur', gopaasField($row, 'score_visiteur'));
                $date      = gopaasField($row, 'date', gopaasField($row, 'date_match'));
                $statut    = gopaasField($row, 'statut', gopaasField($row, 'etat'));
                $title     = $exterieur ? ($domicile . ' vs ' . $exterieur) : $domicile;
                $subtitle  = ($scoreD !== '' || $scoreE !== '') ? ($scoreD . ' - ' . $scoreE) : 'Score à venir';
            ?>
                <?php renderListCard($title, $subtitle, $date ?: $statut, gopaasDetailUrl('match.php', 'match', $row), [
                    ['icon' => 'stadium', 'text' => gopaasLabel($row, 'lieu', gopaasLabel($row, 'stade'))],
                ]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
