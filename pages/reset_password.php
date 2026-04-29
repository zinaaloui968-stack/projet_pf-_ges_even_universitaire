
<?php
require_once '../config.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if(empty($token)) {
    header('Location: login.php');
    exit();
}

// Vérifier le token
$stmt = $pdo->prepare("SELECT id, nom FROM utilisateurs WHERE reset_token = ? AND reset_token_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if(!$user) {
    $error = 'Lien invalide ou expiré.';
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if(strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif($password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
        
        if($stmt->execute([$hashed_password, $user['id']])) {
            $success = 'Mot de passe réinitialisé avec succès ! Redirection vers la connexion...';
            header('refresh:2;url=login.php');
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
    <title>Réinitialisation - UniEvents</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>🔄 Réinitialisation du mot de passe</h2>
                <p>Choisissez un nouveau mot de passe</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if($user && !$success): ?>
                <form method="POST" action="" class="auth-form">
                    <div class="form-group">
                        <label for="password">Nouveau mot de passe</label>
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                    </div>
                    
                    <button type="submit" class="btn-submit">Réinitialiser</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>