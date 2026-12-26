-- FleetConnect - migration 009 (Sprint 20): counter bookings and blocked dates.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 010_... instead)

-- A counter booking (origine = 'comptoir') has no client account: id_utilisateur is NULL and the agency types the
-- name and phone. An online booking keeps its account, and client_nom / client_tel stay NULL.
ALTER TABLE reservations
    MODIFY COLUMN id_utilisateur INT UNSIGNED NULL,
    ADD COLUMN origine    ENUM('en_ligne','comptoir') NOT NULL DEFAULT 'en_ligne' AFTER id_utilisateur,
    ADD COLUMN client_nom VARCHAR(120) NULL AFTER origine,
    ADD COLUMN client_tel VARCHAR(30)  NULL AFTER client_nom;

-- Dates when a car cannot be rented. date_fin is INCLUSIVE, like reservations. Removing a block deletes the row
-- (the journal keeps the trace).
CREATE TABLE vehicule_blocages (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence    INT UNSIGNED NOT NULL,
    id_vehicule  INT UNSIGNED NOT NULL,
    date_debut   DATE NOT NULL,
    date_fin     DATE NOT NULL,
    motif        ENUM('entretien','reparation','usage_agence','loue_ailleurs','autre') NOT NULL,
    id_auteur    INT UNSIGNED NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_blocage_agence   FOREIGN KEY (id_agence)   REFERENCES agences(id)      ON DELETE CASCADE,
    CONSTRAINT fk_blocage_vehicule FOREIGN KEY (id_vehicule) REFERENCES vehicules(id)    ON DELETE CASCADE,
    CONSTRAINT fk_blocage_auteur   FOREIGN KEY (id_auteur)   REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_blocage_overlap (id_vehicule, date_debut, date_fin),
    INDEX idx_blocage_agence (id_agence, date_debut)
) ENGINE=InnoDB;
