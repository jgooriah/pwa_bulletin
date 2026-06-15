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
    $result = gopaasGetModuleRows('observation', $token, $params);
    $rows   = $result['rows'];
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$current   = 'observations';
$pageTitle = 'Observations';
require __DIR__ . '/includes/head.php';
renderAppHeader($cfg['appTitle']);
?>
<main class="max-w-screen-xl mx-auto">
    <div class="px-margin-mobile py-4">
        <form method="get" class="mb-4">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
                <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher une observation…"
                       class="w-full bg-surface-container border border-outline-variant rounded-xl pl-10 pr-4 py-3 text-sm focus:border-secondary-container outline-none">
            </div>
        </form>

        <?php if ($error): renderError($error); endif; ?>

        <div class="space-y-3">
            <?php if (!$error && !$rows): ?>
                <p class="text-center text-on-surface-variant py-12">Aucune observation trouvée.</p>
            <?php endif; ?>
            <?php foreach ($rows as $row):
                $nom    = gopaasLabel($row, 'joueur', trim(gopaasField($row, 'prenom') . ' ' . gopaasField($row, 'nom')));
                $prenom = '';
                $type   = gopaasLabel($row, 'controle_type', gopaasLabel($row, 'type'));
                $date   = gopaasField($row, 'date');
            ?>
                <?php renderListCard($nom ?: 'Observation', $type, $date, gopaasDetailUrl('observation.php', 'observation', $row), [
                    ['icon' => 'school', 'text' => gopaasField($row, 'formation')],
                    ['icon' => 'schedule', 'text' => gopaasField($row, 'heure')],
                ]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/nav.php'; ?>
