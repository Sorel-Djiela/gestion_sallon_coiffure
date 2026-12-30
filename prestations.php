<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/connexion.php';
require_once __DIR__ . '/includes/fonctions.php';
$groupes = getPrestationsGroupees($pdo);
$pageTitle = 'Nos prestations | Belle Akwa';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Carte des soins</p><h1>Nos prestations</h1><p>Les prestations sont classées par catégorie. Les prix sont affichés en francs CFA et les durées sont données à titre indicatif.</p></div></section>
<section class="section container">
<?php if ($groupes === []): ?>
    <div class="empty-state"><h2>La carte est en préparation</h2><p>Les prestations seront prochainement publiées par le salon.</p></div>
<?php else: ?>
    <?php foreach ($groupes as $groupe): ?>
        <section class="service-group">
            <div class="service-group-heading"><div><p class="eyebrow">Catégorie</p><h2><?= e($groupe['nom']) ?></h2></div><?php if (!empty($groupe['description'])): ?><p><?= e($groupe['description']) ?></p><?php endif; ?></div>
            <div class="service-grid">
                <?php foreach ($groupe['prestations'] as $prestation): ?>
                    <article class="service-card">
                        <div><h3><?= e($prestation['nom']) ?></h3><p><?= e($prestation['description']) ?></p></div>
                        <div class="service-meta"><strong><?= e(formatFcfa($prestation['prix_fcfa'])) ?></strong><span><?= e((string) $prestation['duree_minutes']) ?> min</span></div>
                        <a class="text-link" href="rendez-vous.php?prestation=<?= e((string) $prestation['id_prestation']) ?>">Prendre rendez-vous <span aria-hidden="true">→</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
