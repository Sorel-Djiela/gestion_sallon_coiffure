<?php
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'BeautéRDV - Belle Akwa';
$description = $description ?? 'Découvrez les prestations et réservez votre rendez-vous au salon Belle Akwa à Akwa, Douala.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#1B7A58">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e($basePath) ?>css/style.css">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e($basePath) ?>index.php" aria-label="Belle Akwa, accueil">
            <img src="<?= e($basePath) ?>images/logo.svg" width="48" height="48" alt="">
            <span><strong>Belle Akwa</strong><small>Beauté · Coiffure · Bien-être</small></span>
        </a>
        <input class="menu-toggle" type="checkbox" id="menu-toggle" aria-label="Ouvrir le menu">
        <label class="menu-button" for="menu-toggle"><span></span><span></span><span></span><b>Menu</b></label>
        <nav class="main-nav" aria-label="Navigation principale">
            <a href="<?= e($basePath) ?>index.php">Accueil</a>
            <a href="<?= e($basePath) ?>prestations.php">Prestations</a>
            <a href="<?= e($basePath) ?>rendez-vous.php">Rendez-vous</a>
            <a href="<?= e($basePath) ?>contact.php">Contact</a>
            <?php if (function_exists('estAdminConnecte') && estAdminConnecte()): ?>
                <a class="nav-admin" href="<?= e($basePath) ?>admin/dashboard.php">Administration</a>
            <?php else: ?>
                <a class="nav-admin" href="<?= e($basePath) ?>admin/login.php">Espace admin</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="contenu">
