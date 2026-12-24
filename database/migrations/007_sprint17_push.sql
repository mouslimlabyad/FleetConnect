-- FleetConnect - migration 007 (Sprint 17): push notifications of the mobile app.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 008_... instead)

-- One row per phone that accepted notifications. Tied to the app sign-in (api_jetons) of that phone:
-- when the client signs out, changes password or deletes the account, the phone stops receiving pushes.
CREATE TABLE push_jetons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT UNSIGNED NOT NULL,
    id_api_jeton    INT UNSIGNED NOT NULL,
    jeton_expo      VARCHAR(200) NOT NULL,
    plateforme      ENUM('ios', 'android') NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_push_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_push_api_jeton FOREIGN KEY (id_api_jeton) REFERENCES api_jetons(id) ON DELETE CASCADE,
    UNIQUE KEY uq_push_jeton (jeton_expo),
    INDEX idx_push_user (id_utilisateur)
) ENGINE=InnoDB;
