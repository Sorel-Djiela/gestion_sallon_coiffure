<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';

if (estAdminConnecte()) {
    header('Location: dashboard.php');
    exit;
}
$erreur = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    if (!verifierJetonCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'La session du formulaire a expiré. Rechargez la page.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $motDePasse === '') {
        $erreur = 'Adresse e-mail ou mot de passe incorrect.';
    } else {
        $requete = $pdo->prepare('SELECT id_admin, nom, email, mot_de_passe FROM administrateur WHERE email = :email AND actif = 1 LIMIT 1');
        $requete->execute(['email' => $email]);
        $administrateur = $requete->fetch();
        if ($administrateur && password_verify($motDePasse, $administrateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $administrateur['id_admin'];
            $_SESSION['admin_nom'] = (string) $administrateur['nom'];
            $maj = $pdo->prepare('UPDATE administrateur SET derniere_connexion = NOW() WHERE id_admin = :id');
            $maj->execute(['id' => (int) $administrateur['id_admin']]);
            definirMessageFlash('succes', 'Bienvenue dans votre espace d’administration.');
            header('Location: dashboard.php');
            exit;
        }
        $erreur = 'Adresse e-mail ou mot de passe incorrect.';
    }
}
$pageTitle = 'Connexion administratrice | Belle Akwa';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-wrap container">
    <div class="auth-card"><p class="eyebrow">Espace sécurisé</p><h1>Connexion</h1><p>Accès réservé à l'administratrice du salon.</p>
        <?php if ($erreur !== null): ?><div class="alert alert-error" role="alert"><?= e($erreur) ?></div><?php endif; ?>
        <form method="post" action="login.php" class="form-card form-card-plain">
            <input type="hidden" name="csrf_token" value="<?= e(genererJetonCsrf()) ?>">
            <div class="field"><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" autocomplete="username" value="<?= e($email) ?>" required></div>
            <div class="field"><label for="mot_de_passe">Mot de passe</label><input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required></div>
            <button class="button button-primary" type="submit">Se connecter</button>
        </form>
        <p class="muted small">Compte de démonstration : voir les identifiants dans README.md. Changez le mot de passe après la première connexion.</p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
