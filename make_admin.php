<?php
// make_admin.php - Donner les droits admin à un utilisateur
require_once 'config.php';

echo "<h1>Gestion des droits administrateur</h1>";

// Vérifier si un admin existe déjà
$stmt = $pdo->query("SELECT id, nom, email FROM utilisateurs WHERE role = 'admin'");
$existing_admin = $stmt->fetch();

if($existing_admin) {
    echo "<p style='color:orange'>⚠️ Un administrateur existe déjà :</p>";
    echo "<ul>";
    echo "<li>ID: {$existing_admin['id']}</li>";
    echo "<li>Nom: {$existing_admin['nom']}</li>";
    echo "<li>Email: {$existing_admin['email']}</li>";
    echo "</ul>";
}

// Liste des utilisateurs non-admins
echo "<h2>Donner les droits admin à un utilisateur :</h2>";
$stmt = $pdo->query("SELECT id, nom, email FROM utilisateurs WHERE role != 'admin'");
$users = $stmt->fetchAll();

if(count($users) > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Action</th></tr>";
    foreach($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>" . htmlspecialchars($user['nom']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td><a href='?make_admin={$user['id']}' style='background:#667eea; color:white; padding:5px 10px; text-decoration:none; border-radius:5px;'>👑 Rendre Admin</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Aucun utilisateur non-admin disponible.</p>";
}

// Traitement pour rendre admin
if(isset($_GET['make_admin'])) {
    $user_id = intval($_GET['make_admin']);
    $stmt = $pdo->prepare("UPDATE utilisateurs SET role = 'admin' WHERE id = ?");
    $stmt->execute([$user_id]);
    echo "<p style='color:green; margin-top:20px;'>✅ Utilisateur ID $user_id est maintenant administrateur !</p>";
    echo "<p><a href='pages/login.php'>Aller à la page de connexion</a></p>";
}

echo "<hr>";
echo "<p><a href='pages/dashboard_admin.php'>Aller au dashboard admin →</a></p>";
?>