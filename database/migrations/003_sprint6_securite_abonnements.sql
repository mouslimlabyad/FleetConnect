-- FleetConnect - migration 003 (Sprint 6): login attempt limiting and subscription management.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 004_... instead)

-- Failed login attempts (one row per failure), used to slow down password guessing
CREATE TABLE connexion_tentatives (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150) NOT NULL,
    ip          VARCHAR(45)  NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tentatives_email_ip (email, ip, created_at),
    INDEX idx_tentatives_ip (ip, created_at)
) ENGINE=InnoDB;

-- End of the paid period (the trial end stays in fin_essai). NULL = no end date.
ALTER TABLE agences
    ADD COLUMN fin_abonnement DATE NULL AFTER fin_essai;

-- Every change of plan / status / dates made by the super admin
CREATE TABLE abonnement_historique (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence       INT UNSIGNED NOT NULL,
    id_plan         INT UNSIGNED NULL,
    statut          ENUM('essai','actif','suspendu','expire') NOT NULL,
    fin_essai       DATE NULL,
    fin_abonnement  DATE NULL,
    note            VARCHAR(255) NULL,
    id_auteur       INT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_abohist_agence FOREIGN KEY (id_agence) REFERENCES agences(id) ON DELETE CASCADE,
    CONSTRAINT fk_abohist_plan   FOREIGN KEY (id_plan)   REFERENCES plans(id)   ON DELETE SET NULL,
    CONSTRAINT fk_abohist_auteur FOREIGN KEY (id_auteur) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_abohist_agence (id_agence, created_at)
) ENGINE=InnoDB;
