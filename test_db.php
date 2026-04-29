<?php
// test_db.php - Tester la connexion à la base de données

require_once 'config.php';

echo "<h1>Test de connexion à la base de données</h1>";

try {
    // Tester la connexion
    $stmt = $pdo->query("SELECT VERSION() as version");
    $version = $stmt->fetch();
    echo "<p style='color:green'>✓ Connexion réussie !</p>";
    echo "<p>Version MySQL : " . $version['version'] . "</p>";
    
    // Tester le nombre d'utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM utilisateurs");
    $count = $stmt->fetch();
    echo "<p>Nombre d'utilisateurs : " . $count['count'] . "</p>";
    
    // Tester le nombre d'événements
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM evenements");
    $count = $stmt->fetch();
    echo "<p>Nombre d'événements : " . $count['count'] . "</p>";
    
    echo "<hr>";
    echo "<h2>Liste des utilisateurs :</h2>";
    
    $stmt = $pdo->query("SELECT id, nom, email, role FROM utilisateurs");
    $users = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th></tr>";
    foreach($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['nom']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch(PDOException $e) {
    echo "<p style='color:red'>✗ Erreur : " . $e->getMessage() . "</p>";
}
?>