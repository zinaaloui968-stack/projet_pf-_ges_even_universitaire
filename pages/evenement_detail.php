<?php
// pages/evenement_detail.php - Version finale sans contraintes
require_once '../config.php';

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($event_id <= 0) {
    header('Location: evenements.php');
    exit();
}

// Récupérer l'événement
$stmt = $pdo->prepare("
    SELECT e.*, u.nom as organisateur_nom 
    FROM evenements e
    LEFT JOIN utilisateurs u ON e.organisateur_id = u.id
    WHERE e.id = ? AND e.statut = 'publie'
");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if(!$event) {
    header('Location: evenements.php');
    exit();
}

$message = '';
$error = '';

// Traitement de l'inscription
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'];
    
    if($action == 'inscrire') {
        // Vérifier si déjà inscrit
        $check = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE utilisateur_id = ? AND evenement_id = ?");
        $check->execute([$user_id, $event_id]);
        $deja_inscrit = $check->fetchColumn();
        
        if($deja_inscrit == 0) {
            if($event['places_restantes'] > 0) {
                // Inscription directe
                $insert = $pdo->prepare("INSERT INTO inscriptions (utilisateur_id, evenement_id, statut) VALUES (?, ?, 'inscrit')");
                $insert->execute([$user_id, $event_id]);
                
                // Diminuer les places
                $update = $pdo->prepare("UPDATE evenements SET places_restantes = places_restantes - 1 WHERE id = ?");
                $update->execute([$event_id]);
                
                $message = "✅ Inscription réussie !";
                $event['places_restantes']--;
            } else {
                // Liste d'attente
                $insert = $pdo->prepare("INSERT INTO inscriptions (utilisateur_id, evenement_id, statut) VALUES (?, ?, 'liste_attente')");
                $insert->execute([$user_id, $event_id]);
                
                $message = "⏳ Événement complet - Vous êtes en liste d'attente";
            }
        } else {
            $error = "Vous êtes déjà inscrit à cet événement";
        }
    }
    
    if($action == 'desinscrire') {
        $delete = $pdo->prepare("DELETE FROM inscriptions WHERE utilisateur_id = ? AND evenement_id = ?");
        $delete->execute([$user_id, $event_id]);
        
        $update = $pdo->prepare("UPDATE evenements SET places_restantes = places_restantes + 1 WHERE id = ?");
        $update->execute([$event_id]);
        
        $message = "✅ Désinscription réussie";
        $event['places_restantes']++;
    }
}

// Vérifier le statut actuel
$is_registered = false;
if(isset($_SESSION['user_id'])) {
    $check = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE utilisateur_id = ? AND evenement_id = ? AND statut = 'inscrit'");
    $check->execute([$_SESSION['user_id'], $event_id]);
    $is_registered = $check->fetchColumn() > 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['titre']); ?> - UniEvents</title>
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
        .container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        .navbar .container { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; color: #667eea; }
        .nav-links { display: flex; gap: 20px; list-style: none; align-items: center; }
        .nav-links a { text-decoration: none; color: #333; }
        .btn-logout { background: #ef4444; color: white !important; padding: 8px 16px; border-radius: 8px; }
        
        .event-card {
            background: white;
            border-radius: 15px;
            margin: 30px 0;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .event-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
        }
        .event-header h1 { font-size: 28px; margin-bottom: 10px; }
        .event-category { display: inline-block; background: rgba(255,255,255,0.2); padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        
        .event-info { padding: 25px; border-bottom: 1px solid #eee; }
        .info-item { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; color: #555; }
        .info-icon { font-size: 20px; }
        
        .event-description { padding: 25px; border-bottom: 1px solid #eee; }
        .event-description h3 { margin-bottom: 15px; color: #333; }
        .event-description p { line-height: 1.6; color: #666; }
        
        .event-actions { padding: 30px; text-align: center; background: #f9fafb; }
        
        .btn-inscrire, .btn-desinscrire {
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn-inscrire { background: #10b981; color: white; }
        .btn-inscrire:hover { background: #059669; transform: translateY(-2px); }
        .btn-desinscrire { background: #ef4444; color: white; }
        .btn-desinscrire:hover { background: #dc2626; transform: translateY(-2px); }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            padding: 12px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .places { color: #667eea; font-weight: bold; }
        .btn-connecter {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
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
            .event-header h1 { font-size: 22px; }
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="logo">📅 UniEvents</div>
                <ul class="nav-links">
                    <li><a href="../index.php">Accueil</a></li>
                    <li><a href="evenements.php">Événements</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="dashboard_<?php echo $_SESSION['role']; ?>.php">Dashboard</a></li>
                        <li>👋 <?php echo $_SESSION['nom']; ?></li>
                        <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Connexion</a></li>
                        <li><a href="register.php">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <?php if($message): ?>
            <div class="alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="event-card">
            <div class="event-header">
                <h1><?php echo htmlspecialchars($event['titre']); ?></h1>
                <span class="event-category">📌 <?php echo htmlspecialchars($event['categorie'] ?? 'Non catégorisé'); ?></span>
            </div>
            
            <div class="event-info">
                <div class="info-item">
                    <span class="info-icon">📅</span>
                    <span><?php echo date('d/m/Y à H:i', strtotime($event['date_evenement'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-icon">📍</span>
                    <span><?php echo htmlspecialchars($event['lieu']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-icon">👤</span>
                    <span>Organisé par : <?php echo htmlspecialchars($event['organisateur_nom']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-icon">🎫</span>
                    <span><span class="places"><?php echo $event['places_restantes']; ?></span> places restantes sur <?php echo $event['places_max']; ?></span>
                </div>
            </div>
            
            <div class="event-description">
                <h3>📖 Description</h3>
                <p><?php echo nl2br(htmlspecialchars($event['description'] ?? 'Aucune description disponible.')); ?></p>
            </div>
            
            <div class="event-actions">
                <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'participant'): ?>
                    <?php if($is_registered): ?>
                        <form method="POST" onsubmit="return confirm('Voulez-vous vraiment vous désinscrire ?')">
                            <input type="hidden" name="action" value="desinscrire">
                            <button type="submit" class="btn-desinscrire">❌ Se désinscrire</button>
                        </form>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="inscrire">
                            <button type="submit" class="btn-inscrire">✅ S'inscrire à l'événement</button>
                        </form>
                    <?php endif; ?>
                <?php elseif(!isset($_SESSION['user_id'])): ?>
                    <p style="margin-bottom: 15px;">🔐 Connectez-vous pour vous inscrire</p>
                    <a href="login.php" class="btn-connecter">Se connecter</a>
                <?php else: ?>
                    <p style="color: #ef4444;">Seuls les participants peuvent s'inscrire.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Tous droits réservés</p>
        </div>
    </footer>
</body>
</html>