<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierJetonCsrf($_POST['csrf_token'] ?? null)) {
        definirMessageFlash('erreur', 'Jeton de sécurité invalide. Rechargez la page.');
        header('Location: dashboard.php');
        exit;
    }
    $idRdv = filter_var($_POST['id_rdv'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = (string) ($_POST['action'] ?? '');
    $nouveauStatut = $action === 'confirmer' ? 'Confirmé' : ($action === 'annuler' ? 'Annulé' : '');
    if ($idRdv === false || $nouveauStatut === '') {
        definirMessageFlash('erreur', 'Action de rendez-vous invalide.');
    } else {
        $maj = $pdo->prepare('UPDATE rendez_vous SET statut = :statut, updated_at = NOW() WHERE id_rdv = :id');
        $maj->execute(['statut' => $nouveauStatut, 'id' => $idRdv]);
        definirMessageFlash('succes', 'Le rendez-vous a été mis à jour : ' . $nouveauStatut . '.');
    }
    header('Location: dashboard.php');
    exit;
}

$dateFiltre = trim((string) ($_GET['date'] ?? ''));
$statutFiltre = trim((string) ($_GET['statut'] ?? ''));
$dateValide = $dateFiltre !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $dateFiltre)
    && DateTimeImmutable::createFromFormat('!Y-m-d', $dateFiltre)->format('Y-m-d') === $dateFiltre;
if (!$dateValide) {
    $dateFiltre = '';
}
$statutsAutorises = ['En attente', 'Confirmé', 'Annulé'];
if (!in_array($statutFiltre, $statutsAutorises, true)) {
    $statutFiltre = '';
}

$requeteRdv = $pdo->prepare(
    'SELECT r.id_rdv, r.nom_cliente, r.tel_cliente, r.date_rdv, r.heure_debut, r.heure_fin,
            r.statut, r.prix_fcfa_snapshot, r.duree_minutes_snapshot, r.message,
            p.nom AS prestation_nom
     FROM rendez_vous r
     INNER JOIN prestation p ON p.id_prestation = r.id_prestation
     WHERE ((:date_mode_absent = 0 AND r.date_rdv >= CURDATE()) OR (:date_mode_present = 1 AND r.date_rdv = :date_value))
       AND (:statut_mode = 0 OR r.statut = :statut_value)
     ORDER BY r.date_rdv ASC, r.heure_debut ASC'
);
$requeteRdv->execute([
    'date_mode_absent' => $dateFiltre === '' ? 0 : 1,
    'date_mode_present' => $dateFiltre === '' ? 0 : 1,
    'date_value' => $dateFiltre,
    'statut_mode' => $statutFiltre === '' ? 0 : 1,
    'statut_value' => $statutFiltre
]);
$rendezVous = $requeteRdv->fetchAll();

