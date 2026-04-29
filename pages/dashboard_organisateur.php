<?php
require_once '../config.php';
requireLogin();
if($_SESSION['role'] != 'organisateur') header('Location: ../index.php');
?>
<!DOCTYPE html>
<html>
<head><title>Dashboard Organisateur</title></head>
<body>
    <h1>Dashboard Organisateur</h1>
    <p>Bienvenue <?php echo $_SESSION['nom']; ?></p>
    <a href="../index.php">Accueil</a>
    <a href="../logout.php">Déconnexion</a>
</body>
</html>