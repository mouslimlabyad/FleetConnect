-- FleetConnect - migration 004 (Sprint 7): public agency page and in-app notifications.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 005_... instead)

-- Public page content, edited by the agency
ALTER TABLE agences
    ADD COLUMN description VARCHAR(600) NULL AFTER email,
    ADD COLUMN horaires    VARCHAR(120) NULL AFTER description;

-- In-app notifications (booking request, accepted, refused, cancelled...)
CREATE TABLE notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT UNSIGNED NOT NULL,
    message         VARCHAR(255) NOT NULL,
    lien            VARCHAR(255) NULL,           -- internal path, without BASE_URL
    lu              TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_notif_user (id_utilisateur, lu, created_at)
) ENGINE=InnoDB;
