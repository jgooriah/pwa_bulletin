<?php
/** @var string $pageTitle */
/** @var string $current */
$cfg = appConfig();
$title = ($pageTitle ?? $cfg['appTitle']) . ' | ' . $cfg['appTitle'];
?>
<!DOCTYPE html>
<html class="dark" lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#111415">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" href="assets/icon.svg" type="image/svg+xml">
    <title><?= htmlspecialchars($title) ?></title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Narrow:wght@400;600;700&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    primary: '#a1d494',
                    'primary-container': '#2d5a27',
                    'on-primary': '#0a3909',
                    'on-primary-container': '#9dd090',
                    secondary: '#ffffff',
                    'secondary-container': '#c3f400',
                    'on-secondary-container': '#556d00',
                    surface: '#111415',
                    'surface-container': '#1d2021',
                    'surface-container-high': '#282a2b',
                    'surface-container-low': '#191c1d',
                    'surface-variant': '#323536',
                    'on-surface': '#e1e3e4',
                    'on-surface-variant': '#c2c9bb',
                    outline: '#8c9387',
                    'outline-variant': '#42493e',
                    error: '#ffb4ab',
                    background: '#111415',
                    'on-background': '#e1e3e4',
                },
                fontFamily: {
                    display: ['"Archivo Narrow"', 'sans-serif'],
                    body: ['Inter', 'sans-serif'],
                },
                spacing: {
                    'margin-mobile': '16px',
                },
            },
        },
    };
    </script>
    <style>
        body { font-family: Inter, system-ui, sans-serif; min-height: 100dvh; }
        .font-display { font-family: "Archivo Narrow", sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .material-symbols-filled { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        @keyframes pulse-live { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }
        .live-dot { animation: pulse-live 1.5s infinite; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .pb-nav { padding-bottom: calc(5.5rem + env(safe-area-inset-bottom, 0px)); }
        .safe-area-pb { padding-bottom: env(safe-area-inset-bottom, 0px); }
        .safe-area-pt { padding-top: env(safe-area-inset-top, 0px); }
    </style>
</head>
<body class="bg-background text-on-background pb-nav">
