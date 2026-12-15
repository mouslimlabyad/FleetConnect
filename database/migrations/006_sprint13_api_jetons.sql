-- FleetConnect - migration 006 (Sprint 13): access tokens of the JSON API (mobile app).
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 007_... instead)

-- One row per signed-in device. Only the SHA-256 of the token is stored: a stolen database
-- does not give access to any account. A token expires after 90 days without use.
CREATE TABLE api_jetons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT UNSIGNED NOT NULL,
    jeton_hash      CHAR(64) NOT NULL,
    appareil        VARCHAR(80) NOT NULL DEFAULT 'Application',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    utilise_at      DATETIME NOT NULL,
    expire_at       DATETIME NOT NULL,
    revoque_at      DATETIME NULL,
    CONSTRAINT fk_api_jeton_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE KEY uq_api_jeton (jeton_hash),
    INDEX idx_api_jeton_user (id_utilisateur)
) ENGINE=InnoDB;
