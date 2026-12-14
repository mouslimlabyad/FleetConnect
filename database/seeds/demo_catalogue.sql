-- FleetConnect - extra DEMO data for development (Sprint 2: filters, pagination, availability).
-- Safe to run several times. NEVER import in production.
-- Usage (Git Bash):  "$MYSQL" -h 127.0.0.1 -P 3309 -u root fleetconnect < database/seeds/demo_catalogue.sql
USE fleetconnect;
SET NAMES utf8mb4;

INSERT IGNORE INTO agences (nom, slug, ville, adresse, telephone, whatsapp, email, id_plan, statut_abonnement, fin_essai)
VALUES ('Menara Cars', 'menara-cars', 'Marrakech', 'Av. Mohammed VI, Marrakech',
        '+212600000003', '+212600000003', 'contact@menara-demo.ma', 2, 'actif', NULL);

SET @atlas  = (SELECT id FROM agences WHERE slug = 'atlas-auto-location');
SET @menara = (SELECT id FROM agences WHERE slug = 'menara-cars');

INSERT IGNORE INTO vehicules (id_agence, marque, modele, immatriculation, annee, carburant, boite_vitesse, nb_places, prix_jour, caution, statut) VALUES
 (@atlas,  'Peugeot',    '208',       '56789-E-6', 2024, 'essence',    'manuelle',    5, 280.00, 3500.00, 'actif'),
 (@atlas,  'Toyota',     'Corolla',   '67890-F-6', 2023, 'hybride',    'automatique', 5, 450.00, 6000.00, 'actif'),
 (@atlas,  'Dacia',      'Duster',    '78901-G-6', 2023, 'diesel',     'manuelle',    5, 350.00, 5000.00, 'actif'),
 (@menara, 'Dacia',      'Sandero',   '11111-A-7', 2024, 'diesel',     'manuelle',    5, 230.00, 3000.00, 'actif'),
 (@menara, 'Volkswagen', 'Golf 8',    '22222-B-7', 2023, 'diesel',     'automatique', 5, 480.00, 7000.00, 'actif'),
 (@menara, 'Dacia',      'Jogger',    '33333-C-7', 2024, 'diesel',     'manuelle',    7, 400.00, 5000.00, 'actif'),
 (@menara, 'Hyundai',    'i10',       '44444-D-7', 2024, 'essence',    'manuelle',    4, 200.00, 2500.00, 'actif'),
 (@menara, 'Renault',    'Megane E',  '55555-E-7', 2024, 'electrique', 'automatique', 5, 600.00, 9000.00, 'actif'),
 (@menara, 'Kia',        'Sportage',  '66666-F-7', 2023, 'diesel',     'automatique', 5, 650.00, 9000.00, 'actif');

-- Sprint 5 demo: documents that expire soon or have expired (needs migration 002)
UPDATE vehicules SET kilometrage = 42000, assurance_fin = DATE_ADD(CURDATE(), INTERVAL 20 DAY),
       visite_technique_fin = DATE_ADD(CURDATE(), INTERVAL 200 DAY), vignette_annee = YEAR(CURDATE())
 WHERE immatriculation = '12345-A-6' AND kilometrage IS NULL;
UPDATE vehicules SET kilometrage = 31000, assurance_fin = DATE_ADD(CURDATE(), INTERVAL 150 DAY),
       visite_technique_fin = DATE_SUB(CURDATE(), INTERVAL 3 DAY), vignette_annee = YEAR(CURDATE())
 WHERE immatriculation = '23456-B-6' AND kilometrage IS NULL;

-- Sprint 7 demo: public page texts (needs migration 004)
UPDATE agences SET description = 'Agence familiale au centre de Casablanca depuis 2012. Voitures récentes, livraison possible à l''aéroport Mohammed V.',
                   horaires = 'Tous les jours, 8 h 30 - 20 h'
 WHERE slug = 'atlas-auto-location' AND description IS NULL;
UPDATE agences SET description = 'Location de citadines, SUV et 7 places à Marrakech. Remise des clés à la gare ou à l''aéroport Menara.',
                   horaires = 'Lun - sam, 9 h - 19 h'
 WHERE slug = 'menara-cars' AND description IS NULL;
