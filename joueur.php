<?php



require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/includes/ui.php';



requireLogin();



$token = gopaasToken();

$id    = gopaasRequestId();

$item  = null;

$bilans = [];

$error = '';



if ($id === '') {

    $error = 'Joueur introuvable.';

} else {

    try {

        $item = gopaasGetModuleItem('joueur', $id, $token);

        $joueurCle = gopaasField($item, 'cle');
        if ($joueurCle === '') {
            $joueurCle = gopaasRecordId($item, 'joueur');
        }
        $linked = gopaasGetLinkedRows('joueur', $joueurCle, $token, ['rowPerPage' => 50]);
        $bilans = $linked['rows'];

    } catch (Throwable $e) {

        handleGopaasAuthError($e);
        $error = $e->getMessage();

    }

}



$photoFile = gopaasField($item ?? [], 'photo', gopaasField($item ?? [], 'avatar'));

$photoUrl  = $photoFile ? gopaasFileUrl('joueur', $photoFile) : '';

$initials  = mb_substr(gopaasField($item ?? [], 'prenom'), 0, 1) . mb_substr(gopaasField($item ?? [], 'nom'), 0, 1);



$current   = 'joueurs';

$pageTitle = 'Profil joueur';

require __DIR__ . '/includes/head.php';

renderAppHeader('Profil joueur', true, 'joueurs.php');

?>

<main class="max-w-3xl mx-auto px-margin-mobile py-4">

    <?php if ($error): renderError($error); endif; ?>

    <?php if ($item): ?>

        <section class="bg-surface-container rounded-xl p-6 border border-outline-variant mb-4 flex flex-col sm:flex-row items-center gap-6">

            <div class="w-28 h-28 rounded-full border-4 border-secondary-container overflow-hidden bg-primary-container flex items-center justify-center shrink-0">

                <?php if ($photoUrl): ?>

                    <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo" class="w-full h-full object-cover"

                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">

                    <span class="hidden font-display text-2xl font-bold text-primary w-full h-full items-center justify-center"><?= htmlspecialchars($initials) ?></span>

                <?php else: ?>

                    <span class="font-display text-2xl font-bold text-primary"><?= htmlspecialchars($initials) ?></span>

                <?php endif; ?>

            </div>

            <div class="text-center sm:text-left flex-1 min-w-0">

                <h2 class="font-display text-2xl font-bold text-primary truncate">

                    <?= htmlspecialchars(trim(gopaasField($item, 'prenom') . ' ' . gopaasField($item, 'nom'))) ?>

                </h2>

                <p class="text-on-surface-variant mt-1"><?= htmlspecialchars(gopaasLabel($item, 'club')) ?></p>

                <div class="flex flex-wrap gap-2 justify-center sm:justify-start mt-3">

                    <?php if (gopaasLabel($item, 'statut')): ?>

                        <span class="bg-primary-container text-on-primary-container px-3 py-1 rounded-full text-xs font-bold"><?= htmlspecialchars(gopaasLabel($item, 'statut')) ?></span>

                    <?php endif; ?>

                    <?php if (gopaasLabel($item, 'categorie')): ?>

                        <span class="bg-secondary-container text-on-secondary-container px-3 py-1 rounded-full text-xs font-bold"><?= htmlspecialchars(gopaasLabel($item, 'categorie')) ?></span>

                    <?php endif; ?>

                    <?php if (gopaasField($item, 'actif') !== ''): ?>

                        <span class="border border-outline-variant text-on-surface-variant px-3 py-1 rounded-full text-xs font-bold">

                            <?= gopaasFieldBool($item, 'actif') === 'Oui' ? 'Actif' : 'Inactif' ?>

                        </span>

                    <?php endif; ?>

                </div>

            </div>

        </section>



        <?php

        renderDetailSection('Principal', [

            ['label' => 'Sexe', 'value' => gopaasField($item, 'sexe')],

            ['label' => 'Nom', 'value' => gopaasField($item, 'nom')],

            ['label' => 'Prénom', 'value' => gopaasField($item, 'prenom')],

            ['label' => 'Date de naissance', 'value' => gopaasFormatDate(gopaasField($item, 'date_de_naissance'))],

            ['label' => 'Âge', 'value' => gopaasField($item, 'age') ? gopaasField($item, 'age') . ' ans' : ''],

            ['label' => 'Nationalité', 'value' => gopaasField($item, 'nationalite', gopaasField($item, 'nationalité'))],

            ['label' => 'Club', 'value' => gopaasLabel($item, 'club')],

            ['label' => 'Catégorie', 'value' => gopaasLabel($item, 'categorie', gopaasLabel($item, 'catégorie'))],

            ['label' => 'Statut', 'value' => gopaasLabel($item, 'statut')],

            ['label' => 'Actif', 'value' => gopaasFieldBool($item, 'actif')],

        ]);



        renderDetailSection('Profil sportif', [

            ['label' => 'Poste', 'value' => gopaasLabel($item, 'poste')],

            ['label' => 'Taille (cm)', 'value' => gopaasField($item, 'taille_en_cm', gopaasField($item, 'taille'))],

            ['label' => 'Poids (kg)', 'value' => gopaasField($item, 'poids_en_kg', gopaasField($item, 'poids'))],

            ['label' => 'Pied fort', 'value' => gopaasField($item, 'pied_fort')],

            ['label' => 'Potentiel', 'value' => gopaasField($item, 'potentiel')],

        ]);



        renderDetailSection('Contact', [

            ['label' => 'Ville', 'value' => gopaasField($item, 'ville')],

            ['label' => 'E-mail', 'value' => gopaasField($item, 'email')],

            ['label' => 'Téléphone', 'value' => gopaasField($item, 'telephone')],

        ]);



        $note = gopaasField($item, 'note');

        if ($note !== ''):

        ?>

        <section class="bg-surface-container rounded-xl p-5 border border-outline-variant mb-4">

            <h3 class="font-display text-sm font-bold text-secondary uppercase tracking-wider mb-3">Note</h3>

            <p class="text-on-surface text-sm leading-relaxed"><?= nl2br(htmlspecialchars($note)) ?></p>

        </section>

        <?php endif; ?>



        <h3 class="font-display text-lg font-bold text-secondary mb-3">Bilans</h3>

        <div class="space-y-3">

            <?php if (!$bilans): ?>

                <p class="text-on-surface-variant text-sm">Aucun bilan lié.</p>

            <?php endif; ?>

            <?php foreach ($bilans as $b):

                $bId = gopaasRecordId($b, 'bilan');

            ?>

                <a href="bulletin.php?id=<?= urlencode($bId) ?>" class="block bg-surface-container rounded-xl p-4 border-l-4 border-secondary-container hover:bg-surface-container-high transition-colors">

                    <p class="font-semibold"><?= htmlspecialchars(gopaasField($b, 'intitulé', gopaasField($b, 'intitule', 'Bilan'))) ?></p>

                    <p class="text-sm text-primary font-bold mt-1">Moyenne : <?= htmlspecialchars(gopaasField($b, 'moyenne_generale', gopaasField($b, 'moyenne', '—'))) ?></p>

                </a>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/includes/nav.php'; ?>


