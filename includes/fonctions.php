<?php
declare(strict_types=1);

/** Echappe toute valeur avant son insertion dans le HTML. */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatFcfa(int|float|string $montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' FCFA';
}

function genererJetonCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function verifierJetonCsrf(?string $jeton): bool
{
    return is_string($jeton)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $jeton);
}

function definirMessageFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function lireMessageFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

function estAdminConnecte(): bool
{
    return isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id'])
        && $_SESSION['admin_id'] > 0;
}

function exigerAdmin(): void
{
    if (!estAdminConnecte()) {
        definirMessageFlash('erreur', 'Veuillez vous connecter pour accéder à cet espace.');
        header('Location: login.php');
        exit;
    }
}

/** Dates mobiles officiellement fériées à compléter chaque année si nécessaire (ex. Aïd). */
const JOURS_FERIES_COMPLEMENTAIRES = [
    // Exemple de format : '2027-03-XX'. Ajouter uniquement une date confirmée officiellement.
];

function estJourFerie(string $date): bool
{
    $dateObjet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$dateObjet || $dateObjet->format('Y-m-d') !== $date) {
        return false;
    }

    $joursFixes = [
        '01-01', // Jour de l'An
        '02-11', // Fête de la Jeunesse
        '01-05', // Fête du Travail
        '20-05', // Fête nationale
        '15-08', // Assomption
        '01-11', // Toussaint
        '25-12'  // Noël
    ];
    if (in_array($dateObjet->format('d-m'), $joursFixes, true)) {
        return true;
    }

    $annee = (int) $dateObjet->format('Y');
    $paquesTimestamp = easter_date($annee);
    $vendrediSaint = (new DateTimeImmutable('@' . $paquesTimestamp))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()))
        ->modify('-2 days')->format('Y-m-d');
    $ascension = (new DateTimeImmutable('@' . $paquesTimestamp))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()))
        ->modify('+39 days')->format('Y-m-d');

    return $date === $vendrediSaint
        || $date === $ascension
        || in_array($date, JOURS_FERIES_COMPLEMENTAIRES, true);
}

function estJourOuvre(string $date): bool
{
    $dateObjet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$dateObjet || $dateObjet->format('Y-m-d') !== $date) {
        return false;
    }
    $numeroJour = (int) $dateObjet->format('N');
    return $numeroJour >= 1 && $numeroJour <= 6 && !estJourFerie($date);
}

/** Retourne les prestations actives organisées par catégorie. */
function getPrestationsGroupees(PDO $pdo): array
{
    $requete = $pdo->prepare(
        'SELECT c.id_categorie, c.nom AS categorie_nom, c.description AS categorie_description,
                p.id_prestation, p.nom AS prestation_nom, p.description AS prestation_description,
                p.prix_fcfa, p.duree_minutes
         FROM categorie c
         INNER JOIN prestation p ON p.id_categorie = c.id_categorie
         WHERE c.actif = 1 AND p.actif = 1
         ORDER BY c.ordre_affichage, c.nom, p.nom'
    );
    $requete->execute();

    $groupes = [];
    foreach ($requete->fetchAll() as $ligne) {
        $idCategorie = (int) $ligne['id_categorie'];
        if (!isset($groupes[$idCategorie])) {
            $groupes[$idCategorie] = [
                'nom' => $ligne['categorie_nom'],
                'description' => $ligne['categorie_description'],
                'prestations' => []
            ];
        }
        $groupes[$idCategorie]['prestations'][] = [
            'id_prestation' => (int) $ligne['id_prestation'],
            'nom' => $ligne['prestation_nom'],
            'description' => $ligne['prestation_description'],
            'prix_fcfa' => (int) $ligne['prix_fcfa'],
            'duree_minutes' => (int) $ligne['duree_minutes']
        ];
    }
    return $groupes;
}

/**
 * Vérifie l'intersection entre [début, fin[ du nouveau rendez-vous
 * et les intervalles déjà réservés non annulés à la même date.
 */
function estCreneauDisponible(
    PDO $pdo,
    string $date,
    string $heureDebut,
    int $dureeMinutes,
    ?int $idRdvExclu = null
): bool {
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $heureDebut);
    if (!$debut || $dureeMinutes <= 0) {
        return false;
    }
    $fin = $debut->modify('+' . $dureeMinutes . ' minutes');
    $heureFin = $fin->format('H:i:s');
    if ($fin->format('Y-m-d') !== $date || $heureFin > '18:00:00') {
        return false;
    }

    if ($idRdvExclu !== null) {
        $requete = $pdo->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE date_rdv = :date_rdv
               AND statut <> 'Annulé'
               AND heure_debut < :heure_fin
               AND heure_fin > :heure_debut
               AND id_rdv <> :id_exclu"
        );
        $requete->execute([
            'date_rdv' => $date,
            'heure_fin' => $heureFin,
            'heure_debut' => $debut->format('H:i:s'),
            'id_exclu' => $idRdvExclu
        ]);
    } else {
        $requete = $pdo->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE date_rdv = :date_rdv
               AND statut <> 'Annulé'
               AND heure_debut < :heure_fin
               AND heure_fin > :heure_debut"
        );
        $requete->execute([
            'date_rdv' => $date,
            'heure_fin' => $heureFin,
            'heure_debut' => $debut->format('H:i:s')
        ]);
    }
    return (int) $requete->fetchColumn() === 0;
}

/** Verrou MySQL par date pour éviter deux insertions concurrentes sur le même jour. */
function verrouillerJour(PDO $pdo, string $date): bool
{
    $requete = $pdo->prepare('SELECT GET_LOCK(:nom_verrou, 5)');
    $requete->execute(['nom_verrou' => 'beauterdv_' . str_replace('-', '', $date)]);
    return (int) $requete->fetchColumn() === 1;
}

function deverrouillerJour(PDO $pdo, string $date): void
{
    $requete = $pdo->prepare('SELECT RELEASE_LOCK(:nom_verrou)');
    $requete->execute(['nom_verrou' => 'beauterdv_' . str_replace('-', '', $date)]);
}

function genererLienWhatsApp(string $telephone, string $message): string
{
    $numero = preg_replace('/\D+/', '', $telephone) ?? '';
    return 'https://wa.me/237' . $numero . '?text=' . rawurlencode($message);
}
