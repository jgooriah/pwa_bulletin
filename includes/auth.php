<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/gopaas.php';

function requireLogin(): void
{
    if (empty($_SESSION['gopaas_token'])) {
        header('Location: login.php');
        exit;
    }
}

function handleGopaasAuthError(Throwable $e): void
{
    if ($e->getCode() === 401) {
        gopaasClearSessionAuth();
        header('Location: login.php?expired=1');
        exit;
    }
}

function gopaasToken(): string
{
    return (string) ($_SESSION['gopaas_token'] ?? '');
}

function currentUser(): array
{
    return [
        'login' => $_SESSION['user_login'] ?? '',
        'name'  => $_SESSION['user_name'] ?? $_SESSION['user_login'] ?? '',
    ];
}

function userInitials(): string
{
    $name = currentUser()['name'] ?: currentUser()['login'];
    if (!$name) {
        return '?';
    }
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) >= 2) {
        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }
    return strtoupper(mb_substr($name, 0, 2));
}
