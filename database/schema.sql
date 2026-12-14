-- =====================================================================
-- FleetConnect by FluxCore Labs - Database schema v1 (multi-agency)
-- MySQL / InnoDB / utf8mb4  |  WampServer, port 3309
-- Run in phpMyAdmin (port 3309) or: mysql -P 3309 -u root -p < schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS fleetconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fleetconnect;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. PLANS : subscription tiers sold to agencies
--    (prices below are PLACEHOLDERS: validate with real agency interviews)
-- ---------------------------------------------------------------------
CREATE TABLE plans (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(50)   NOT NULL,
    prix_mensuel   DECIMAL(10,2) NOT NULL DEFAULT 0,      -- in MAD
    max_vehicules  INT UNSIGNED  NOT NULL,
    description    VARCHAR(255)  NULL,
    actif          TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. AGENCES : the rental agencies (tenants of the platform)
-- ---------------------------------------------------------------------
CREATE TABLE agences (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom                   VARCHAR(120) NOT NULL,
    slug                  VARCHAR(140) NOT NULL UNIQUE,   -- public page: /agence/<slug>
    ville                 VARCHAR(80)  NOT NULL,
    adresse               VARCHAR(255) NULL,
    telephone             VARCHAR(30)  NULL,
    whatsapp              VARCHAR(30)  NULL,
    email                 VARCHAR(150) NULL,
    logo_url              VARCHAR(255) NULL,
    id_plan               INT UNSIGNED NULL,
    statut_abonnement     ENUM('essai','actif','suspendu','expire') NOT NULL DEFAULT 'essai',
    fin_essai             DATE NULL,
    actif                 TINYINT(1)   NOT NULL DEFAULT 1,
    created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_agence_plan FOREIGN KEY (id_plan) REFERENCES plans(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. UTILISATEURS : clients, agency admins, platform super admin
--    id_agence is only filled for role = 'agence_admin'
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence    INT UNSIGNED NULL,
    nom          VARCHAR(120) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    telephone    VARCHAR(30)  NULL,
    mot_de_passe VARCHAR(255) NOT NULL,                  -- password_hash() output only
    role         ENUM('client','agence_admin','super_admin') NOT NULL DEFAULT 'client',
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_agence FOREIGN KEY (id_agence) REFERENCES agences(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_user_agence (id_agence)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. VEHICULES : each vehicle belongs to ONE agency
--    statut is only a manual flag ('maintenance'/'archive').
--    "Rented" is NOT stored here: it is computed from reservations.
-- ---------------------------------------------------------------------
CREATE TABLE vehicules (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence       INT UNSIGNED NOT NULL,
    marque          VARCHAR(60)  NOT NULL,
    modele          VARCHAR(60)  NOT NULL,
    immatriculation VARCHAR(30)  NOT NULL,
    annee           SMALLINT UNSIGNED NULL,
    carburant       ENUM('diesel','essence','hybride','electrique') NOT NULL DEFAULT 'diesel',
    boite_vitesse   ENUM('manuelle','automatique') NOT NULL DEFAULT 'manuelle',
    nb_places       TINYINT UNSIGNED NOT NULL DEFAULT 5,
    prix_jour       DECIMAL(10,2) NOT NULL,              -- in MAD
    caution         DECIMAL(10,2) NOT NULL DEFAULT 0,    -- deposit in MAD
    image_url       VARCHAR(255) NULL,
    statut          ENUM('actif','maintenance','archive') NOT NULL DEFAULT 'actif',
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicule_agence FOREIGN KEY (id_agence) REFERENCES agences(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_agence_immat (id_agence, immatriculation),
    INDEX idx_vehicule_filtre (id_agence, statut, prix_jour)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. RESERVATIONS
--    date_fin is INCLUSIVE: 10 -> 12 = 3 days.
--    id_agence is copied from the vehicle for fast agency-level queries.
-- ---------------------------------------------------------------------
CREATE TABLE reservations (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_vehicule         INT UNSIGNED NOT NULL,
    id_agence           INT UNSIGNED NOT NULL,
    id_utilisateur      INT UNSIGNED NOT NULL,
    date_debut          DATE NOT NULL,
    date_fin            DATE NOT NULL,
    nb_jours            SMALLINT UNSIGNED NOT NULL,
    prix_total          DECIMAL(10,2) NOT NULL,
    statut_reservation  ENUM('en_attente','validee','refusee','annulee','terminee')
                        NOT NULL DEFAULT 'en_attente',
    note_agence         VARCHAR(255) NULL,               -- reason for refusal, remarks...
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resa_vehicule FOREIGN KEY (id_vehicule)    REFERENCES vehicules(id)    ON DELETE CASCADE,
    CONSTRAINT fk_resa_agence   FOREIGN KEY (id_agence)      REFERENCES agences(id)      ON DELETE CASCADE,
    CONSTRAINT fk_resa_user     FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_resa_overlap (id_vehicule, statut_reservation, date_debut, date_fin),
    INDEX idx_resa_agence  (id_agence, statut_reservation),
    INDEX idx_resa_user    (id_utilisateur)
) ENGINE=InnoDB;

-- =====================================================================
-- REFERENCE DATA: subscription plans (needed in production too)
-- Demo agency and cars are in database/seeds/demo_base.sql (development only).
-- Users are never seeded: create them with bash database/create_admin.sh
-- =====================================================================
INSERT INTO plans (nom, prix_mensuel, max_vehicules, description) VALUES
 ('Starter',  199.00,  10, 'Up to 10 vehicles, calendar, contracts'),
 ('Pro',      399.00,  40, 'Up to 40 vehicles, statistics, WhatsApp notifications'),
 ('Business', 799.00, 150, 'Up to 150 vehicles, multi-user, priority support');
