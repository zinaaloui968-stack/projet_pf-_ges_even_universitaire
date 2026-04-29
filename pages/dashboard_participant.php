<?php
// pages/dashboard_participant.php
require_once '../config.php';
requireLogin();

if($_SESSION['role'] != 'participant') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$nom = $_SESSION['nom'];

// Récupérer les inscriptions
$stmt = $pdo->prepare("
    SELECT i.*, e.titre, e.date_evenement, e.lieu, e.id as event_id
    FROM inscriptions i
    JOIN evenements e ON i.evenement_id = e.id
    WHERE i.utilisateur_id = ? AND i.statut = 'inscrit'
    ORDER BY e.date_evenement ASC
    LIMIT 10
");
$stmt->execute([$user_id]);
$inscriptions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM inscriptions WHERE utilisateur_id = ? AND statut = 'inscrit'");
$stmt->execute([$user_id]);
$total_inscriptions = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Participant - UniEvents</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; }
        .navbar { background: white; padding: 15px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .navbar .container { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; color: #667eea; }
        .nav-links { display: flex; gap: 20px; list-style: none; align-items: center; }
        .nav-links a { text-decoration: none; color: #333; }
        .btn-logout { background: #ef4444; color: white !important; padding: 8px 16px; border-radius: 8px; }
        .dashboard-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; border-radius: 15px; margin: 30px 0; text-align: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; text-align: center; }
        .stat-number { font-size: 48px; font-weight: bold; color: #667eea; }
        .section { background: white; border-radius: 15px; padding: 25px; margin-bottom: 30px; }
        .section h3 { margin-bottom: 20px; border-bottom: 2px solid #667eea; display: inline-block; padding-bottom: 5px; }
        .event-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #eee; }
        .btn-detail { background: #667eea; color: white; padding: 8px 20px; border-radius: 8px; text-decoration: none; }
        .btn-primary { display: inline-block; background: #10b981; color: white; padding: 12px 30px; border-radius: 8px; text-decoration: none; }
        .empty-state { text-align: center; padding: 40px; color: #666; }
        footer { background: #333; color: #999; text-align: center; padding: 20px; margin-top: 40px; }
        @media (max-width: 768px) {
            .navbar .container { flex-direction: column; gap: 15px; }
            .event-item { flex-direction: column; text-align: center; gap: 10px; }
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
                    <li><a href="dashboard_participant.php" style="color:#667eea;">Dashboard</a></li>
                    <li><a href="mes_inscriptions.php">Mes inscriptions</a></li>
                    <li>👋 <?php echo htmlspecialchars($nom); ?></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div class="dashboard-header">
            <h1>👋 Bonjour, <?php echo htmlspecialchars($nom); ?> !</h1>
            <p>Bienvenue sur votre espace participant</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_inscriptions; ?></div>
                <div class="stat-label">Total inscriptions</div>
            </div>
        </div>

        <div class="section">
            <h3>📅 Mes événements</h3>
            <?php if(count($inscriptions) > 0): ?>
                <?php foreach($inscriptions as $inscription): ?>
                    <div class="event-item">
                        <div>
                            <strong><?php echo htmlspecialchars($inscription['titre']); ?></strong><br>
                            📅 <?php echo date('d/m/Y H:i', strtotime($inscription['date_evenement'])); ?><br>
                            📍 <?php echo htmlspecialchars($inscription['lieu']); ?>
                        </div>
                        <a href="evenement_detail.php?id=<?php echo $inscription['event_id']; ?>" class="btn-detail">Voir</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Aucune inscription pour le moment.</p>
                    <a href="evenements.php" class="btn-primary">Découvrir des événements</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents</p>
        </div>
    </footer>
</body>
</html>