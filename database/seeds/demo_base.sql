-- FleetConnect - DEMO agency and cars for development (loaded by install.sh unless --prod).
-- Safe to run several times. NEVER import in production.
USE fleetconnect;
SET NAMES utf8mb4;

INSERT IGNORE INTO agences (nom, slug, ville, adresse, telephone, whatsapp, email, id_plan, statut_abonnement, fin_essai) VALUES
 ('Atlas Auto Location', 'atlas-auto-location', 'Casablanca', 'Bd Zerktouni, Casablanca',
  '+212600000001', '+212600000001', 'contact@atlas-demo.ma', 1, 'essai', DATE_ADD(CURDATE(), INTERVAL 30 DAY));


SET @atlas = (SELECT id FROM agences WHERE slug = 'atlas-auto-location');

INSERT IGNORE INTO vehicules (id_agence, marque, modele, immatriculation, annee, carburant, boite_vitesse, nb_places, prix_jour, caution, statut) VALUES
 (@atlas, 'Dacia',   'Logan',   '12345-A-6', 2023, 'diesel',  'manuelle',     5, 250.00, 3000.00, 'actif'),
 (@atlas, 'Renault', 'Clio 5',  '23456-B-6', 2023, 'diesel',  'manuelle',     5, 300.00, 4000.00, 'actif'),
 (@atlas, 'Hyundai', 'Tucson',  '34567-C-6', 2022, 'diesel',  'automatique',  5, 550.00, 8000.00, 'actif'),
 (@atlas, 'Kia',     'Picanto', '45678-D-6', 2024, 'essence', 'manuelle',     4, 220.00, 2500.00, 'maintenance');
