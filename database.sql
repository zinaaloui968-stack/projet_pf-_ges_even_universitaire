-- =====================================================
-- UNIEVENTS - BASE DE DONNÉES (VERSION SIMPLIFIÉE)
-- =====================================================

CREATE DATABASE IF NOT EXISTS gestion_evenements
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gestion_evenements;

-- TABLE: utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    matricule VARCHAR(50) UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin', 'organisateur', 'participant') DEFAULT 'participant',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    reset_token VARCHAR(255) NULL,
    reset_token_expiry DATETIME NULL,
    actif BOOLEAN DEFAULT TRUE,
    INDEX idx_email (email)
);

-- TABLE: evenements
CREATE TABLE evenements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    date_evenement DATETIME NOT NULL,
    lieu VARCHAR(200) NOT NULL,
    categorie VARCHAR(100),
    places_max INT DEFAULT 100,
    places_restantes INT DEFAULT 100,
    statut ENUM('brouillon', 'en_attente', 'publie', 'rejete', 'annule') DEFAULT 'brouillon',
    organisateur_id INT,
    commentaire_rejet TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,
    FOREIGN KEY (organisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- TABLE: inscriptions
CREATE TABLE inscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    evenement_id INT NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('inscrit', 'liste_attente', 'annule') DEFAULT 'inscrit',
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
    UNIQUE KEY unique_inscription (utilisateur_id, evenement_id)
);

-- TABLE: liste_attente
CREATE TABLE liste_attente (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    evenement_id INT NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attente (utilisateur_id, evenement_id)
);

-- TABLE: notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'info',
    est_lue BOOLEAN DEFAULT FALSE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Insérer le compte admin (mot de passe: admin123)
INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role) VALUES 
('Administrateur', 'admin@unievents.com', 'ADMIN001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insérer des données de test
INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role) VALUES 
('Jean Dupont', 'jean.dupont@unievents.com', 'ORG001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organisateur'),
('Marie Martin', 'marie.martin@unievents.com', 'ETU001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'participant');

-- Insérer des événements de test
INSERT INTO evenements (titre, description, date_evenement, lieu, categorie, places_max, places_restantes, statut, organisateur_id) VALUES 
('Conférence sur l\'IA', 'Découvrez les avancées de l\'intelligence artificielle', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Amphithéâtre A', 'Conférence', 100, 100, 'publie', 2),
('Atelier Web', 'Apprenez à créer des sites web', DATE_ADD(NOW(), INTERVAL 14 DAY), 'Salle 201', 'Atelier', 30, 30, 'publie', 2);