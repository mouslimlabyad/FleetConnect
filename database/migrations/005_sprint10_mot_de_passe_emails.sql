-- FleetConnect - migration 005 (Sprint 10): forgotten password, French plan descriptions.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 006_... instead)

-- One row per "mot de passe oublié" request, even for an unknown email (id_utilisateur NULL):
-- this lets us limit requests per IP without revealing which emails have an account.
-- Only the SHA-256 of the link token is stored, never the token itself.
CREATE TABLE mot_de_passe_jetons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT UNSIGNED NULL,
    jeton_hash      CHAR(64) NULL,
    ip              VARCHAR(45) NOT NULL,
    expire_at       DATETIME NULL,
    utilise_at      DATETIME NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jeton_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE KEY uq_jeton (jeton_hash),
    INDEX idx_jeton_ip (ip, created_at),
    INDEX idx_jeton_user (id_utilisateur, created_at)
) ENGINE=InnoDB;

UPDATE plans SET description = 'Jusqu''à 10 voitures, planning, contrats'                        WHERE nom = 'Starter';
UPDATE plans SET description = 'Jusqu''à 40 voitures, statistiques, notifications WhatsApp'      WHERE nom = 'Pro';
UPDATE plans SET description = 'Jusqu''à 150 voitures, plusieurs utilisateurs, support prioritaire' WHERE nom = 'Business';
