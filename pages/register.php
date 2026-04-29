<?php
// pages/register.php - Page d'inscription (CORRIGÉE)
require_once '../config.php';

// Si déjà connecté, rediriger
if(isLoggedIn()) {
    redirectByRole();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $matricule = trim($_POST['matricule'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if(empty($nom) || empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } elseif(strlen($password) < 4) {
        $error = 'Le mot de passe doit contenir au moins 4 caractères.';
    } elseif($password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        
        if($stmt->fetch()) {
            $error = 'Cet email est déjà utilisé.';
        } else {
            // Hasher le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer l'utilisateur (role = participant par défaut)
            $stmt = $pdo->prepare("
                INSERT INTO utilisateurs (nom, email, matricule, mot_de_passe, role, date_inscription, actif) 
                VALUES (?, ?, ?, ?, 'participant', NOW(), 1)
            ");
            
            if($stmt->execute([$nom, $email, $matricule, $hashed_password])) {
                $success = 'Inscription réussie ! Redirection vers la connexion...';
                header('refresh:2;url=login.php');
            } else {
                $error = 'Erreur lors de l\'inscription. Veuillez réessayer.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - UniEvents</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        
        .register-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .register-card { background: white; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); width: 100%; max-width: 500px; padding: 40px; }
        .register-header { text-align: center; margin-bottom: 30px; }
        .register-header h2 { font-size: 28px; color: #333; margin-bottom: 10px; }
        .register-header p { color: #666; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 10px; font-size: 14px; }
        .form-group input:focus { outline: none; border-color: #667eea; }
        
        .btn-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .btn-submit:hover { transform: translateY(-2px); }
        
        .alert { padding: 12px 15px; border-radius: 10px; margin-bottom: 20px; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        
        .register-footer { text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid #eee; }
        .register-footer a { color: #667eea; text-decoration: none; }
        .back-home { display: inline-block; margin-top: 15px; color: #999; font-size: 14px; }
        
        small { color: #999; font-size: 12px; display: block; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2>📝 Inscription</h2>
                <p>Créez votre compte UniEvents</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nom">👤 Nom complet *</label>
                    <input type="text" id="nom" name="nom" required placeholder="Jean Dupont" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">📧 Email *</label>
                    <input type="email" id="email" name="email" required placeholder="jean.dupont@universite.tn" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="matricule">🎓 Matricule (optionnel)</label>
                    <input type="text" id="matricule" name="matricule" placeholder="ETU12345" value="<?php echo htmlspecialchars($_POST['matricule'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">🔒 Mot de passe *</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                    <small>Minimum 4 caractères</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">🔒 Confirmer le mot de passe *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                </div>
                
                <button type="submit" class="btn-submit">Créer mon compte</button>
            </form>
            
            <div class="register-footer">
                <p>Déjà inscrit ? <a href="login.php">Se connecter</a></p>
                <a href="../index.php" class="back-home">← Retour à l'accueil</a>
            </div>
        </div>
    </div>
</body>
</html>