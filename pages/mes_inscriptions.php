<?php
require_once '../config.php';
requireLogin();

// Seul le participant peut accéder à cette page
if(!hasRole('participant')) {
    redirectByRole();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Traitement de la désinscription
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'desinscrire') {
    $inscription_id = intval($_POST['inscription_id'] ?? 0);
    
    if($inscription_id > 0) {
        // Récupérer les détails de l'inscription
        $stmt = $pdo->prepare("
            SELECT i.*, e.titre, e.date_evenement, e.id as evenement_id, e.places_restantes, e.places_max
            FROM inscriptions i
            JOIN evenements e ON i.evenement_id = e.id
            WHERE i.id = ? AND i.utilisateur_id = ?
        ");
        $stmt->execute([$inscription_id, $user_id]);
        $inscription = $stmt->fetch();
        
        if($inscription) {
            // Vérifier si la date limite de désinscription n'est pas dépassée (3 jours avant l'événement)
            $date_evenement = strtotime($inscription['date_evenement']);
            $date_limite = strtotime('-3 days', $date_evenement);
            $aujourdhui = time();
            
            if($aujourdhui > $date_limite && $inscription['statut'] === 'inscrit') {
                $error = "La date limite de désinscription (3 jours avant l'événement) est dépassée.";
            } else {
                // Supprimer l'inscription
                $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id = ?");
                $stmt->execute([$inscription_id]);
                
                // Supprimer de la liste d'attente si présent
                $stmt = $pdo->prepare("DELETE FROM liste_attente WHERE utilisateur_id = ? AND evenement_id = ?");
                $stmt->execute([$user_id, $inscription['evenement_id']]);
                
                if($inscription['statut'] === 'inscrit') {
                    // Réincrémenter les places disponibles
                    $stmt = $pdo->prepare("UPDATE evenements SET places_restantes = places_restantes + 1 WHERE id = ?");
                    $stmt->execute([$inscription['evenement_id']]);
                    
                    // Promouvoir le premier de la liste d'attente s'il y en a
                    $stmt = $pdo->prepare("
                        SELECT id, utilisateur_id FROM liste_attente 
                        WHERE evenement_id = ? 
                        ORDER BY date_inscription ASC 
                        LIMIT 1
                    ");
                    $stmt->execute([$inscription['evenement_id']]);
                    $next = $stmt->fetch();
                    
                    if($next) {
                        // Mettre à jour l'inscription
                        $stmt = $pdo->prepare("
                            UPDATE inscriptions SET statut = 'inscrit' 
                            WHERE utilisateur_id = ? AND evenement_id = ?
                        ");
                        $stmt->execute([$next['utilisateur_id'], $inscription['evenement_id']]);
                        
                        // Supprimer de la liste d'attente
                        $stmt = $pdo->prepare("DELETE FROM liste_attente WHERE id = ?");
                        $stmt->execute([$next['id']]);
                        
                        // Notifier l'utilisateur promu
                        $stmt = $pdo->prepare("
                            INSERT INTO notifications (utilisateur_id, titre, message, type) 
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $next['utilisateur_id'],
                            'Place disponible',
                            "Une place s'est libérée pour l'événement \"{$inscription['titre']}\". Vous avez été automatiquement inscrit.",
                            'inscription'
                        ]);
                        
                        $message = "Vous avez été désinscrit et un participant de la liste d'attente a été automatiquement inscrit.";
                    } else {
                        $message = "Désinscription effectuée avec succès.";
                    }
                } else {
                    $message = "Vous avez été retiré de la liste d'attente.";
                }
            }
        }
    }
}

// Récupérer les inscriptions confirmées à venir
$stmt = $pdo->prepare("
    SELECT i.*, e.titre, e.description, e.date_evenement, e.lieu, e.categorie, 
           e.places_restantes, e.places_max, e.statut as evenement_statut
    FROM inscriptions i
    JOIN evenements e ON i.evenement_id = e.id
    WHERE i.utilisateur_id = ? AND i.statut = 'inscrit' AND e.date_evenement > NOW()
    ORDER BY e.date_evenement ASC
");
$stmt->execute([$user_id]);
$upcoming_registered = $stmt->fetchAll();

// Récupérer les inscriptions en liste d'attente
$stmt = $pdo->prepare("
    SELECT i.*, e.titre, e.description, e.date_evenement, e.lieu, e.categorie,
           e.places_restantes, e.places_max, e.statut as evenement_statut
    FROM inscriptions i
    JOIN evenements e ON i.evenement_id = e.id
    WHERE i.utilisateur_id = ? AND i.statut = 'liste_attente' AND e.date_evenement > NOW()
    ORDER BY i.date_inscription ASC
");
$stmt->execute([$user_id]);
$waiting_list = $stmt->fetchAll();

// Récupérer l'historique des participations (inscriptions passées)
$stmt = $pdo->prepare("
    SELECT i.*, e.titre, e.date_evenement, e.lieu, e.categorie
    FROM inscriptions i
    JOIN evenements e ON i.evenement_id = e.id
    WHERE i.utilisateur_id = ? AND i.statut = 'inscrit' AND e.date_evenement <= NOW()
    ORDER BY e.date_evenement DESC
    LIMIT 20
");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll();

// Compter le nombre total d'inscriptions
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total FROM inscriptions WHERE utilisateur_id = ?
");
$stmt->execute([$user_id]);
$total_inscriptions = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes inscriptions - UniEvents</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .inscriptions-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--primary-color);
            display: inline-block;
        }
        
        .inscription-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
            transition: transform 0.2s, box-shadow 0.2s;
            position: relative;
        }
        
        .inscription-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .inscription-card.waiting {
            border-left: 4px solid var(--warning-color);
            background: #fffbeb;
        }
        
        .inscription-card.cancelled {
            border-left: 4px solid var(--danger-color);
            opacity: 0.7;
        }
        
        .inscription-card.past {
            border-left: 4px solid var(--gray-color);
            background: var(--light-color);
        }
        
        .inscription-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .inscription-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .inscription-title a {
            color: inherit;
            text-decoration: none;
        }
        
        .inscription-title a:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }
        
        .inscription-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-confirmed {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-waiting {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-past {
            background: #e5e7eb;
            color: #374151;
        }
        
        .inscription-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-color);
            font-size: 0.9rem;
        }
        
        .detail-icon {
            font-size: 1.1rem;
        }
        
        .inscription-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .btn-unsubscribe {
            background: var(--danger-color);
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.2s;
        }
        
        .btn-unsubscribe:hover {
            background: #dc2626;
        }
        
        .btn-view {
            background: var(--primary-color);
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
            display: inline-block;
            transition: background 0.2s;
        }
        
        .btn-view:hover {
            background: var(--primary-dark);
        }
        
        .waiting-position {
            font-size: 0.85rem;
            color: var(--warning-color);
            margin-top: 0.5rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem;
            background: var(--white);
            border-radius: var(--radius);
            margin: 2rem 0;
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .empty-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .empty-message {
            color: var(--gray-color);
            margin-bottom: 1.5rem;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-box {
            background: var(--white);
            padding: 1rem;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--gray-color);
        }
        
        .deadline-warning {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.5rem;
            border-radius: var(--radius);
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .inscription-header {
                flex-direction: column;
            }
            
            .inscription-details {
                grid-template-columns: 1fr;
            }
            
            .inscription-actions {
                flex-direction: column;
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
                    <li><a href="evenements.php">Événements</a></li>
                    <li><a href="dashboard_participant.php">Dashboard</a></li>
                    <li><a href="mes_inscriptions.php" class="active">Mes inscriptions</a></li>
                    <li><a href="notifications.php">Notifications</a></li>
                    <li><span class="user-greeting">👋 <?php echo htmlspecialchars($_SESSION['nom']); ?></span></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <div class="inscriptions-container">
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <h2>📋 Mes inscriptions</h2>
            <p>Gérez vos inscriptions aux événements universitaires</p>
            
            <!-- Statistiques -->
            <div class="stats-summary">
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($upcoming_registered); ?></div>
                    <div class="stat-label">Inscriptions à venir</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($waiting_list); ?></div>
                    <div class="stat-label">Liste d'attente</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($history); ?></div>
                    <div class="stat-label">Participations passées</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $total_inscriptions; ?></div>
                    <div class="stat-label">Total inscriptions</div>
                </div>
            </div>
            
            <!-- Inscriptions à venir -->
            <section>
                <h3 class="section-title">📅 Inscriptions à venir</h3>
                <?php if(count($upcoming_registered) > 0): ?>
                    <?php foreach($upcoming_registered as $inscription): ?>
                        <div class="inscription-card">
                            <div class="inscription-header">
                                <div>
                                    <h4 class="inscription-title">
                                        <a href="evenement_detail.php?id=<?php echo $inscription['evenement_id']; ?>">
                                            <?php echo htmlspecialchars($inscription['titre']); ?>
                                        </a>
                                    </h4>
                                    <span class="inscription-badge badge-confirmed">✓ Inscrit</span>
                                </div>
                                <div class="inscription-badge">
                                    <?php echo htmlspecialchars($inscription['categorie'] ?? 'Non catégorisé'); ?>
                                </div>
                            </div>
                            
                            <div class="inscription-details">
                                <div class="detail-item">
                                    <span class="detail-icon">📅</span>
                                    <span><?php echo date('l d/m/Y à H:i', strtotime($inscription['date_evenement'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">📍</span>
                                    <span><?php echo htmlspecialchars($inscription['lieu']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">🎫</span>
                                    <span><?php echo $inscription['places_restantes']; ?> places restantes</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">📝</span>
                                    <span>Inscrit le <?php echo date('d/m/Y', strtotime($inscription['date_inscription'])); ?></span>
                                </div>
                            </div>
                            
                            <?php
                            // Vérifier la date limite de désinscription (3 jours avant)
                            $date_evenement = strtotime($inscription['date_evenement']);
                            $date_limite = strtotime('-3 days', $date_evenement);
                            $peut_se_desinscrire = time() <= $date_limite;
                            ?>
                            
                            <?php if(!$peut_se_desinscrire): ?>
                                <div class="deadline-warning">
                                    ⚠️ Attention : La date limite de désinscription (3 jours avant l'événement) est dépassée.
                                </div>
                            <?php endif; ?>
                            
                            <div class="inscription-actions">
                                <a href="evenement_detail.php?id=<?php echo $inscription['evenement_id']; ?>" class="btn-view">
                                    Voir les détails
                                </a>
                                <?php if($peut_se_desinscrire): ?>
                                    <form method="POST" action="" onsubmit="return confirm('Êtes-vous sûr de vouloir vous désinscrire de cet événement ?');">
                                        <input type="hidden" name="action" value="desinscrire">
                                        <input type="hidden" name="inscription_id" value="<?php echo $inscription['id']; ?>">
                                        <button type="submit" class="btn-unsubscribe">
                                            ❌ Se désinscrire
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn-unsubscribe" disabled style="opacity:0.5; cursor:not-allowed;">
                                        ❌ Désinscription impossible (délai dépassé)
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <div class="empty-title">Aucune inscription à venir</div>
                        <div class="empty-message">Vous n'êtes inscrit à aucun événement pour le moment.</div>
                        <a href="evenements.php" class="btn-primary">Découvrir des événements</a>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Liste d'attente -->
            <section style="margin-top: 2rem;">
                <h3 class="section-title">⏳ Liste d'attente</h3>
                <?php if(count($waiting_list) > 0): ?>
                    <?php foreach($waiting_list as $inscription): ?>
                        <div class="inscription-card waiting">
                            <div class="inscription-header">
                                <div>
                                    <h4 class="inscription-title">
                                        <a href="evenement_detail.php?id=<?php echo $inscription['evenement_id']; ?>">
                                            <?php echo htmlspecialchars($inscription['titre']); ?>
                                        </a>
                                    </h4>
                                    <span class="inscription-badge badge-waiting">⏳ En liste d'attente</span>
                                </div>
                            </div>
                            
                            <div class="inscription-details">
                                <div class="detail-item">
                                    <span class="detail-icon">📅</span>
                                    <span><?php echo date('l d/m/Y à H:i', strtotime($inscription['date_evenement'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">📍</span>
                                    <span><?php echo htmlspecialchars($inscription['lieu']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">🎫</span>
                                    <span>Complet - <?php echo $inscription['places_max']; ?> places maximum</span>
                                </div>
                            </div>
                            
                            <div class="waiting-position">
                                💡 Vous serez automatiquement inscrit si une place se libère.
                            </div>
                            
                            <div class="inscription-actions">
                                <a href="evenement_detail.php?id=<?php echo $inscription['evenement_id']; ?>" class="btn-view">
                                    Voir les détails
                                </a>
                                <form method="POST" action="" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler votre demande d\'inscription ?');">
                                    <input type="hidden" name="action" value="desinscrire">
                                    <input type="hidden" name="inscription_id" value="<?php echo $inscription['id']; ?>">
                                    <button type="submit" class="btn-unsubscribe">
                                        ❌ Annuler ma demande
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">✅</div>
                        <div class="empty-title">Pas de liste d'attente</div>
                        <div class="empty-message">Vous n'êtes actuellement dans aucune liste d'attente.</div>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Historique des participations -->
            <section style="margin-top: 2rem;">
                <h3 class="section-title">📜 Historique des participations</h3>
                <?php if(count($history) > 0): ?>
                    <?php foreach($history as $inscription): ?>
                        <div class="inscription-card past">
                            <div class="inscription-header">
                                <div>
                                    <h4 class="inscription-title">
                                        <?php echo htmlspecialchars($inscription['titre']); ?>
                                    </h4>
                                    <span class="inscription-badge badge-past">✓ Participation passée</span>
                                </div>
                            </div>
                            
                            <div class="inscription-details">
                                <div class="detail-item">
                                    <span class="detail-icon">📅</span>
                                    <span><?php echo date('d/m/Y', strtotime($inscription['date_evenement'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">📍</span>
                                    <span><?php echo htmlspecialchars($inscription['lieu']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon">🏷️</span>
                                    <span><?php echo htmlspecialchars($inscription['categorie'] ?? 'Non catégorisé'); ?></span>
                                </div>
                            </div>
                            
                            <div class="inscription-actions">
                                <a href="evenement_detail.php?id=<?php echo $inscription['evenement_id']; ?>" class="btn-view">
                                    Voir les détails
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📜</div>
                        <div class="empty-title">Aucun historique</div>
                        <div class="empty-message">Vous n'avez pas encore participé à des événements.</div>
                        <a href="evenements.php" class="btn-primary">Explorer les événements</a>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Bouton retour -->
            <div style="margin-top: 2rem; text-align: center;">
                <a href="dashboard_participant.php" class="btn-secondary">← Retour au tableau de bord</a>
                <a href="evenements.php" class="btn-primary">🔍 Explorer plus d'événements</a>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Gestion des événements universitaires</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
</body>
</html>