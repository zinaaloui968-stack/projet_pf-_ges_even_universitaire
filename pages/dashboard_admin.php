<?php
// pages/dashboard_admin.php - Dashboard Administrateur complet
require_once '../config.php';

// Vérifier que l'utilisateur est bien admin
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$message = '';
$error = '';

// Traitement de l'ajout d'événement
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if($_POST['action'] === 'add_event') {
        $titre = trim($_POST['titre'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date_evenement = $_POST['date_evenement'] ?? '';
        $lieu = trim($_POST['lieu'] ?? '');
        $categorie = trim($_POST['categorie'] ?? '');
        $places_max = intval($_POST['places_max'] ?? 100);
        
        if(empty($titre) || empty($date_evenement) || empty($lieu)) {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO evenements (titre, description, date_evenement, lieu, categorie, places_max, places_restantes, statut, organisateur_id, date_creation) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'publie', ?, NOW())
            ");
            
            if($stmt->execute([$titre, $description, $date_evenement, $lieu, $categorie, $places_max, $places_max, $_SESSION['user_id']])) {
                $message = "Événement ajouté avec succès !";
            } else {
                $error = "Erreur lors de l'ajout.";
            }
        }
    }
    
    // Supprimer un événement
    if($_POST['action'] === 'delete_event') {
        $event_id = intval($_POST['event_id']);
        $stmt = $pdo->prepare("DELETE FROM evenements WHERE id = ?");
        $stmt->execute([$event_id]);
        $message = "Événement supprimé.";
    }
}

// Récupérer les statistiques
$stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs");
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM evenements");
$total_events = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM inscriptions");
$total_inscriptions = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM evenements WHERE statut = 'en_attente'");
$pending_events = $stmt->fetch()['total'];

// Récupérer tous les événements
$stmt = $pdo->query("
    SELECT e.*, u.nom as organisateur_nom 
    FROM evenements e
    LEFT JOIN utilisateurs u ON e.organisateur_id = u.id
    ORDER BY e.date_creation DESC
");
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - UniEvents</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
        
        .navbar {
            background: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .navbar .container { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; color: #667eea; }
        .nav-links { display: flex; gap: 20px; list-style: none; align-items: center; }
        .nav-links a { text-decoration: none; color: #333; transition: color 0.3s; }
        .nav-links a:hover { color: #667eea; }
        .btn-logout { background: #ef4444; color: white !important; padding: 8px 16px; border-radius: 8px; }
        
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin: 30px 0;
            text-align: center;
        }
        .dashboard-header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 48px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; margin-top: 10px; }
        
        .section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .section h3 {
            margin-bottom: 20px;
            color: #333;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
            display: inline-block;
        }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-submit:hover { transform: translateY(-2px); }
        
        .btn-delete {
            background: #ef4444;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-delete:hover { background: #dc2626; }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        .status-publie { color: #10b981; }
        .status-en_attente { color: #f59e0b; }
        
        .btn-small {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            margin-right: 5px;
        }
        
        footer {
            background: #333;
            color: #999;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .navbar .container { flex-direction: column; gap: 15px; }
            .form-row { grid-template-columns: 1fr; }
            table { font-size: 12px; }
            th, td { padding: 8px; }
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="logo">📅 UniEvents - Admin</div>
                <ul class="nav-links">
                    <li><a href="../index.php">Accueil</a></li>
                    <li><a href="evenements.php">Événements</a></li>
                    <li><a href="dashboard_admin.php" style="color:#667eea;">Dashboard</a></li>
                    <li><a href="gestion_utilisateurs.php">Gestion users</a></li>
                    <li>👑 <?php echo htmlspecialchars($_SESSION['nom']); ?></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div class="dashboard-header">
            <h1>👑 Bonjour, <?php echo htmlspecialchars($_SESSION['nom']); ?> !</h1>
            <p>Bienvenue sur votre espace administrateur</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Utilisateurs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_events; ?></div>
                <div class="stat-label">Événements</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_inscriptions; ?></div>
                <div class="stat-label">Inscriptions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_events; ?></div>
                <div class="stat-label">En attente</div>
            </div>
        </div>

        <!-- Formulaire d'ajout d'événement -->
        <div class="section">
            <h3>➕ Ajouter un événement</h3>
            
            <?php if($message): ?>
                <div class="alert-success">✅ <?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_event">
                
                <div class="form-group">
                    <label for="titre">Titre de l'événement *</label>
                    <input type="text" id="titre" name="titre" required placeholder="Ex: Conférence sur l'IA">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Décrivez votre événement..."></textarea>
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
                            <option value="">Sélectionner</option>
                            <option value="Conférence">Conférence</option>
                            <option value="Séminaire">Séminaire</option>
                            <option value="Atelier">Atelier</option>
                            <option value="Culturel">Culturel</option>
                            <option value="Sportif">Sportif</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="places_max">Nombre de places</label>
                        <input type="number" id="places_max" name="places_max" value="100" min="1">
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">➕ Créer l'événement</button>
            </form>
        </div>

        <!-- Liste des événements -->
        <div class="section">
            <h3>📋 Tous les événements</h3>
            
            <?php if(count($events) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titre</th>
                            <th>Date</th>
                            <th>Lieu</th>
                            <th>Places</th>
                            <th>Statut</th>
                            <th>Créé par</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($events as $event): ?>
                            <tr>
                                <td><?php echo $event['id']; ?></td>
                                <td><?php echo htmlspecialchars($event['titre']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($event['date_evenement'])); ?></td>
                                <td><?php echo htmlspecialchars($event['lieu']); ?></td>
                                <td><?php echo $event['places_restantes']; ?>/<?php echo $event['places_max']; ?></td>
                                <td class="status-<?php echo $event['statut']; ?>"><?php echo $event['statut']; ?></td>
                                <td><?php echo htmlspecialchars($event['organisateur_nom'] ?? 'Admin'); ?></td>
                                <td>
                                    <a href="evenement_detail.php?id=<?php echo $event['id']; ?>" class="btn-small">Voir</a>
                                    <a href="modifier_evenement.php?id=<?php echo $event['id']; ?>" class="btn-small">Modifier</a>
                                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('Supprimer cet événement ?')">
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        <button type="submit" class="btn-delete">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun événement pour le moment.</p>
            <?php endif; ?>
        </div>
        
        <div class="section" style="text-align: center;">
            <a href="gestion_utilisateurs.php" style="background: #10b981; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; margin: 0 10px;">
                👥 Gérer les utilisateurs
            </a>
            <a href="evenements.php" style="background: #667eea; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none;">
                📅 Voir tous les événements
            </a>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Tous droits réservés</p>
        </div>
    </footer>
</body>
</html>