<?php

require_once __DIR__ . '/../includes/auth.php';

function renderAppHeader(string $title, bool $showBack = false, ?string $backHref = null): void
{
    $user = currentUser();
    ?>
    <header class="sticky top-0 w-full z-40 bg-surface shadow-sm h-16 flex items-center justify-between px-margin-mobile safe-area-pt">
        <div class="flex items-center gap-2 min-w-0">
            <?php if ($showBack): ?>
                <a href="<?= htmlspecialchars($backHref ?? 'javascript:history.back()') ?>" class="material-symbols-outlined text-primary p-2 rounded-full hover:bg-surface-variant">arrow_back</a>
            <?php else: ?>
                <span class="material-symbols-outlined text-primary p-2">sports_soccer</span>
            <?php endif; ?>
            <h1 class="font-display text-xl font-bold text-primary tracking-tighter truncate"><?= htmlspecialchars($title) ?></h1>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="hidden sm:inline text-xs text-on-surface-variant truncate max-w-[120px]"><?= htmlspecialchars($user['name'] ?: $user['login']) ?></span>
            <a href="logout.php" title="Déconnexion" class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-sm border border-outline-variant">
                <?= htmlspecialchars(userInitials()) ?>
            </a>
        </div>
    </header>
    <?php
}

function renderListCard(string $title, string $subtitle = '', string $badge = '', string $href = '#', array $meta = []): void
{
    ?>
    <a href="<?= htmlspecialchars($href) ?>" class="block bg-surface-container rounded-xl p-4 border-l-4 border-secondary-container shadow-md hover:bg-surface-container-high transition-colors">
        <div class="flex justify-between items-start gap-2 mb-2">
            <?php if ($badge): ?>
                <span class="text-xs font-bold uppercase tracking-wide text-on-surface-variant"><?= htmlspecialchars($badge) ?></span>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <span class="material-symbols-outlined text-outline text-sm">chevron_right</span>
        </div>
        <h3 class="font-semibold text-on-surface text-lg leading-tight"><?= htmlspecialchars($title ?: '—') ?></h3>
        <?php if ($subtitle): ?>
            <p class="text-sm text-on-surface-variant mt-1"><?= htmlspecialchars($subtitle) ?></p>
        <?php endif; ?>
        <?php if ($meta): ?>
            <div class="flex flex-wrap gap-3 mt-3 text-xs text-on-surface-variant">
                <?php foreach ($meta as $m): ?>
                    <span class="inline-flex items-center gap-1">
                        <?php if (!empty($m['icon'])): ?>
                            <span class="material-symbols-outlined text-sm text-primary"><?= htmlspecialchars($m['icon']) ?></span>
                        <?php endif; ?>
                        <?= htmlspecialchars($m['text'] ?? '') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </a>
    <?php
}

function renderError(string $message, string $module = ''): void
{
    $message = gopaasFriendlyError($message, $module);
    if ($message === 'MATCH_SQL_VIEW') {
        renderMatchUnavailable();
        return;
    }
    echo '<div class="mx-4 mt-4 p-4 rounded-xl bg-error/10 border border-error/30 text-error text-sm break-words">' . htmlspecialchars($message) . '</div>';
}

function renderMatchUnavailable(): void
{
    ?>
    <div class="mx-4 mt-4 p-5 rounded-xl bg-surface-container border border-outline-variant text-sm text-on-surface">
        <p class="font-display font-bold text-primary text-base mb-2">Matchs — correction GoPaaS requise</p>
        <p class="text-on-surface-variant leading-relaxed">
            La vue liste <strong>738</strong> génère une erreur SQL : le nom de table
            <code class="text-secondary">match</code> est un mot réservé MariaDB.
        </p>
        <ol class="list-decimal list-inside mt-3 space-y-2 text-on-surface-variant">
            <li>Ouvrir <strong>GoPaaS Studio</strong> → application bulletin_foot</li>
            <li>Éditer la <strong>vue liste 738</strong> (table match)</li>
            <li>Dans la requête SQL, remplacer <code>match</code> par <code>`match`</code> (avec backticks)</li>
            <li>Enregistrer, puis reconnectez-vous à cette PWA</li>
        </ol>
        <p class="mt-3 text-xs text-on-surface-variant opacity-80">Les autres onglets (joueurs, observations, bilans) ne sont pas affectés.</p>
    </div>
    <?php
}

function renderFilterChips(string $param, array $options, string $current, array $preserve = []): void
{
    if (!$options) {
        return;
    }
    $query = $preserve;
    ?>
    <div class="flex gap-2 overflow-x-auto pb-1 mb-4 -mx-1 px-1 scrollbar-hide">
        <?php
        $allQuery = $query;
        unset($allQuery[$param]);
        $allHref = '?' . http_build_query($allQuery);
        $allActive = $current === '';
        ?>
        <a href="<?= htmlspecialchars($allHref) ?>"
           class="shrink-0 px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wide border transition-colors <?= $allActive ? 'bg-secondary-container text-on-secondary-container border-secondary-container' : 'bg-surface-container text-on-surface-variant border-outline-variant hover:border-secondary-container' ?>">
            Toutes
        </a>
        <?php foreach ($options as $option):
            $optQuery = array_merge($query, [$param => $option]);
            $href = '?' . http_build_query($optQuery);
            $active = $current === $option;
        ?>
            <a href="<?= htmlspecialchars($href) ?>"
               class="shrink-0 px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wide border transition-colors <?= $active ? 'bg-secondary-container text-on-secondary-container border-secondary-container' : 'bg-surface-container text-on-surface-variant border-outline-variant hover:border-secondary-container' ?>">
                <?= htmlspecialchars($option) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

function renderDetailSection(string $title, array $fields): void
{
    $visible = array_filter($fields, static fn($f) => ($f['value'] ?? '') !== '');
    if (!$visible) {
        return;
    }
    ?>
    <section class="bg-surface-container rounded-xl p-5 border border-outline-variant mb-4">
        <h3 class="font-display text-sm font-bold text-secondary uppercase tracking-wider mb-4 pb-2 border-b border-outline-variant"><?= htmlspecialchars($title) ?></h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach ($visible as $field): ?>
                <div class="<?= !empty($field['full']) ? 'sm:col-span-2' : '' ?>">
                    <p class="text-xs uppercase tracking-wider text-on-surface-variant"><?= htmlspecialchars($field['label']) ?></p>
                    <p class="text-on-surface mt-1 text-sm font-medium"><?= $field['html'] ?? nl2br(htmlspecialchars((string) $field['value'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}
