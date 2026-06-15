<?php

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['gopaas_token'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if (!empty($_GET['expired'])) {
    $error = 'Session expirée. Reconnectez-vous.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $token = gopaasAuthenticate($login, $password);
        $_SESSION['gopaas_token'] = $token;
        $_SESSION['user_login']   = $login;
        $_SESSION['user_name']    = $login;
        unset($_SESSION['joueur_categories']);
        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$cfg = appConfig();
$pageTitle = 'Connexion';
require __DIR__ . '/includes/head.php';
?>
<main class="min-h-screen flex flex-col items-center justify-center px-margin-mobile py-12">
    <div class="w-full max-w-sm">
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-container mb-4">
                <span class="material-symbols-outlined text-primary text-4xl">sports_soccer</span>
            </div>
            <h1 class="font-display text-3xl font-bold text-primary tracking-tighter"><?= htmlspecialchars($cfg['appTitle']) ?></h1>
            <p class="text-on-surface-variant mt-2 text-sm"><?= htmlspecialchars($cfg['appSubtitle']) ?></p>
        </div>

        <form method="post" class="bg-surface-container rounded-xl p-6 border border-outline-variant shadow-lg space-y-4" autocomplete="off">
            <?php if ($error): ?>
                <div class="p-3 rounded-lg bg-error/10 border border-error/30 text-error text-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-2" for="login">Identifiant GoPaaS</label>
                <input id="login" name="login" type="text" required
                       class="w-full bg-surface-variant border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:border-secondary-container focus:ring-1 focus:ring-secondary-container outline-none"
                       value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-2" for="password">Mot de passe</label>
                <input id="password" name="password" type="password" required
                       class="w-full bg-surface-variant border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:border-secondary-container focus:ring-1 focus:ring-secondary-container outline-none">
            </div>
            <button type="submit"
                    class="w-full py-4 rounded-xl bg-secondary-container text-on-secondary-container font-bold text-sm uppercase tracking-wide hover:opacity-90 active:scale-[0.98] transition-all">
                Se connecter
            </button>
        </form>
        <p class="text-center text-xs text-on-surface-variant mt-6 opacity-70">Authentification via GoPaaS</p>
    </div>
</main>
</body>
</html>
