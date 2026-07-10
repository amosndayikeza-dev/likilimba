-- --------------------------------------------------------
-- Base de données : likilimba_db
-- --------------------------------------------------------
CREATE DATABASE IF NOT EXISTS likilimba_db;
USE likilimba_db;

-- --------------------------------------------------------
-- Table `organisations`
-- --------------------------------------------------------
CREATE TABLE organisations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    adresse VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Table `groupes`
-- --------------------------------------------------------
CREATE TABLE groupes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organisation_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    statut ENUM('ACTIF', 'FERME') DEFAULT 'ACTIF',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organisation_id) REFERENCES organisations(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table `parametres_groupe`
-- --------------------------------------------------------
CREATE TABLE parametres_groupe (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL UNIQUE,
    montant_cotisation DECIMAL(15,2) NOT NULL,
    frequence_cotisation ENUM('HEBDOMADAIRE', 'MENSUELLE', 'TRIMESTRIELLE') NOT NULL,
    politique_retribution ENUM('PART_EQUITABLE', 'PONDEREE_PAR_COTISATION') NOT NULL,
    duree_cycle_retribution INT NOT NULL,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table `utilisateurs`
-- --------------------------------------------------------
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prenom VARCHAR(50) NOT NULL,
    nom VARCHAR(50) NOT NULL,
    telephone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL, -- pour authentification future
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Table `adhesions`
-- --------------------------------------------------------
CREATE TABLE adhesions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    groupe_id INT NOT NULL,
    role ENUM('SUPER_ADMIN', 'GERANT', 'MEMBRE') DEFAULT 'MEMBRE',
    statut ENUM('ACTIF', 'SUSPENDU', 'SORTANT') DEFAULT 'ACTIF',
    date_adhesion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_sortie TIMESTAMP NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membre_groupe (utilisateur_id, groupe_id)
);

-- --------------------------------------------------------
-- Table `cotisations` (hérite de Transaction)
-- --------------------------------------------------------
CREATE TABLE cotisations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    adhesion_id INT NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    description VARCHAR(255),
    statut ENUM('EN_ATTENTE', 'EFFECTUEE', 'ECHOUE') DEFAULT 'EFFECTUEE',
    enregistre_par INT NOT NULL,
    moyen_paiement ENUM('ESPECES', 'MTN', 'ORANGE', 'BANQUE') NOT NULL,
    cycle_cotisation VARCHAR(50) NOT NULL, -- ex: "Janvier 2026"
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (adhesion_id) REFERENCES adhesions(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table `retributions` (hérite de Transaction)
-- --------------------------------------------------------
CREATE TABLE retributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    adhesion_id INT NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    description VARCHAR(255),
    statut ENUM('EN_ATTENTE', 'EFFECTUEE', 'ECHOUE') DEFAULT 'EN_ATTENTE',
    enregistre_par INT NOT NULL,
    date_echeance DATE NOT NULL,
    -- On peut stocker les IDs des cotisations référencées dans une table séparée si besoin, mais pour simplifier on met un champ JSON
    ids_cotisations_reference JSON NULL,
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (adhesion_id) REFERENCES adhesions(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table `frais` (hérite de Transaction)
-- --------------------------------------------------------
CREATE TABLE frais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    adhesion_id INT NULL, -- NULL si frais général
    montant DECIMAL(15,2) NOT NULL,
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    description VARCHAR(255),
    statut ENUM('EN_ATTENTE', 'EFFECTUEE', 'ECHOUE') DEFAULT 'EFFECTUEE',
    enregistre_par INT NOT NULL,
    categorie VARCHAR(50) NOT NULL, -- FRAIS_GESTION, FRAIS_SYSTEME, etc.
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (adhesion_id) REFERENCES adhesions(id) ON DELETE SET NULL
);

-- --------------------------------------------------------
-- Table `notifications`
-- --------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    type ENUM('RAPPEL_PAIEMENT', 'ALERTE_IMPAYE', 'RETRIBUTION_DISPONIBLE') NOT NULL,
    canal ENUM('SMS', 'EMAIL', 'IN_APP') NOT NULL,
    message TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_lecture TIMESTAMP NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table `journal_audit`
-- --------------------------------------------------------
CREATE TABLE journal_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    donnees JSON NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Insertion de données de test
-- --------------------------------------------------------
INSERT INTO organisations (nom, adresse) VALUES
('Association des Commerçants de Bujumbura', 'Avenue de la Plage, Bujumbura');

INSERT INTO groupes (organisation_id, nom) VALUES
(1, 'Groupe Épargne Muco');

INSERT INTO parametres_groupe (groupe_id, montant_cotisation, frequence_cotisation, politique_retribution, duree_cycle_retribution)
VALUES (1, 10000.00, 'MENSUELLE', 'PART_EQUITABLE', 30);

INSERT INTO utilisateurs (prenom, nom, telephone, email, mot_de_passe) VALUES
('Jean', 'Ndayishimiye', '77000001', 'jean@example.com', 'password123'),
('Marie', 'Habimana', '77000002', 'marie@example.com', 'password123');

INSERT INTO adhesions (utilisateur_id, groupe_id, role, statut) VALUES
(1, 1, 'GERANT', 'ACTIF'),
(2, 1, 'MEMBRE', 'ACTIF');

INSERT INTO cotisations (groupe_id, adhesion_id, montant, description, statut, enregistre_par, moyen_paiement, cycle_cotisation)
VALUES
(1, 1, 10000.00, 'Cotisation Janvier 2026', 'EFFECTUEE', 1, 'ESPECES', 'Janvier 2026'),
(1, 2, 10000.00, 'Cotisation Janvier 2026', 'EFFECTUEE', 1, 'MTN', 'Janvier 2026');

