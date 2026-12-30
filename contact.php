<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/connexion.php';
require_once __DIR__ . '/includes/fonctions.php';
$pageTitle = 'Contact et horaires | Belle Akwa';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Informations pratiques</p><h1>Contact & accès</h1><p>Retrouvez les informations utiles pour préparer votre visite au salon Belle Akwa.</p></div></section>
<section class="section container contact-grid">
    <article class="contact-card"><span class="contact-icon">⌖</span><h2>Adresse</h2><p><strong>Akwa, Douala</strong><br>Littoral, Cameroun</p><p class="muted">L'adresse de rue et les indications précises sont à compléter par la propriétaire avant la publication du site.</p></article>
    <article class="contact-card"><span class="contact-icon">◷</span><h2>Horaires</h2><p>Du lundi au samedi<br><strong>08 h 00 - 18 h 00</strong></p><p>Dimanche et jours fériés : fermé.</p></article>
    <article class="contact-card"><span class="contact-icon">☎</span><h2>Téléphone</h2><p>Le numéro officiel du salon n'a pas été communiqué dans le cahier des charges.</p><p class="muted">À renseigner avant la mise en production afin de publier un contact fiable.</p></article>
</section>
<section class="container section"><div class="notice-panel"><h2>Préparer votre venue</h2><p>Vous pouvez transmettre une demande de rendez-vous directement depuis le formulaire en ligne. La réservation doit être confirmée par l'administratrice du salon.</p><a class="button button-primary" href="rendez-vous.php">Demander un rendez-vous</a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
