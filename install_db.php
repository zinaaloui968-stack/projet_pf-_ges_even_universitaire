<?php
// install_db.php - Script d'installation de la base de données
require_once 'config.php';

echo "<h1>Installation de la base de données UniEvents</h1>";

try {
    // Supprimer les tables existantes (dans l'ordre inverse des dépendances)
    echo "<p>Suppression des anciennes tables...</p>";
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $tables = ['notifications', 'liste_attente', 'inscriptions', 'evenements', 'utilisateurs'];
    foreach($tables as $table) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS $table");
            echo "<p style='color:orange'>✓ Table $table supprimée</p>";
        } catch(PDOException $e) {
            echo "<p style='color:red'>✗ Erreur suppression $table : " . $e->getMessage() . "</p>";
        }
    }
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Créer la table utilisateurs
    echo "<p>Création de la table utilisateurs...</p>";
    $sql = "CREATE TABLE utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        matricule VARCHAR(50) UNIQUE,
        mot_de_passe VARCHAR(255) NOT NULL,
        role ENUM('admin', 'organisateur', 'participant') DEFAULT 'participant',
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        reset_token VARCHAR(255) NULL,
        reset_token_expiry DATETIME NULL,
        actif BOOLEAN DEFAULT TRUE
    )";
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ Table utilisateurs créée</p>";
    
    // Créer la table evenements
    echo "<p>Création de la table evenements...</p>";
    $sql = "CREATE TABLE evenements (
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
    )";
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ Table evenements créée</p>";
    
    // Créer la table inscriptions
    echo "<p>Création de la table inscriptions...</p>";
    $sql = "CREATE TABLE inscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        statut ENUM('inscrit', 'liste_attente', 'annule') DEFAULT 'inscrit',
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
        UNIQUE KEY unique_inscription (utilisateur_id, evenement_id)
    )";
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ Table inscriptions créée</p>";
    
    // Créer la table liste_attente
    echo "<p>Création de la table liste_attente...</p>";
    $sql = "CREATE TABLE liste_attente (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
        UNIQUE KEY unique_attente (utilisateur_id, evenement_id)
    )";
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ Table liste_attente créée</p>";
    
    // Créer la table notifications
    echo "<p>Création de la table notifications...</p>";
    $sql = "CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        titre VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        est_lue BOOLEAN DEFAULT FALSE,
        date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ Table notifications créée</p>";
    
    // Insérer les utilisateurs
    echo "<p>Insertion des utilisateurs...</p>";
    
    // Admin (password: admin123)
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role, actif) VALUES 
    ('Administrateur', 'admin@unievents.com', 'ADMIN001', '$admin_pass', 'admin', 1)";
    $pdo->exec($sql);
    
    // Organisateur (password: test123)
    $org_pass = password_hash('test123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role, actif) VALUES 
    ('Jean Dupont', 'jean.dupont@unievents.com', 'ORG001', '$org_pass', 'organisateur', 1)";
    $pdo->exec($sql);
    
    // Participant (password: test123)
    $part_pass = password_hash('test123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role, actif) VALUES 
    ('Marie Martin', 'marie.martin@unievents.com', 'ETU001', '$part_pass', 'participant', 1)";
    $pdo->exec($sql);
    
    echo "<p style='color:green'>✓ 3 utilisateurs insérés</p>";
    
    // Insérer les événements
    echo "<p>Insertion des événements...</p>";
    
    $sql = "INSERT INTO evenements (titre, description, date_evenement, lieu, categorie, places_max, places_restantes, statut, organisateur_id) VALUES 
    ('Conférence sur l''Intelligence Artificielle', 
    'Une conférence passionnante sur les avancées récentes en IA', 
    DATE_ADD(NOW(), INTERVAL 7 DAY), 
    'Amphithéâtre A', 
    'Conférence', 
    100, 100, 'publie', 2),
    
    ('Atelier de Développement Web', 
    'Apprenez à créer des sites web modernes', 
    DATE_ADD(NOW(), INTERVAL 14 DAY), 
    'Salle 201', 
    'Atelier', 
    30, 30, 'publie', 2),
    
    ('Journée Portes Ouvertes', 
    'Découvrez notre université', 
    DATE_ADD(NOW(), INTERVAL 21 DAY), 
    'Campus Universitaire', 
    'Culturel', 
    500, 500, 'publie', 2)";
    
    $pdo->exec($sql);
    echo "<p style='color:green'>✓ 3 événements insérés</p>";
    
    // Vérification finale
    echo "<hr>";
    echo "<h2>Vérification finale</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM utilisateurs");
    $users = $stmt->fetch();
    echo "<p>👥 Utilisateurs : " . $users['count'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM evenements");
    $events = $stmt->fetch();
    echo "<p>📅 Événements : " . $events['count'] . "</p>";
    
    echo "<hr>";
    echo "<h3 style='color:green'>✅ Installation terminée avec succès !</h3>";
    echo "<p><a href='pages/evenements.php'>Aller à la page des événements →</a></p>";
    echo "<p><a href='pages/login.php'>Aller à la page de connexion →</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color:red'>Erreur : " . $e->getMessage() . "</p>";
    echo "<p>Vérifiez que la base de données 'gestion_evenements' existe.</p>";
    echo "<p><a href='create_database.php'>Cliquez ici pour créer la base de données d'abord →</a></p>";
}
?>