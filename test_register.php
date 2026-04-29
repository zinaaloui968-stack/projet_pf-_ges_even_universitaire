<?php
// test_register.php - Tester l'ajout direct dans la BDD
require_once 'config.php';

echo "<h1>Test d'ajout utilisateur</h1>";

// Ajouter un utilisateur directement
$nom = "Utilisateur Test";
$email = "test_".time()."@test.com";
$password = password_hash("123456", PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (nom, email, mot_de_passe, role, date_inscription, actif) 
        VALUES (?, ?, ?, 'participant', NOW(), 1)
    ");
    
    if($stmt->execute([$nom, $email, $password])) {
        echo "<p style='color:green'>✅ Utilisateur ajouté avec succès !</p>";
        echo "<p>Email: $email</p>";
        echo "<p>Mot de passe: 123456</p>";
    } else {
        echo "<p style='color:red'>❌ Erreur lors de l'insertion</p>";
    }
} catch(PDOException $e) {
    echo "<p style='color:red'>❌ Erreur: " . $e->getMessage() . "</p>";
}

// Afficher tous les utilisateurs
echo "<h2>Liste des utilisateurs dans la BDD :</h2>";
$stmt = $pdo->query("SELECT id, nom, email, role, date_inscription FROM utilisateurs ORDER BY id DESC");
$users = $stmt->fetchAll();

if(count($users) > 0) {
    echo "<table border='1' cellpadding='8'>";
    echo "<td><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Date</th></tr>";
    foreach($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['nom'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "<td>" . $user['date_inscription'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:orange'>Aucun utilisateur trouvé dans la BDD</p>";
}

echo "<hr>";
echo "<p><a href='pages/register.php'>Aller à la page d'inscription</a></p>";
echo "<p><a href='pages/login.php'>Aller à la page de connexion</a></p>";
?>