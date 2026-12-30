<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/connexion.php';
require_once __DIR__ . '/includes/fonctions.php';

$erreurs = [];
$succes = null;
$valeurs = [
    'id_prestation' => isset($_GET['prestation']) ? (string) $_GET['prestation'] : '',
    'date_rdv' => '', 'heure_debut' => '', 'nom_cliente' => '', 'tel_cliente' => '', 'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $ancienneValeur) {
        $valeurs[$cle] = trim((string) ($_POST[$cle] ?? ''));
    }

    if (!verifierJetonCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
    }

    $idPrestation = filter_var($valeurs['id_prestation'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idPrestation === false) {
        $erreurs[] = 'Veuillez sélectionner une prestation valide.';
    }
    if ($valeurs['nom_cliente'] === '' || strlen($valeurs['nom_cliente']) > 100) {
        $erreurs[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
    }
    if (!preg_match('/^6[0-9]{8}$/', $valeurs['tel_cliente'])) {
        $erreurs[] = 'Le téléphone doit comporter exactement 9 chiffres et commencer par 6.';
    }
    $dateObjet = DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['date_rdv']);
    if (!$dateObjet || $dateObjet->format('Y-m-d') !== $valeurs['date_rdv']) {
        $erreurs[] = 'Veuillez saisir une date valide.';
    } elseif ($valeurs['date_rdv'] < date('Y-m-d')) {
        $erreurs[] = 'Une date passée ne peut pas être réservée.';
    } elseif (!estJourOuvre($valeurs['date_rdv'])) {
        $erreurs[] = 'Le salon est fermé le dimanche et les jours fériés.';
    }

    $heuresAutorisees = [];
    for ($heure = 8; $heure <= 17; $heure++) {
        $heuresAutorisees[] = sprintf('%02d:00', $heure);
    }
    if (!in_array($valeurs['heure_debut'], $heuresAutorisees, true)) {
        $erreurs[] = 'Veuillez choisir un départ entre 08 h 00 et 17 h 00, par heure entière.';
    }

    if (strlen($valeurs['message']) > 1000) {
        $erreurs[] = 'Le message ne doit pas dépasser 1 000 caractères.';
    }

    $prestation = null;
    if ($idPrestation !== false) {
        $requetePrestation = $pdo->prepare(
            'SELECT id_prestation, nom, prix_fcfa, duree_minutes
             FROM prestation WHERE id_prestation = :id AND actif = 1 LIMIT 1'
        );
        $requetePrestation->execute(['id' => $idPrestation]);
        $prestation = $requetePrestation->fetch();
        if (!$prestation) {
            $erreurs[] = 'La prestation sélectionnée n’est plus disponible.';
        }
    }

    if ($dateObjet && in_array($valeurs['heure_debut'], $heuresAutorisees, true)) {
        $dateHeure = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valeurs['date_rdv'] . ' ' . $valeurs['heure_debut']);
        if ($dateHeure && $dateHeure <= new DateTimeImmutable('now')) {
            $erreurs[] = 'Veuillez choisir une heure qui n’est pas déjà passée.';
        }
    }

    if ($prestation && $dateObjet && in_array($valeurs['heure_debut'], $heuresAutorisees, true)) {
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valeurs['date_rdv'] . ' ' . $valeurs['heure_debut']);
        $fin = $debut->modify('+' . (int) $prestation['duree_minutes'] . ' minutes');
        if ($fin->format('Y-m-d') !== $valeurs['date_rdv'] || $fin->format('H:i:s') > '18:00:00') {
            $erreurs[] = 'La durée de cette prestation dépasse l’heure de fermeture (18 h 00) pour le départ choisi.';
        }
    }

    if ($erreurs === [] && $prestation) {
        $verrouAcquis = false;
        $dateVerrou = $valeurs['date_rdv'];
        try {
            $verrouAcquis = verrouillerJour($pdo, $dateVerrou);
            if (!$verrouAcquis) {
                $erreurs[] = 'Le planning est momentanément occupé. Réessayez dans quelques secondes.';
            } else {
                $pdo->beginTransaction();
                if (!estCreneauDisponible($pdo, $valeurs['date_rdv'], $valeurs['heure_debut'], (int) $prestation['duree_minutes'])) {
                    $erreurs[] = 'Ce créneau chevauche un rendez-vous déjà pris. Choisissez une autre heure.';
                    $pdo->rollBack();
                } else {
                    $debut = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valeurs['date_rdv'] . ' ' . $valeurs['heure_debut']);
                    $fin = $debut->modify('+' . (int) $prestation['duree_minutes'] . ' minutes');
                    $insertion = $pdo->prepare(
                        "INSERT INTO rendez_vous
                         (id_prestation, nom_cliente, tel_cliente, date_rdv, heure_debut, heure_fin,
                          duree_minutes_snapshot, prix_fcfa_snapshot, message, statut)
                         VALUES (:id_prestation, :nom_cliente, :tel_cliente, :date_rdv, :heure_debut,
                                 :heure_fin, :duree, :prix, :message, 'En attente')"
                    );
                    $insertion->execute([
                        'id_prestation' => (int) $prestation['id_prestation'],
                        'nom_cliente' => $valeurs['nom_cliente'],
                        'tel_cliente' => $valeurs['tel_cliente'],
                        'date_rdv' => $valeurs['date_rdv'],
                        'heure_debut' => $debut->format('H:i:s'),
                        'heure_fin' => $fin->format('H:i:s'),
                        'duree' => (int) $prestation['duree_minutes'],
                        'prix' => (int) $prestation['prix_fcfa'],
                        'message' => $valeurs['message'] !== '' ? $valeurs['message'] : null
                    ]);
                    $pdo->commit();
                    $succes = 'Votre demande a bien été enregistrée. Elle est en attente de confirmation par le salon.';
                    $valeurs = ['id_prestation' => '', 'date_rdv' => '', 'heure_debut' => '', 'nom_cliente' => '', 'tel_cliente' => '', 'message' => ''];
                }
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('BeautéRDV - réservation : ' . $exception->getMessage());
            $erreurs[] = 'Une erreur technique a empêché l’enregistrement. Vérifiez les informations et réessayez.';
        } finally {
            if ($verrouAcquis) {
                try {
                    deverrouillerJour($pdo, $dateVerrou);
                } catch (Throwable $exception) {
                    error_log('BeautéRDV - libération du verrou : ' . $exception->getMessage());
                }
            }
        }
    }
}

