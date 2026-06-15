<?php
/** @var string $current */
$navItems = [
    'matchs'       => ['href' => 'index.php',         'icon' => 'sports_score', 'label' => 'Matchs'],
    'observations' => ['href' => 'observations.php',  'icon' => 'visibility',   'label' => 'Observations'],
    'bilans'       => ['href' => 'bilans.php',        'icon' => 'description',  'label' => 'Bilans'],
    'joueurs'      => ['href' => 'joueurs.php',       'icon' => 'person',       'label' => 'Joueurs'],
];
?>
<nav class="print:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center py-2 px-4 safe-area-pb bg-surface-container shadow-[0_-4px_20px_rgba(0,0,0,0.4)] rounded-t-xl">
<?php foreach ($navItems as $key => $item): ?>
    <?php $active = ($current ?? '') === $key; ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"
       class="flex flex-col items-center justify-center rounded-full px-4 py-1 transition-transform active:scale-90 <?= $active
           ? 'bg-secondary-container text-on-secondary-container scale-95'
           : 'text-on-surface-variant opacity-70 hover:text-primary' ?>">
        <span class="material-symbols-outlined <?= $active ? 'material-symbols-filled' : '' ?>"><?= htmlspecialchars($item['icon']) ?></span>
        <span class="text-xs font-medium"><?= htmlspecialchars($item['label']) ?></span>
    </a>
<?php endforeach; ?>
</nav>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('sw.js?v=3').then((reg) => reg.update()).catch(() => {});
    });
}
</script>
</body>
</html>
