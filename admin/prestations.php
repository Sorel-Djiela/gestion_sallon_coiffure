<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';
exigerAdmin();

$erreurs = [];
$flash = lireMessageFlash();
$formulaire = ['id_prestation' => '', 'id_categorie' => '', 'nom' => '', 'description' => '', 'prix_fcfa' => '', 'duree_minutes' => '60'];

if (isset($_GET['edit'])) {
    $idEdition = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idEdition !== false) {
        $lecture = $pdo->prepare('SELECT id_prestation, id_categorie, nom, description, prix_fcfa, duree_minutes FROM prestation WHERE id_prestation = :id LIMIT 1');
        $lecture->execute(['id' => $idEdition]);
        $ligne = $lecture->fetch();
        if ($ligne) {
            $formulaire = array_map(static fn($valeur): string => (string) ($valeur ?? ''), $ligne);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if (!verifierJetonCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page.';
    } elseif ($action === 'supprimer') {
        $id = filter_var($_POST['id_prestation'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $erreurs[] = 'Prestation à supprimer invalide.';
        } else {
            $compte = $pdo->prepare('SELECT COUNT(*) FROM rendez_vous WHERE id_prestation = :id');
            $compte->execute(['id' => $id]);
            if ((int) $compte->fetchColumn() > 0) {
                $suppression = $pdo->prepare('UPDATE prestation SET actif = 0, updated_at = NOW() WHERE id_prestation = :id');
                $suppression->execute(['id' => $id]);
                definirMessageFlash('succes', 'La prestation est archivée car elle possède des rendez-vous historiques.');
            } else {
                $suppression = $pdo->prepare('DELETE FROM prestation WHERE id_prestation = :id');
                $suppression->execute(['id' => $id]);
                definirMessageFlash('succes', 'La prestation a été supprimée.');
            }
            header('Location: prestations.php');
            exit;
        }
    } elseif ($action === 'enregistrer') {
        $formulaire = [
            'id_prestation' => trim((string) ($_POST['id_prestation'] ?? '')),
            'id_categorie' => trim((string) ($_POST['id_categorie'] ?? '')),
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'prix_fcfa' => trim((string) ($_POST['prix_fcfa'] ?? '')),
            'duree_minutes' => trim((string) ($_POST['duree_minutes'] ?? ''))
        ];
        $idCategorie = filter_var($formulaire['id_categorie'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $idPrestation = $formulaire['id_prestation'] !== '' ? filter_var($formulaire['id_prestation'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
        $prix = filter_var($formulaire['prix_fcfa'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000000]]);
        $duree = filter_var($formulaire['duree_minutes'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 720]]);
        if ($idCategorie === false) { $erreurs[] = 'Sélectionnez une catégorie valide.'; }
        if ($formulaire['nom'] === '' || strlen($formulaire['nom']) > 120) { $erreurs[] = 'Le nom est obligatoire (120 caractères maximum).'; }
        if (strlen($formulaire['description']) > 500) { $erreurs[] = 'La description ne doit pas dépasser 500 caractères.'; }
        if ($prix === false) { $erreurs[] = 'Le prix doit être un entier positif en FCFA.'; }
        if ($duree === false) { $erreurs[] = 'La durée doit être comprise entre 1 et 720 minutes.'; }
        if ($formulaire['id_prestation'] !== '' && $idPrestation === false) { $erreurs[] = 'Identifiant de prestation invalide.'; }
        if ($idCategorie !== false) {
            $categorieExiste = $pdo->prepare('SELECT COUNT(*) FROM categorie WHERE id_categorie = :id AND actif = 1');
            $categorieExiste->execute(['id' => $idCategorie]);
            if ((int) $categorieExiste->fetchColumn() !== 1) { $erreurs[] = 'La catégorie choisie n’existe pas ou est inactive.'; }
        }
        if ($erreurs === []) {
            if ($idPrestation === null) {
                $insertion = $pdo->prepare('INSERT INTO prestation (id_categorie, nom, description, prix_fcfa, duree_minutes, actif) VALUES (:categorie, :nom, :description, :prix, :duree, 1)');
                $insertion->execute(['categorie' => $idCategorie, 'nom' => $formulaire['nom'], 'description' => $formulaire['description'] !== '' ? $formulaire['description'] : null, 'prix' => $prix, 'duree' => $duree]);
                definirMessageFlash('succes', 'La prestation a été ajoutée.');
            } else {
                $modification = $pdo->prepare('UPDATE prestation SET id_categorie = :categorie, nom = :nom, description = :description, prix_fcfa = :prix, duree_minutes = :duree, actif = 1, updated_at = NOW() WHERE id_prestation = :id');
                $modification->execute(['categorie' => $idCategorie, 'nom' => $formulaire['nom'], 'description' => $formulaire['description'] !== '' ? $formulaire['description'] : null, 'prix' => $prix, 'duree' => $duree, 'id' => $idPrestation]);
                definirMessageFlash('succes', 'La prestation a été modifiée. Les rendez-vous passés conservent leur prix et leur durée historiques.');
            }
            header('Location: prestations.php');
            exit;
        }
    } else {
        $erreurs[] = 'Action non reconnue.';
    }
}

$categories = $pdo->prepare('SELECT id_categorie, nom FROM categorie WHERE actif = 1 ORDER BY ordre_affichage, nom');
$categories->execute();
$listeCategories = $categories->fetchAll();
$liste = $pdo->prepare('SELECT p.id_prestation, p.nom, p.description, p.prix_fcfa, p.duree_minutes, p.actif, c.nom AS categorie_nom FROM prestation p INNER JOIN categorie c ON c.id_categorie = p.id_categorie ORDER BY p.actif DESC, c.ordre_affichage, p.nom');
$liste->execute();
$prestations = $liste->fetchAll();
$pageTitle = 'Gestion des prestations | BeautéRDV';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page container">
    <div class="admin-heading"><div><p class="eyebrow">Administration · F8</p><h1>Gestion des prestations</h1><p>Ajoutez, modifiez, archivez ou supprimez les prestations proposées sur le site.</p></div><a class="button button-outline" href="dashboard.php">Retour au tableau de bord</a></div>
    <?php if ($flash): ?><div class="alert <?= $flash['type'] === 'erreur' ? 'alert-error' : 'alert-success' ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($erreurs !== []): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <section class="admin-section form-admin-section"><div><p class="eyebrow">Fiche prestation</p><h2><?= $formulaire['id_prestation'] !== '' ? 'Modifier la prestation' : 'Ajouter une prestation' ?></h2></div>
        <form method="post" action="prestations.php" class="form-card form-card-plain"><input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>"><input type="hidden" name="id_prestation" value="<?= e($formulaire['id_prestation']) ?>">
            <div class="form-row"><div class="field"><label for="id_categorie">Catégorie</label><select id="id_categorie" name="id_categorie" required><option value="">Choisir</option><?php foreach ($listeCategories as $categorie): ?><option value="<?= e((string) $categorie['id_categorie']) ?>" <?= (string) $categorie['id_categorie'] === $formulaire['id_categorie'] ? 'selected' : '' ?>><?= e($categorie['nom']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="nom">Nom</label><input id="nom" name="nom" maxlength="120" value="<?= e($formulaire['nom']) ?>" required></div></div>
            <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="2" maxlength="500"><?= e($formulaire['description']) ?></textarea></div>
            <div class="form-row"><div class="field"><label for="prix_fcfa">Prix (FCFA)</label><input type="number" id="prix_fcfa" name="prix_fcfa" min="1" step="1" value="<?= e($formulaire['prix_fcfa']) ?>" required></div><div class="field"><label for="duree_minutes">Durée (minutes)</label><input type="number" id="duree_minutes" name="duree_minutes" min="1" max="720" step="1" value="<?= e($formulaire['duree_minutes']) ?>" required></div></div>
            <div class="form-actions"><button class="button button-primary" name="action" value="enregistrer" type="submit">Enregistrer</button><?php if ($formulaire['id_prestation'] !== ''): ?><a class="button button-outline" href="prestations.php">Annuler la modification</a><?php endif; ?></div>
        </form>
    </section>
    <section class="admin-section"><p class="eyebrow">Catalogue</p><h2>Prestations enregistrées</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Durée</th><th>État</th><th>Actions</th></tr></thead><tbody><?php foreach ($prestations as $prestation): ?><tr><td><strong><?= e($prestation['nom']) ?></strong><small><?= e($prestation['description'] ?? '') ?></small></td><td><?= e($prestation['categorie_nom']) ?></td><td><?= e(formatFcfa((int) $prestation['prix_fcfa'])) ?></td><td><?= e((string) $prestation['duree_minutes']) ?> min</td><td><?= (int) $prestation['actif'] === 1 ? 'Active' : 'Archivée' ?></td><td class="actions-cell"><a class="small-link" href="prestations.php?edit=<?= e((string) $prestation['id_prestation']) ?>">Modifier</a><?php if ((int) $prestation['actif'] === 1): ?><form method="post" action="prestations.php" onsubmit="return confirm('Supprimer ou archiver cette prestation ?');"><input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>"><input type="hidden" name="id_prestation" value="<?= e((string) $prestation['id_prestation']) ?>"><button class="mini-button mini-button-danger" type="submit" name="action" value="supprimer">Supprimer</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if ($prestations === []): ?><tr><td colspan="6">Aucune prestation enregistrée.</td></tr><?php endif; ?></tbody></table></div></section>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
