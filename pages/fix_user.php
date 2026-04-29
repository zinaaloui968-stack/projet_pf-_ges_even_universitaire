<?php
// fix_user.php - Corriger les utilisateurs
$host = 'localhost';
$dbname = 'gestion_evenements';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Réparation de la base de données</h1>";
    
    // Supprimer les contraintes de clés étrangères
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Supprimer les tables problématiques
    $pdo->exec("DROP TABLE IF EXISTS inscriptions");
    $pdo->exec("DROP TABLE IF EXISTS liste_attente");
    
    echo "<p style='color:orange'>✓ Anciennes tables supprimées</p>";
    
    // Recréer les tables sans contraintes
    $pdo->exec("CREATE TABLE inscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        statut ENUM('inscrit', 'liste_attente', 'annule') DEFAULT 'inscrit',
        UNIQUE KEY unique_inscription (utilisateur_id, evenement_id)
    )");
    
    $pdo->exec("CREATE TABLE liste_attente (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_attente (utilisateur_id, evenement_id)
    )");
    
    echo "<p style='color:green'>✓ Nouvelles tables créées sans contraintes</p>";
    
    // Vérifier les utilisateurs
    echo "<h2>Utilisateurs disponibles :</h2>";
    $stmt = $pdo->query("SELECT id, nom, email, role FROM utilisateurs");
    $users = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th></tr>";
    foreach($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['nom'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Ajouter un participant de test si nécessaire
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'participant'");
    $count = $stmt->fetchColumn();
    
    if($count == 0) {
        $pass = password_hash('test123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role, actif) VALUES 
            ('Test Participant', 'test@unievents.com', 'TEST001', '$pass', 'participant', 1)");
        echo "<p style='color:green'>✓ Participant de test ajouté (test@unievents.com / test123)</p>";
    }
    
    // Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<hr>";
    echo "<h3 style='color:green'>✅ Réparation terminée avec succès !</h3>";
    echo "<p><a href='pages/login.php' style='background:#10b981; color:white; padding:10px 20px; text-decoration:none; border-radius:8px;'>Aller à la page de connexion</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color:red'>Erreur : " . $e->getMessage() . "</p>";
}
?>