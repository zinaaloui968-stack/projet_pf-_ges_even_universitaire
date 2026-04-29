
<?php
// pages/evenements.php
require_once '../config.php';

// Récupérer les filtres
$categorie = $_GET['categorie'] ?? '';
$search = $_GET['search'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Construire la requête
$sql = "SELECT e.*, u.nom as organisateur_nom 
        FROM evenements e 
        LEFT JOIN utilisateurs u ON e.organisateur_id = u.id 
        WHERE e.statut = 'publie'";
$params = [];

if(!empty($categorie)) {
    $sql .= " AND e.categorie = ?";
    $params[] = $categorie;
}

if(!empty($search)) {
    $sql .= " AND (e.titre LIKE ? OR e.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY e.date_evenement ASC LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Compter le nombre total
$countSql = "SELECT COUNT(*) as total FROM evenements WHERE statut = 'publie'";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute();
$totalEvents = $countStmt->fetch()['total'];
$totalPages = ceil($totalEvents / $limit);

// Récupérer les catégories
$catStmt = $pdo->query("SELECT DISTINCT categorie FROM evenements WHERE categorie IS NOT NULL AND statut = 'publie'");
$categories = $catStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Événements - UniEvents</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo h1 {
            color: #667eea;
            font-size: 1.5rem;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            gap: 20px;
            align-items: center;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-links a:hover, .nav-links a.active {
            color: #667eea;
        }
        
        .user-greeting {
            color: #667eea;
            font-weight: 600;
        }
        
        .btn-logout, .btn-login, .btn-register {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        
        .btn-logout {
            background: #ef4444;
            color: white;
        }
        
        .btn-login {
            background: #667eea;
            color: white;
        }
        
        .btn-register {
            background: #10b981;
            color: white;
        }
        
        main {
            padding: 40px 0;
        }
        
        .events-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .events-header h2 {
            font-size: 28px;
            color: #333;
        }
        
        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filters select, .filters input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .btn-filter {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .event-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .event-badge {
            display: inline-block;
            padding: 4px 12px;
            background: #667eea;
            color: white;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 15px;
        }
        
        .event-card h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }
        
        .event-card p {
            color: #666;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .event-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .places {
            color: #10b981;
            font-weight: 600;
            font-size: 14px;
        }
        
        .btn-detail {
            padding: 6px 12px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn-detail:hover {
            background: #5a67d8;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 40px;
        }
        
        .page-link {
            padding: 8px 16px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
        }
        
        .page-link:hover, .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .no-events {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 12px;
            color: #666;
        }
        
        footer {
            background: #333;
            color: #999;
            text-align: center;
            padding: 20px 0;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .events-header {
                flex-direction: column;
                text-align: center;
            }
            
            .events-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                    <li><a href="evenements.php" class="active">Événements</a></li>
                    <?php if(isLoggedIn()): ?>
                        <li><a href="dashboard_<?php echo $_SESSION['role']; ?>.php">Tableau de bord</a></li>
                        <li><span class="user-greeting">👋 <?php echo htmlspecialchars($_SESSION['nom']); ?></span></li>
                        <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="btn-login">Connexion</a></li>
                        <li><a href="register.php" class="btn-register">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="events-header">
                <h2>📋 Tous les événements</h2>
                <div class="filters">
                    <select id="categorie-filter">
                        <option value="">Toutes les catégories</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['categorie']); ?>" <?php echo $categorie === $cat['categorie'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['categorie']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" id="search-filter" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                    <button id="apply-filters" class="btn-filter">Filtrer</button>
                </div>
            </div>

            <div class="events-grid" id="events-grid">
                <?php if(count($events) > 0): ?>
                    <?php foreach($events as $event): ?>
                        <div class="event-card">
                            <div class="event-badge"><?php echo htmlspecialchars($event['categorie'] ?? 'Non catégorisé'); ?></div>
                            <h3><?php echo htmlspecialchars($event['titre']); ?></h3>
                            <p>📅 <?php echo date('d/m/Y H:i', strtotime($event['date_evenement'])); ?></p>
                            <p>📍 <?php echo htmlspecialchars($event['lieu']); ?></p>
                            <p><?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 100)) . '...'; ?></p>
                            <div class="event-footer">
                                <span class="places">🎫 <?php echo $event['places_restantes']; ?> places</span>
                                <a href="evenement_detail.php?id=<?php echo $event['id']; ?>" class="btn-detail">Voir détails</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-events">
                        <p>Aucun événement trouvé.</p>
                        <p style="margin-top: 10px;">Revenez plus tard pour découvrir nos événements !</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($totalPages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&categorie=<?php echo urlencode($categorie); ?>&search=<?php echo urlencode($search); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Gestion des événements universitaires</p>
        </div>
    </footer>

    <script>
        document.getElementById('apply-filters').addEventListener('click', function() {
            const categorie = document.getElementById('categorie-filter').value;
            const search = document.getElementById('search-filter').value;
            let url = 'evenements.php?';
            if(categorie) url += 'categorie=' + encodeURIComponent(categorie) + '&';
            if(search) url += 'search=' + encodeURIComponent(search) + '&';
            window.location.href = url;
        });
    </script>
</body>
</html>