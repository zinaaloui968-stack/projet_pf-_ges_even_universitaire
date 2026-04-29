<?php
require_once '../config.php';
requireLogin();

if(!hasRole('admin')) {
    redirectByRole();
}

// Traitement des actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? 0;
    
    if($action === 'update_role') {
        $new_role = $_POST['role'] ?? '';
        $stmt = $pdo->prepare("UPDATE utilisateurs SET role = ? WHERE id = ?");
        $stmt->execute([$new_role, $user_id]);
        $_SESSION['message'] = "Rôle mis à jour.";
    } elseif($action === 'delete_user') {
        $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role != 'admin'");
        $stmt->execute([$user_id]);
        $_SESSION['message'] = "Utilisateur supprimé.";
    } elseif($action === 'toggle_active') {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = NOT actif WHERE id = ? AND role != 'admin'");
        $stmt->execute([$user_id]);
        $_SESSION['message'] = "Statut modifié.";
    }
    
    header("Location: gestion_utilisateurs.php");
    exit();
}

// Récupérer tous les utilisateurs
$stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY date_inscription DESC");
$users = $stmt->fetchAll();

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion utilisateurs - UniEvents</title>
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
                    <li><a href="dashboard_admin.php">Dashboard</a></li>
                    <li><a href="gestion_utilisateurs.php" class="active">Utilisateurs</a></li>
                    <li><span class="user-greeting">👋 Admin</span></li>
                    <li><a href="../logout.php" class="btn-logout">Déconnexion</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <div class="section">
                <h2>👥 Gestion des utilisateurs</h2>
                
                <div class="events-table-container">
                    <table class="events-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Matricule</th>
                                <th>Rôle</th>
                                <th>Date inscription</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['matricule'] ?? '-'); ?></td>
                                    <td>
                                        <?php if($user['role'] !== 'admin'): ?>
                                            <form method="POST" action="" class="inline-form">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="role" onchange="this.form.submit()">
                                                    <option value="participant" <?php echo $user['role'] === 'participant' ? 'selected' : ''; ?>>Participant</option>
                                                    <option value="organisateur" <?php echo $user['role'] === 'organisateur' ? 'selected' : ''; ?>>Organisateur</option>
                                                </select>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge-admin">Administrateur</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['date_inscription'])); ?></td>
                                    <td>
                                        <?php if($user['role'] !== 'admin'): ?>
                                            <span class="status-badge <?php echo $user['actif'] ? 'status-actif' : 'status-inactif'; ?>">
                                                <?php echo $user['actif'] ? 'Actif' : 'Inactif'; ?>
                                            </span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <?php if($user['role'] !== 'admin'): ?>
                                            <form method="POST" action="" class="inline-form">
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn-icon" title="<?php echo $user['actif'] ? 'Désactiver' : 'Activer'; ?>">
                                                    <?php echo $user['actif'] ? '🔴' : '🟢'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="" class="inline-form" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden"name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn-icon delete" title="Supprimer">🗑️</button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>