<?php
require_once '../config.php';
requireLogin();

$event_id = $_GET['id'] ?? 0;

// Vérifier si l'utilisateur a le droit de modifier cet événement
$stmt = $pdo->prepare("SELECT * FROM evenements WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if(!$event) {
    header('Location: dashboard_organisateur.php');
    exit();
}

if(!hasRole('admin') && $_SESSION['user_id'] != $event['organisateur_id']) {
    redirectByRole();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_evenement = $_POST['date_evenement'] ?? '';
    $lieu = trim($_POST['lieu'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $places_max = intval($_POST['places_max'] ?? 100);
    
    if(empty($titre) || empty($date_evenement) || empty($lieu)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        $places_restantes_diff = $places_max - $event['places_max'];
        $new_places_restantes = $event['places_restantes'] + $places_restantes_diff;
        
        $stmt = $pdo->prepare("
            UPDATE evenements 
            SET titre = ?, description = ?, date_evenement = ?, lieu = ?, categorie = ?, 
                places_max = ?, places_restantes = ?, date_modification = NOW()
            WHERE id = ?
        ");
        
        if($stmt->execute([$titre, $description, $date_evenement, $lieu, $categorie, $places_max, $new_places_restantes, $event_id])) {
            $success = 'Événement modifié avec succès !';
            
            // Recharger les données
            $stmt = $pdo->prepare("SELECT * FROM evenements WHERE id = ?");
            $stmt->execute([$event_id]);
            $event = $stmt->fetch();
            
            // Notifier les participants des changements
            $stmt = $pdo->prepare("
                SELECT DISTINCT utilisateur_id FROM inscriptions WHERE evenement_id = ? AND statut = 'inscrit'
            ");
            $stmt->execute([$event_id]);
            $participants = $stmt->fetchAll();
            
            $notifStmt = $pdo->prepare("INSERT INTO notifications (utilisateur_id, titre, message, type) VALUES (?, ?, ?, ?)");
            foreach($participants as $participant) {
                $notifStmt->execute([
                    $participant['utilisateur_id'],
                    'Événement modifié',
                    "L'événement \"$titre\" a été modifié. Vérifiez les nouvelles informations.",
                    'modification'
                ]);
            }
        } else {
            $error = 'Une erreur est survenue.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'événement - UniEvents</title>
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
                    <li><span class="user-greeting">👋 <?php echo htmlspecialchars($_SESSION['nom']); ?></span></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="form-container">
                <h2>✏️ Modifier l'événement</h2>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="event-form">
                    <div class="form-group">
                        <label for="titre">Titre de l'événement *</label>
                        <input type="text" id="titre" name="titre" required value="<?php echo htmlspecialchars($event['titre']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($event['description']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_evenement">Date et heure *</label>
                            <input type="datetime-local" id="date_evenement" name="date_evenement" required 
                                   value="<?php echo date('Y-m-d\TH:i', strtotime($event['date_evenement'])); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="lieu">Lieu *</label>
                            <input type="text" id="lieu" name="lieu" required value="<?php echo htmlspecialchars($event['lieu']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categorie">Catégorie</label>
                            <select id="categorie" name="categorie">
                                <option value="">Sélectionner une catégorie</option>
                                <option value="Conférence" <?php echo $event['categorie'] === 'Conférence' ? 'selected' : ''; ?>>Conférence</option>
                                <option value="Séminaire" <?php echo $event['categorie'] === 'Séminaire' ? 'selected' : ''; ?>>Séminaire</option>
                                <option value="Atelier" <?php echo $event['categorie'] === 'Atelier' ? 'selected' : ''; ?>>Atelier</option>
                                <option value="Culturel" <?php echo $event['categorie'] === 'Culturel' ? 'selected' : ''; ?>>Culturel</option>
                                <option value="Sportif" <?php echo $event['categorie'] === 'Sportif' ? 'selected' : ''; ?>>Sportif</option>
                                <option value="Autre" <?php echo $event['categorie'] === 'Autre' ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="places_max">Nombre de places maximum</label>
                            <input type="number" id="places_max" name="places_max" value="<?php echo $event['places_max']; ?>" min="1">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Statut actuel :</label>
                        <span class="status-badge status-<?php echo $event['statut']; ?>">
                            <?php 
                                $statuts = ['brouillon' => 'Brouillon', 'en_attente' => 'En attente', 
                                           'publie' => 'Publié', 'rejete' => 'Rejeté', 'annule' => 'Annulé'];
                                echo $statuts[$event['statut']];
                            ?>
                        </span>
                    </div>
                    
                    <button type="submit" class="btn-submit">Enregistrer les modifications</button>
                    <a href="dashboard_organisateur.php" class="btn-secondary">Annuler</a>
                </form>
            </div>
        </div>
    </main>
</body>
</html>