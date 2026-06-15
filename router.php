<?php
// Redirige la racine vers l'accueil ou la connexion
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['gopaas_token'])) {
    header('Location: index.php');
} else {
    header('Location: login.php');
}
exit;
