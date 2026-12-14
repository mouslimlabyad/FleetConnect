-- FleetConnect - migration 002 (Sprint 5): contract data, check-in/check-out reports, deposit tracking, vehicle documents.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 003_... instead)

-- Vehicle documents and mileage
ALTER TABLE vehicules
    ADD COLUMN kilometrage          INT UNSIGNED NULL AFTER caution,
    ADD COLUMN assurance_fin        DATE NULL AFTER kilometrage,
    ADD COLUMN visite_technique_fin DATE NULL AFTER assurance_fin,
    ADD COLUMN vignette_annee       SMALLINT UNSIGNED NULL AFTER visite_technique_fin;

-- Contract: driver identity (entered by the agency at handover) and deposit tracking
ALTER TABLE reservations
    ADD COLUMN conducteur_nom     VARCHAR(120) NULL AFTER note_agence,
    ADD COLUMN conducteur_piece   VARCHAR(40)  NULL AFTER conducteur_nom,      -- CIN or passport number
    ADD COLUMN conducteur_permis  VARCHAR(40)  NULL AFTER conducteur_piece,
    ADD COLUMN caution_statut     ENUM('non_versee','encaissee','restituee','retenue') NOT NULL DEFAULT 'non_versee' AFTER conducteur_permis,
    ADD COLUMN caution_montant    DECIMAL(10,2) NULL AFTER caution_statut,      -- amount actually received
    ADD COLUMN caution_retenue    DECIMAL(10,2) NULL AFTER caution_montant,     -- amount kept (damage, fuel...)
    ADD COLUMN caution_motif      VARCHAR(255)  NULL AFTER caution_retenue;

-- Check-in (depart) and check-out (retour) reports, one of each per reservation
CREATE TABLE etats_des_lieux (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_reservation   INT UNSIGNED NOT NULL,
    type             ENUM('depart','retour') NOT NULL,
    kilometrage      INT UNSIGNED NOT NULL,
    carburant        TINYINT UNSIGNED NOT NULL,          -- fuel level in eighths: 0 (empty) .. 8 (full)
    proprete         ENUM('propre','correct','sale') NOT NULL DEFAULT 'propre',
    remarques        TEXT NULL,
    id_auteur        INT UNSIGNED NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_edl_resa   FOREIGN KEY (id_reservation) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_edl_auteur FOREIGN KEY (id_auteur) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    UNIQUE KEY uq_edl (id_reservation, type)
) ENGINE=InnoDB;

-- Dated photos of the vehicle attached to a report
CREATE TABLE etats_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_etat     INT UNSIGNED NOT NULL,
    chemin      VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photo_etat FOREIGN KEY (id_etat) REFERENCES etats_des_lieux(id) ON DELETE CASCADE,
    INDEX idx_photo_etat (id_etat)
) ENGINE=InnoDB;
