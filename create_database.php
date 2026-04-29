<?php
// create_database.php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connexion sans sélectionner de base de données
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Créer la base de données
    $sql = "CREATE DATABASE IF NOT EXISTS gestion_evenements 
            CHARACTER SET utf8mb4 
            COLLATE utf8mb4_unicode_ci";
    $pdo->exec($sql);
    
    echo "<h1 style='color:green'>✅ Base de données 'gestion_evenements' créée avec succès !</h1>";
    echo "<p><a href='install_db.php'>Cliquez ici pour installer les tables →</a></p>";
    
} catch(PDOException $e) {
    echo "<h1 style='color:red'>Erreur : " . $e->getMessage() . "</h1>";
}
?>