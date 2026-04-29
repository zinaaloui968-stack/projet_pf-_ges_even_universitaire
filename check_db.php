<?php
// check_db.php
require_once 'config.php';

echo "<h1>Diagnostic de la base de données</h1>";

try {
    // Vérifier la connexion
    echo "<h2>1. Connexion à la BDD</h2>";
    echo "<p style='color:green'>✓ Connecté à la base : " . $dbname . "</p>";
    
    // Lister toutes les tables
    echo "<h2>2. Tables existantes</h2>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if(count($tables) > 0) {
        echo "<ul>";
        foreach($tables as $table) {
            echo "<li>📋 $table</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:red'>✗ Aucune table trouvée dans la base de données !</p>";
    }
    
    // Vérifier spécifiquement la table evenements
    echo "<h2>3. Vérification de la table 'evenements'</h2>";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM evenements");
        $result = $stmt->fetch();
        echo "<p style='color:green'>✓ Table 'evenements' existe avec " . $result['count'] . " enregistrements</p>";
    } catch(PDOException $e) {
        echo "<p style='color:red'>✗ Table 'evenements' n'existe pas ou est inaccessible</p>";
        echo "<p>Erreur : " . $e->getMessage() . "</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color:red'>Erreur de connexion : " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='install_db.php'>Cliquez ici pour installer la base de données →</a></p>";
?>
