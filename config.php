<?php
// config.php - À la racine du projet (ges_even_universitaire/)
// NE PAS inclure d'autre fichier ici !

session_start();

// Configuration BDD
$host = 'localhost';
$dbname = 'gestion_evenements';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Configuration des URLs
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host_url = $_SERVER['HTTP_HOST'];
$uri = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

// Supprimer les doublons de chemin
if(strpos($uri, '/ges_even_universitaire') !== false) {
    $uri = '/ges_even_universitaire';
}

define('BASE_URL', $protocol . '://' . $host_url . $uri . '/');
define('BASE_PATH', dirname(__FILE__));

// Fonctions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'pages/login.php');
        exit();
    }
}

function redirectByRole() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'pages/login.php');
        exit();
    }
    
    switch($_SESSION['role']) {
        case 'admin':
            header('Location: ' . BASE_URL . 'pages/dashboard_admin.php');
            break;
        case 'organisateur':
            header('Location: ' . BASE_URL . 'pages/dashboard_organisateur.php');
            break;
        case 'participant':
            header('Location: ' . BASE_URL . 'pages/dashboard_participant.php');
            break;
        default:
            header('Location: ' . BASE_URL . 'pages/login.php');
    }
    exit();
}
?>