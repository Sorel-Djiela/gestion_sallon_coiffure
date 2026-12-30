# BeautéRDV - Belle Akwa

Application pédagogique de réservation en ligne pour le salon de coiffure et d'esthétique Belle Akwa, situé à Akwa (Douala, Cameroun).

## 1. Fonctionnalités

- **F1** Accueil : présentation, horaires, localisation générale et contact.
- **F2** Catalogue des prestations chargé depuis MySQL et regroupé par catégorie.
- **F3** Formulaire de rendez-vous sans création de compte.
- **F4** Refus des dates passées, dimanches, jours fériés, heures hors ouverture et intervalles qui chevauchent un rendez-vous non annulé.
- **F5** Connexion/déconnexion de l'administratrice avec sessions PHP.
- **F6** Tableau de bord et filtres par date/statut.
- **F7** Confirmation et annulation d'un rendez-vous via POST et jeton CSRF.
- **F8** CRUD des prestations. Une prestation liée à des rendez-vous historiques est archivée plutôt que physiquement supprimée.
- **F9** Interface responsive (mobile, tablette, ordinateur).
- **F10** Statistiques par prestation et chiffre d'affaires prévisionnel du mois (rendez-vous « En attente » ou « Confirmé »).
- **F11** Lien WhatsApp prérempli vers le numéro de la cliente depuis le tableau de bord.

## 2. Environnement requis

- PHP 8.0 ou supérieur (PHP 8.1+ recommandé) (extensions `pdo_mysql`, `mbstring` facultative, `openssl` et `json`).
- MySQL 8 ou MariaDB récent.
- Apache (XAMPP, WAMP, MAMP ou installation équivalente).
- Navigateur récent.

## 3. Installation avec XAMPP

1. Copier le dossier `beauterdv_NomGroupe` dans `C:\xampp\htdocs\` (Windows) ou dans le répertoire web de votre environnement.
2. Démarrer Apache et MySQL.
3. Ouvrir phpMyAdmin, choisir **Importer**, puis importer `sql/beauterdv.sql`. **Attention : ce script supprime puis recrée les tables du schéma `beauterdv` et insère des données de démonstration. Ne l’importez pas sur une base contenant des données à conserver. Faites une sauvegarde préalable si nécessaire.**
4. Vérifier les paramètres de connexion au début de `includes/connexion.php` ou définir les variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
5. Ouvrir `http://localhost/beauterdv_NomGroupe/`.
6. Ouvrir `http://localhost/beauterdv_NomGroupe/admin/login.php` pour l'administration.

Valeurs par défaut de la connexion locale : hôte `127.0.0.1`, port `3306`, base `beauterdv`, utilisateur `root`, mot de passe vide. Modifiez ces valeurs selon votre installation. En production, créez un utilisateur SQL dédié avec des droits limités.

## 4. Compte administrateur de test

- E-mail : `admin@belleakwa.cm`
- Mot de passe initial : `AdminBelleAkwa2025!`

Le script SQL stocke le mot de passe sous forme de hash bcrypt. **Changez le mot de passe initial avant toute mise en ligne** et remplacez les données de démonstration. Le projet de base ne comporte pas d'écran de changement de mot de passe : l'administrateur système peut générer un nouveau hash avec `password_hash()` puis mettre à jour la ligne `administrateur`.

## 5. Règles métier implémentées

- Ouverture du lundi au samedi, de 08 h 00 à 18 h 00 ; fermeture le dimanche et les jours fériés.
- Départs de rendez-vous proposés à heure entière : 08:00, 09:00, ..., 17:00.
- La durée effective est celle de la prestation, stockée en minutes. L'heure de fin est calculée côté serveur et doit être au plus égale à 18:00.
- Les intervalles sont traités comme semi-ouverts `[heure_debut, heure_fin[` : deux prestations peuvent se suivre exactement à l'heure de fin de la première.
- Le contrôle SQL de chevauchement utilise `heure_debut < nouvelle_heure_fin AND heure_fin > nouvelle_heure_debut`, pour les rendez-vous dont le statut n'est pas `Annulé`.
- Un verrou nommé MySQL par date (`GET_LOCK`) sérialise les insertions concurrentes du même jour afin de réduire le risque de double réservation simultanée.
- Téléphone : neuf chiffres exactement, regex serveur `^6[0-9]{8}$`.
- Un prix et une durée « snapshot » sont conservés dans chaque rendez-vous pour préserver l'historique si une prestation est modifiée.

### Jours fériés

Les jours fixes du calendrier camerounais (1er janvier, 11 février, 1er mai, 20 mai, 15 août, 1er novembre et 25 décembre), le Vendredi saint et l'Ascension sont contrôlés par le code. Les jours mobiles supplémentaires, notamment ceux dont la date est fixée chaque année par annonce officielle (ex. fêtes musulmanes), doivent être ajoutés dans la constante `JOURS_FERIES_COMPLEMENTAIRES` de `includes/fonctions.php`. Vérifiez et actualisez cette liste pour chaque année avant l'ouverture du calendrier de réservation. Aucun jour variable n'est inventé dans le code.

## 6. Sécurité mise en place

- Sorties HTML échappées via `e()` et `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- Accès PDO avec exceptions, `utf8mb4`, requêtes préparées et émulation des requêtes préparées désactivée.
- Validation des champs côté serveur ; les attributs HTML ne remplacent jamais cette validation.
- Mot de passe admin stocké avec bcrypt et vérifié par `password_verify()`.
- `session_regenerate_id(true)` à la connexion, cookies `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS.
- Jeton CSRF sur les formulaires POST sensibles.
- Verrouillage concurrentiel des réservations par date.

## 7. Personnalisation avant soutenance / mise en production

1. Remplacer le contenu de démonstration (catégories, prix, durées, rendez-vous).
2. Renseigner l'adresse exacte du salon, son numéro public et ses coordonnées officielles dans `index.php` et `contact.php`.
3. Mettre à jour `JOURS_FERIES_COMPLEMENTAIRES` avec les jours fériés variables annoncés officiellement.
4. Remplacer le mot de passe du compte administrateur.
5. Activer HTTPS et configurer un compte SQL dédié avant un déploiement sur Internet.

## 8. Arborescence

```text
beauterdv_NomGroupe/
├── index.php
├── prestations.php
├── rendez-vous.php
├── contact.php
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   └── prestations.php
├── includes/
│   ├── connexion.php
│   ├── header.php
│   ├── footer.php
│   └── fonctions.php
├── css/
│   └── style.css
├── images/
│   └── logo.svg
├── sql/
│   └── beauterdv.sql
└── README.md
```
# gestion_sallon_coiffure
