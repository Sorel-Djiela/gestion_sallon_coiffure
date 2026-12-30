<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/connexion.php';
require_once __DIR__ . '/includes/fonctions.php';
$pageTitle = 'Accueil | Belle Akwa - BeautéRDV';
$description = 'Présentation du salon Belle Akwa, de ses horaires et de ses prestations à Akwa, Douala.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">Salon de coiffure & d'esthétique · Akwa, Douala</p>
            <h1>Révélez votre beauté, <em>à votre rythme.</em></h1>
            <p class="lead">Bienvenue chez <strong>Belle Akwa</strong>, un espace dédié à la coiffure, aux soins esthétiques et au bien-être. Consultez nos prestations et choisissez votre rendez-vous en ligne, sans créer de compte.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="rendez-vous.php">Prendre rendez-vous</a>
                <a class="button button-outline" href="prestations.php">Voir les prestations</a>
            </div>
        </div>
        <div class="hero-panel" aria-label="Informations pratiques">
            <div class="hero-seal">BA</div>
            <p class="eyebrow">Belle Akwa</p>
            <h2>Un moment pour vous.</h2>
            <p>Accueil sur rendez-vous et prestations adaptées à vos envies.</p>
            <div class="hero-hours"><span>Ouvert</span><strong>Lun. - Sam. · 08 h - 18 h</strong></div>
        </div>
    </div>
</section>
<section class="section container">
    <div class="section-heading">
        <p class="eyebrow">Le salon</p>
        <h2>La simplicité au service de votre expérience</h2>
        <p>Le site BeautéRDV facilite la consultation des prestations et la demande de rendez-vous. Votre demande est enregistrée avec le statut « En attente » jusqu'à sa confirmation par l'administratrice.</p>
    </div>
    <div class="feature-grid">
        <article class="feature-card"><span class="feature-number">01</span><h3>Choisissez</h3><p>Parcourez les prestations classées par catégorie, avec leur durée et leur prix en FCFA.</p></article>
        <article class="feature-card"><span class="feature-number">02</span><h3>Réservez</h3><p>Indiquez votre prestation, votre date, votre heure et vos coordonnées. Aucun compte n'est nécessaire.</p></article>
        <article class="feature-card"><span class="feature-number">03</span><h3>Confirmez</h3><p>L'équipe du salon consulte votre demande et met à jour son statut depuis l'espace d'administration.</p></article>
    </div>
</section>
<section class="info-band">
    <div class="container info-band-grid">
        <div><p class="eyebrow">Nous trouver</p><h2>Akwa, Douala</h2><p>Le salon Belle Akwa est situé dans le quartier d'Akwa à Douala. L'adresse détaillée et les coordonnées téléphoniques du salon devront être renseignées par la propriétaire avant la mise en production.</p></div>
        <div class="hours-card"><h3>Horaires d'ouverture</h3><dl><div><dt>Lundi - Samedi</dt><dd>08 h 00 - 18 h 00</dd></div><div><dt>Dimanche</dt><dd>Fermé</dd></div><div><dt>Jours fériés</dt><dd>Fermé</dd></div></dl></div>
    </div>
</section>
<section class="section container center-section">
    <p class="eyebrow">Votre prochaine visite</p><h2>Prête à choisir votre moment ?</h2>
    <a class="button button-primary" href="rendez-vous.php">Demander un rendez-vous</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
