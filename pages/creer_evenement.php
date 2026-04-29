<?php
require_once '../config.php';
requireLogin();

if(!hasRole('organisateur') && !hasRole('admin')) {
    header('Location: dashboard_' . $_SESSION['role'] . '.php');
    exit();
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_evenement = $_POST['date_evenement'] ?? '';
    $lieu = trim($_POST['lieu'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $places_max = intval($_POST['places_max'] ?? 100);
    
    if(empty($titre) || empty($date_evenement) || empty($lieu)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif(strtotime($date_evenement) <= time()) {
        $error = 'La date de l\'événement doit être dans le futur.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO evenements (titre, description, date_evenement, lieu, categorie, places_max, places_restantes, statut, organisateur_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?)
        ");
        
        if($stmt->execute([$titre, $description, $date_evenement, $lieu, $categorie, $places_max, $places_max, $_SESSION['user_id']])) {
            $success = 'Événement créé avec succès ! En attente de validation par un administrateur.';
            
            // Notifier les administrateurs
            $adminStmt = $pdo->query("SELECT id FROM utilisateurs WHERE role = 'admin'");
            $admins = $adminStmt->fetchAll();
            
            $notifStmt = $pdo->prepare("INSERT INTO notifications (utilisateur_id, titre, message, type) VALUES (?, ?, ?, ?)");
            foreach($admins as $admin) {
                $notifStmt->execute([
                    $admin['id'],
                    'Nouvel événement en attente',
                    "Un nouvel événement \"$titre\" a été créé et attend votre validation.",
                    'validation'
                ]);
            }
        } else {
            $error = 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un événement - UniEvents</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="logo">
                    <h1>📅 UniEvents</h1>
                </div>
                <ul class="nav-links">
                    <li><a href="../index.php">Accueil</a></li>
                    <li><a href="evenements.php">Événements</a></li>
                    <li><a href="dashboard_organisateur.php">Dashboard</a></li>
                    <li><a href="creer_evenement.php" class="active">Créer un événement</a></li>
                    <li><span class="user-greeting">👋 <?php echo htmlspecialchars($_SESSION['nom']); ?></span></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="form-container">
                <h2>📝 Créer un événement</h2>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="event-form">
                    <div class="form-group">
                        <label for="titre">Titre de l'événement *</label>
                        <input type="text" id="titre" name="titre" required placeholder="Ex: Conférence sur l'IA">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="5" placeholder="Décrivez votre événement..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_evenement">Date et heure *</label>
                            <input type="datetime-local" id="date_evenement" name="date_evenement" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="lieu">Lieu *</label>
                            <input type="text" id="lieu" name="lieu" required placeholder="Ex: Amphithéâtre A">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categorie">Catégorie</label>
                            <select id="categorie" name="categorie">
                                <option value="">Sélectionner une catégorie</option>
                                <option value="Conférence">Conférence</option>
                                <option value="Séminaire">Séminaire</option>
                                <option value="Atelier">Atelier</option>
                                <option value="Culturel">Culturel</option>
                                <option value="Sportif">Sportif</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="places_max">Nombre de places maximum</label>
                            <input type="number" id="places_max" name="places_max" value="100" min="1">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Créer l'événement</button>
                </form>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Gestion des événements universitaires</p>
        </div>
    </footer>
</body>
</html>