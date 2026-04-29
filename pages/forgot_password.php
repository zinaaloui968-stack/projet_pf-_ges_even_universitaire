
<?php
require_once '../config.php';

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if(empty($email)) {
        $error = 'Veuillez entrer votre email.';
    } else {
        $stmt = $pdo->prepare("SELECT id, nom FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if($user) {
            // Générer un token sécurisé
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $pdo->prepare("UPDATE utilisateurs SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $stmt->execute([$token, $expiry, $user['id']]);
            
            // Dans un environnement de production, envoyer un vrai email
            $reset_link = "http://localhost/gestion_evenements/pages/reset_password.php?token=" . $token;
            $success = "Un lien de réinitialisation a été envoyé. <br>Lien de test : <a href='$reset_link'>$reset_link</a>";
        } else {
            $error = 'Aucun compte trouvé avec cet email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - UniEvents</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>🔑 Mot de passe oublié</h2>
                <p>Entrez votre email pour réinitialiser votre mot de passe</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required placeholder="votre@email.com">
                </div>
                
                <button type="submit" class="btn-submit">Envoyer le lien</button>
            </form>
            
            <div class="auth-footer">
                <a href="login.php">← Retour à la connexion</a>
            </div>
        </div>
    </div>
</body>
</html>