$debutMois = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
$debutMoisSuivant = (new DateTimeImmutable('first day of next month'))->format('Y-m-d');
$requeteStats = $pdo->prepare(
    "SELECT p.id_prestation, p.nom,
            COUNT(r.id_rdv) AS nombre_rdv,
            COALESCE(SUM(CASE WHEN r.statut IN ('En attente', 'Confirmé') THEN r.prix_fcfa_snapshot ELSE 0 END), 0) AS ca_previsionnel
     FROM prestation p
     LEFT JOIN rendez_vous r ON r.id_prestation = p.id_prestation
       AND r.date_rdv >= :debut_mois AND r.date_rdv < :fin_mois
     WHERE p.actif = 1
     GROUP BY p.id_prestation, p.nom
     ORDER BY p.nom"
);
$requeteStats->execute(['debut_mois' => $debutMois, 'fin_mois' => $debutMoisSuivant]);
$statistiques = $requeteStats->fetchAll();
$caTotal = 0;
$nombreTotal = 0;
foreach ($statistiques as $statistique) {
    $caTotal += (int) $statistique['ca_previsionnel'];
    $nombreTotal += (int) $statistique['nombre_rdv'];
}
$messageFlash = lireMessageFlash();
$pageTitle = 'Tableau de bord | BeautéRDV';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page container">
    <div class="admin-heading"><div><p class="eyebrow">Administration</p><h1>Bonjour <?= e($_SESSION['admin_nom'] ?? 'Administratrice') ?>.</h1><p>Suivez les demandes, gérez les statuts et consultez l'activité du mois.</p></div><div class="admin-actions"><a class="button button-outline" href="prestations.php">Gérer les prestations</a><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>"><button type="submit" class="button button-dark">Déconnexion</button></form></div></div>
    <?php if ($messageFlash): ?><div class="alert <?= $messageFlash['type'] === 'erreur' ? 'alert-error' : 'alert-success' ?>" role="status"><?= e($messageFlash['message']) ?></div><?php endif; ?>
    <div class="stats-cards"><article class="stat-card"><span>Rendez-vous du mois</span><strong><?= e((string) $nombreTotal) ?></strong><small>Tous statuts confondus</small></article><article class="stat-card stat-card-accent"><span>CA prévisionnel</span><strong><?= e(formatFcfa($caTotal)) ?></strong><small>En attente + confirmés</small></article><article class="stat-card"><span>Prestations actives</span><strong><?= e((string) count($statistiques)) ?></strong><small>Dans la carte publique</small></article></div>
    <section class="admin-section"><div class="section-title-row"><div><p class="eyebrow">F10 · Statistiques</p><h2>Activité par prestation</h2><p class="muted">Du <?= e($debutMois) ?> au <?= e((new DateTimeImmutable($debutMoisSuivant))->modify('-1 day')->format('Y-m-d')) ?>.</p></div></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Prestation</th><th>Nombre de RDV</th><th>CA prévisionnel</th></tr></thead><tbody><?php foreach ($statistiques as $statistique): ?><tr><td><?= e($statistique['nom']) ?></td><td><?= e((string) $statistique['nombre_rdv']) ?></td><td><?= e(formatFcfa((int) $statistique['ca_previsionnel'])) ?></td></tr><?php endforeach; ?><?php if ($statistiques === []): ?><tr><td colspan="3">Aucune prestation active.</td></tr><?php endif; ?></tbody><tfoot><tr><th>Total</th><th><?= e((string) $nombreTotal) ?></th><th><?= e(formatFcfa($caTotal)) ?></th></tr></tfoot></table></div>
    </section>
    <section class="admin-section"><div class="section-title-row"><div><p class="eyebrow">F6 · F7 · F11</p><h2>Rendez-vous</h2><p class="muted">Par défaut, les rendez-vous à venir sont affichés. Utilisez les filtres pour consulter une date précise ou un statut.</p></div></div>
        <form method="get" action="dashboard.php" class="filter-form"><div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="<?= e($dateFiltre) ?>"></div><div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsAutorises as $statut): ?><option value="<?= e($statut) ?>" <?= $statut === $statutFiltre ? 'selected' : '' ?>><?= e($statut) ?></option><?php endforeach; ?></select></div><button class="button button-primary" type="submit">Filtrer</button><a class="button button-outline" href="dashboard.php">Réinitialiser</a></form>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Cliente</th><th>Prestation</th><th>Date & heure</th><th>Durée</th><th>Montant</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($rendezVous as $rdv): $messageWhatsApp = 'Bonjour ' . $rdv['nom_cliente'] . ', concernant votre rendez-vous au salon Belle Akwa pour ' . $rdv['prestation_nom'] . ' le ' . $rdv['date_rdv'] . ' à ' . substr($rdv['heure_debut'], 0, 5) . '. Votre statut est : ' . $rdv['statut'] . '. À bientôt.'; ?>
            <tr><td><strong><?= e($rdv['nom_cliente']) ?></strong><small><?= e($rdv['tel_cliente']) ?></small></td><td><?= e($rdv['prestation_nom']) ?></td><td><?= e($rdv['date_rdv']) ?><small><?= e(substr($rdv['heure_debut'], 0, 5)) ?> - <?= e(substr($rdv['heure_fin'], 0, 5)) ?></small></td><td><?= e((string) $rdv['duree_minutes_snapshot']) ?> min</td><td><?= e(formatFcfa((int) $rdv['prix_fcfa_snapshot'])) ?></td><td><span class="status status-<?= $rdv['statut'] === 'Confirmé' ? 'confirmed' : ($rdv['statut'] === 'Annulé' ? 'cancelled' : 'pending') ?>"><?= e($rdv['statut']) ?></span></td><td class="actions-cell">
                <a class="small-link" href="<?= e(genererLienWhatsApp((string) $rdv['tel_cliente'], $messageWhatsApp)) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <?php if ($rdv['statut'] !== 'Confirmé' && $rdv['statut'] !== 'Annulé'): ?><form method="post" action="dashboard.php"><input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>"><input type="hidden" name="id_rdv" value="<?= e((string) $rdv['id_rdv']) ?>"><button class="mini-button" type="submit" name="action" value="confirmer">Confirmer</button></form><?php endif; ?>
                <?php if ($rdv['statut'] !== 'Annulé'): ?><form method="post" action="dashboard.php"><input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>"><input type="hidden" name="id_rdv" value="<?= e((string) $rdv['id_rdv']) ?>"><button class="mini-button mini-button-danger" type="submit" name="action" value="annuler">Annuler</button></form><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        <?php if ($rendezVous === []): ?><tr><td colspan="7">Aucun rendez-vous ne correspond à ces critères.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
