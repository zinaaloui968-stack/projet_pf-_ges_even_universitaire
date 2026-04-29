<?php
// fix_inscriptions.php - Supprimer définitivement les contraintes
$host = 'localhost';
$dbname = 'gestion_evenements';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Suppression des contraintes</h1>";
    
    // Désactiver les vérifications
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Supprimer les tables
    $pdo->exec("DROP TABLE IF EXISTS inscriptions");
    $pdo->exec("DROP TABLE IF EXISTS liste_attente");
    echo "<p style='color:orange'>✓ Anciennes tables supprimées</p>";
    
    // Recréer les tables SANS contraintes
    $pdo->exec("CREATE TABLE inscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
        statut VARCHAR(20) DEFAULT 'inscrit'
    )");
    
    $pdo->exec("CREATE TABLE liste_attente (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        evenement_id INT NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    echo "<p style='color:green'>✓ Nouvelles tables créées sans contraintes</p>";
    
    // Réactiver les vérifications
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<hr>";
    echo "<p style='color:green; font-size:18px;'>✅ Succès !</p>";
    echo "<p><a href='pages/evenements.php'>Aller aux événements</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color:red'>Erreur : " . $e->getMessage() . "</p>";
}
?>