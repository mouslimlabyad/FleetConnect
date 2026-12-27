-- FleetConnect - migration 010 (Sprint 21): real return date of a booking, entry and exit dates of a car.
-- Applied by: bash database/migrate.sh   (never edit this file once applied: create 011_... instead)
-- Old rows are filled ONLY from what was recorded at the time (reports, journal, creation date). Nothing is guessed:
-- a date nobody recorded stays NULL, and the statistics then follow docs/11-sprint21-stabilisation.md.

SET time_zone = '+01:00';   -- Morocco: dates kept as the agency saw them

-- When the car really came back ("Marquer comme rendue" or return report). The planned dates of the contract never change.
ALTER TABLE reservations
    ADD COLUMN rendue_at DATETIME NULL AFTER statut_reservation;
UPDATE reservations r JOIN etats_des_lieux e ON e.id_reservation = r.id AND e.type = 'retour'
   SET r.rendue_at = e.created_at, r.updated_at = r.updated_at
 WHERE r.statut_reservation = 'terminee';
UPDATE reservations r JOIN (SELECT objet_id, MIN(created_at) AS le FROM journal
                             WHERE action = 'reservation.terminer' AND objet_type = 'reservation' GROUP BY objet_id) j ON j.objet_id = r.id
   SET r.rendue_at = LEAST(COALESCE(r.rendue_at, j.le), j.le), r.updated_at = r.updated_at
 WHERE r.statut_reservation = 'terminee';

-- First and last day in the fleet, both included. date_sortie stays NULL while the car is in the fleet,
-- and for a car archived before the journal existed (exit date unknown).
ALTER TABLE vehicules
    ADD COLUMN date_entree DATE NULL AFTER statut,
    ADD COLUMN date_sortie DATE NULL AFTER date_entree;
UPDATE vehicules SET date_entree = DATE(created_at);
UPDATE vehicules v JOIN (SELECT objet_id, MAX(created_at) AS le FROM journal
                          WHERE action = 'flotte.retirer' AND objet_type = 'vehicule' GROUP BY objet_id) j ON j.objet_id = v.id
   SET v.date_sortie = DATE(j.le)
 WHERE v.statut = 'archive';
