-- BeautéRDV - Script d'installation MySQL / MariaDB
-- Compte administrateur de démonstration : admin@belleakwa.cm
-- Mot de passe initial : AdminBelleAkwa2025! (à changer après installation)

CREATE DATABASE IF NOT EXISTS beauterdv
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE beauterdv;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS prestation;
DROP TABLE IF EXISTS administrateur;
DROP TABLE IF EXISTS categorie;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE categorie (
  id_categorie INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_categorie),
  UNIQUE KEY uq_categorie_nom (nom),
  KEY idx_categorie_actif_ordre (actif, ordre_affichage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prestation (
  id_prestation INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_categorie INT UNSIGNED NOT NULL,
  nom VARCHAR(120) NOT NULL,
  description VARCHAR(500) NULL,
  prix_fcfa INT UNSIGNED NOT NULL,
  duree_minutes SMALLINT UNSIGNED NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_prestation),
  KEY idx_prestation_categorie (id_categorie),
  KEY idx_prestation_actif_nom (actif, nom),
  CONSTRAINT fk_prestation_categorie FOREIGN KEY (id_categorie)
    REFERENCES categorie (id_categorie) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_prestation_prix CHECK (prix_fcfa > 0),
  CONSTRAINT chk_prestation_duree CHECK (duree_minutes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administrateur (
  id_admin INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  derniere_connexion DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_administrateur_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rendez_vous (
  id_rdv INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_prestation INT UNSIGNED NOT NULL,
  nom_cliente VARCHAR(100) NOT NULL,
  tel_cliente CHAR(9) NOT NULL,
  date_rdv DATE NOT NULL,
  heure_debut TIME NOT NULL,
  heure_fin TIME NOT NULL,
  duree_minutes_snapshot SMALLINT UNSIGNED NOT NULL,
  prix_fcfa_snapshot INT UNSIGNED NOT NULL,
  message VARCHAR(1000) NULL,
  statut VARCHAR(15) NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_rdv),
  KEY idx_rdv_date_heure (date_rdv, heure_debut, heure_fin),
  KEY idx_rdv_statut_date (statut, date_rdv),
  KEY idx_rdv_prestation (id_prestation),
  CONSTRAINT fk_rdv_prestation FOREIGN KEY (id_prestation)
    REFERENCES prestation (id_prestation) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_rdv_statut CHECK (statut IN ('En attente', 'Confirmé', 'Annulé')),
  CONSTRAINT chk_rdv_intervalle CHECK (heure_fin > heure_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4 catégories de démonstration
INSERT INTO categorie (id_categorie, nom, description, ordre_affichage) VALUES
(1, 'Coiffure', 'Coiffure et mise en beauté des cheveux.', 1),
(2, 'Soins esthétiques', 'Soins du visage et du corps.', 2),
(3, 'Manucure & pédicure', 'Beauté et entretien des mains et des pieds.', 3),
(4, 'Maquillage', 'Maquillage pour les occasions et les événements.', 4);

-- 10 prestations de démonstration : prix en FCFA, durées en minutes
INSERT INTO prestation (id_prestation, id_categorie, nom, description, prix_fcfa, duree_minutes) VALUES
(1, 1, 'Brushing', 'Mise en forme et finition des cheveux.', 5000, 60),
(2, 1, 'Tresses simples', 'Réalisation de tresses simples.', 12000, 120),
(3, 1, 'Défrisage', 'Soin défrisant et finition.', 15000, 120),
(4, 1, 'Pose de perruque', 'Installation et ajustement de la perruque.', 10000, 60),
(5, 2, 'Soin du visage', 'Nettoyage et soin du visage.', 10000, 60),
(6, 2, 'Épilation', 'Épilation sur la zone demandée.', 5000, 30),
(7, 2, 'Massage relaxant', 'Massage de détente.', 18000, 90),
(8, 3, 'Manucure', 'Soin et mise en beauté des mains.', 6000, 60),
(9, 3, 'Pédicure', 'Soin et mise en beauté des pieds.', 7000, 60),
(10, 4, 'Maquillage cérémonie', 'Maquillage pour cérémonie ou événement.', 15000, 90);

-- Mot de passe bcrypt valide pour AdminBelleAkwa2025!
INSERT INTO administrateur (id_admin, nom, email, mot_de_passe, actif) VALUES
(1, 'Administratrice Belle Akwa', 'admin@belleakwa.cm', '$2y$12$YUmXMoiq38kpvvyObl06qe2robLwCemaVdVjfG7F05OKf2ox5sO12', 1);

-- 5 rendez-vous de démonstration, dates futures et intervalles sans chevauchement.
-- Les données sont illustratives et peuvent être supprimées après les tests.
INSERT INTO rendez_vous
(id_rdv, id_prestation, nom_cliente, tel_cliente, date_rdv, heure_debut, heure_fin,
 duree_minutes_snapshot, prix_fcfa_snapshot, message, statut) VALUES
(1, 1, 'Amina Essomba', '690123456', '2027-01-04', '09:00:00', '10:00:00', 60, 5000, 'Brushing classique.', 'Confirmé'),
(2, 2, 'Nadia Mvondo', '691234567', '2027-01-04', '10:00:00', '12:00:00', 120, 12000, NULL, 'En attente'),
(3, 5, 'Carole Manga', '692345678', '2027-01-05', '11:00:00', '12:00:00', 60, 10000, 'Soin du visage.', 'Confirmé'),
(4, 7, 'Estelle Tchana', '693456789', '2027-01-06', '14:00:00', '15:30:00', 90, 18000, NULL, 'Annulé'),
(5, 10, 'Mireille Nguemo', '694567890', '2027-01-07', '09:00:00', '10:30:00', 90, 15000, 'Maquillage cérémonie.', 'En attente');
