-- Création de la base de données
CREATE DATABASE IF NOT EXISTS fleetconnect_db;
USE fleetconnect_db;

-- 1. Table des agences
CREATE TABLE agences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    ville VARCHAR(50) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Table des utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agence_id INT NULL, 
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('client', 'gerant', 'super_admin') DEFAULT 'client',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agence_id) REFERENCES agences(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Table des véhicules
CREATE TABLE vehicules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agence_id INT NOT NULL,
    marque VARCHAR(50) NOT NULL,
    modele VARCHAR(50) NOT NULL,
    immatriculation VARCHAR(20) NOT NULL UNIQUE,
    boite_vitesse ENUM('manuelle', 'automatique') DEFAULT 'manuelle',
    prix_jour DECIMAL(10,2) NOT NULL,
    statut ENUM('disponible', 'en_location', 'maintenance') DEFAULT 'disponible',
    image_url VARCHAR(255) NULL, 
    FOREIGN KEY (agence_id) REFERENCES agences(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Table des réservations
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    vehicule_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    prix_total DECIMAL(10,2) NOT NULL,
    statut ENUM('en_attente', 'validee', 'refusee', 'terminee') DEFAULT 'en_attente',
    date_demande DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- JEU D'ESSAI (Données de test)
INSERT INTO agences (nom, telephone, ville) VALUES ('AutoLoc Casa', '0611223344', 'Casablanca');
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES ('Labyad', 'Mouslim', 'mouslim@fleetconnect.ma', '123456', 'super_admin');
INSERT INTO vehicules (agence_id, marque, modele, immatriculation, boite_vitesse, prix_jour) VALUES (1, 'Dacia', 'Logan', '12345-A-1', 'manuelle', 250.00);