$groupes = getPrestationsGroupees($pdo);
$pageTitle = 'Prendre rendez-vous | Belle Akwa';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Réservation en ligne</p><h1>Prendre rendez-vous</h1><p>Choisissez votre prestation, puis renseignez vos coordonnées. Aucun compte client n'est nécessaire.</p></div></section>
<section class="section container form-layout">
    <div class="form-main">
        <?php if ($succes !== null): ?><div class="alert alert-success" role="status"><?= e($succes) ?></div><?php endif; ?>
        <?php if ($erreurs !== []): ?><div class="alert alert-error" role="alert"><strong>Veuillez corriger les points suivants :</strong><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form class="form-card" method="post" action="rendez-vous.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>">
            <div class="form-section-heading"><span>01</span><div><h2>Votre prestation</h2><p>Les durées sont prises en compte automatiquement.</p></div></div>
            <div class="field"><label for="id_prestation">Prestation <span aria-hidden="true">*</span></label><select id="id_prestation" name="id_prestation" required><option value="">Sélectionnez une prestation</option><?php foreach ($groupes as $groupe): ?><optgroup label="<?= e($groupe['nom']) ?>"><?php foreach ($groupe['prestations'] as $prestation): ?><option value="<?= e((string) $prestation['id_prestation']) ?>" <?= (string) $prestation['id_prestation'] === $valeurs['id_prestation'] ? 'selected' : '' ?>><?= e($prestation['nom']) ?> - <?= e(formatFcfa($prestation['prix_fcfa'])) ?> - <?= e((string) $prestation['duree_minutes']) ?> min</option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
            <div class="form-row"><div class="field"><label for="date_rdv">Date souhaitée <span aria-hidden="true">*</span></label><input type="date" id="date_rdv" name="date_rdv" min="<?= e(date('Y-m-d')) ?>" value="<?= e($valeurs['date_rdv']) ?>" required></div><div class="field"><label for="heure_debut">Heure de début <span aria-hidden="true">*</span></label><select id="heure_debut" name="heure_debut" required><option value="">Choisir une heure</option><?php for ($h = 8; $h <= 17; $h++): $heure = sprintf('%02d:00', $h); ?><option value="<?= e($heure) ?>" <?= $heure === $valeurs['heure_debut'] ? 'selected' : '' ?>><?= e($heure) ?></option><?php endfor; ?></select></div></div>
            <div class="form-section-heading"><span>02</span><div><h2>Vos coordonnées</h2><p>Nous les utiliserons pour vous recontacter au sujet de votre demande.</p></div></div>
            <div class="field"><label for="nom_cliente">Nom et prénom <span aria-hidden="true">*</span></label><input type="text" id="nom_cliente" name="nom_cliente" maxlength="100" autocomplete="name" value="<?= e($valeurs['nom_cliente']) ?>" required></div>
            <div class="field"><label for="tel_cliente">Téléphone camerounais <span aria-hidden="true">*</span></label><input type="tel" id="tel_cliente" name="tel_cliente" inputmode="numeric" pattern="6[0-9]{8}" maxlength="9" placeholder="6XXXXXXXX" autocomplete="tel-national" value="<?= e($valeurs['tel_cliente']) ?>" required><small>9 chiffres exactement, en commençant par 6.</small></div>
            <div class="field"><label for="message">Message complémentaire <span class="muted">(facultatif)</span></label><textarea id="message" name="message" rows="4" maxlength="1000"><?= e($valeurs['message']) ?></textarea></div>
            <p class="form-note">Les champs marqués d'un astérisque sont obligatoires. Votre réservation est soumise à vérification du planning et reste « En attente » jusqu'à confirmation.</p>
            <button class="button button-primary" type="submit">Envoyer ma demande</button>
        </form>
    </div>
    <aside class="form-aside"><h2>Avant de réserver</h2><ul class="check-list"><li>Ouvert du lundi au samedi.</li><li>Horaires : 08 h 00 à 18 h 00.</li><li>Fermé les dimanches et jours fériés.</li><li>Les rendez-vous déjà pris ne peuvent pas être chevauchés.</li><li>La durée de la prestation est réservée intégralement.</li></ul><div class="aside-note"><strong>Une question ?</strong><p>Consultez notre page contact pour les informations disponibles sur le salon.</p><a href="contact.php" class="text-link">Voir les informations pratiques →</a></div></aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
