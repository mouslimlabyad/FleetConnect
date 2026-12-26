-- FleetConnect - migration 008 (Sprint 19): agency team, roles, invitations, action journal.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 009_... instead)

-- One row per staff account. An account belongs to one agency only (unique id_utilisateur).
--   invited     : actif = 1, accepte_at NULL (the person has not chosen a password yet)
--   active      : actif = 1, accepte_at set
--   deactivated : actif = 0 (never deleted: the journal and the reports keep their author)
CREATE TABLE agence_membres (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence       INT UNSIGNED NOT NULL,
    id_utilisateur  INT UNSIGNED NOT NULL,
    role            ENUM('gerant','reception') NOT NULL,
    actif           TINYINT(1) NOT NULL DEFAULT 1,
    invite_par      INT UNSIGNED NULL,
    accepte_at      DATETIME NULL,
    desactive_at    DATETIME NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_membre_agence FOREIGN KEY (id_agence)      REFERENCES agences(id)      ON DELETE CASCADE,
    CONSTRAINT fk_membre_user   FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_membre_invite FOREIGN KEY (invite_par)     REFERENCES utilisateurs(id) ON DELETE SET NULL,
    UNIQUE KEY uq_membre_user (id_utilisateur),
    INDEX idx_membre_agence (id_agence, actif, role)
) ENGINE=InnoDB;

-- Every existing agency account becomes an active manager
INSERT INTO agence_membres (id_agence, id_utilisateur, role, actif, accepte_at)
SELECT id_agence, id, 'gerant', 1, created_at FROM utilisateurs WHERE role = 'agence_admin' AND id_agence IS NOT NULL;

-- Accounts allowed by each offer (NULL = no limit)
ALTER TABLE plans
    ADD COLUMN max_membres INT UNSIGNED NULL AFTER max_vehicules;
UPDATE plans SET max_membres = 2,    description = 'Jusqu''à 10 voitures, 2 comptes, planning, contrats'                       WHERE nom = 'Starter';
UPDATE plans SET max_membres = 5,    description = 'Jusqu''à 40 voitures, 5 comptes, statistiques, notifications WhatsApp'     WHERE nom = 'Pro';
UPDATE plans SET max_membres = NULL, description = 'Jusqu''à 150 voitures, comptes illimités, support prioritaire'             WHERE nom = 'Business';

-- Invitations reuse the one-time links of "mot de passe oublié"
ALTER TABLE mot_de_passe_jetons
    ADD COLUMN type ENUM('reinitialisation','invitation') NOT NULL DEFAULT 'reinitialisation' AFTER id_utilisateur;

-- Who did what. id_agence NULL = platform action. Never holds CIN, licence numbers or free text typed by staff.
CREATE TABLE journal (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agence       INT UNSIGNED NULL,
    id_utilisateur  INT UNSIGNED NULL,
    action          VARCHAR(60)  NOT NULL,
    objet_type      VARCHAR(30)  NULL,
    objet_id        INT UNSIGNED NULL,
    details         VARCHAR(500) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_journal_agence FOREIGN KEY (id_agence)      REFERENCES agences(id)      ON DELETE SET NULL,
    CONSTRAINT fk_journal_user   FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_journal_agence (id_agence, id),
    INDEX idx_journal_user (id_utilisateur, id)
) ENGINE=InnoDB;
