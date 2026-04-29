
<?php

// index.php - À la racine du projet (ges_even_universitaire/)
require_once 'config.php';  // Changé : plus de ../

?>
<?php if(isLoggedIn()): ?>
    <li><a href="pages/dashboard_<?php echo $_SESSION['role']; ?>.php">Tableau de bord</a></li>
<?php endif; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Événements Universitaires</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="logo">
                    <h1>📅 UniEvents</h1>
                </div>
                <ul class="nav-links">
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="pages/evenements.php">Événements</a></li>
                    <?php if(isLoggedIn()): ?>
                        <li><a href="pages/dashboard_<?php echo $_SESSION['role']; ?>.php">Tableau de bord</a></li>
                        <li><span class="user-greeting">👋 <?php echo htmlspecialchars($_SESSION['nom']); ?></span></li>
                        <li><a href="logout.php" class="btn-logout">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="pages/login.php" class="btn-login">Connexion</a></li>
                        <li><a href="pages/register.php" class="btn-register">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <h2>Bienvenue sur UniEvents</h2>
                <p>La plateforme de gestion des événements universitaires</p>
                <div class="hero-buttons">
                    <a href="pages/evenements.php" class="btn-primary">Explorer les événements</a>
                    <?php if(!isLoggedIn()): ?>
                        <a href="pages/register.php" class="btn-secondary">S'inscrire</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h3>Pourquoi choisir UniEvents ?</h3>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">📋</div>
                        <h4>Gestion simplifiée</h4>
                        <p>Créez et gérez vos événements en quelques clics</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">✅</div>
                        <h4>Inscription facile</h4>
                        <p>Inscrivez-vous aux événements en un seul clic</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">🔔</div>
                        <h4>Notifications</h4>
                        <p>Restez informé des événements importants</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="upcoming-events">
            <div class="container">
                <h3>Événements à venir</h3>
                <div class="events-grid" id="upcoming-events">
                    <!-- Les événements seront chargés dynamiquement -->
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 UniEvents - Gestion des événements universitaires</p>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <script>
        // Charger les événements à venir
        fetch('api/get_events.php?limit=3')
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('upcoming-events');
                if(data.events && data.events.length > 0) {
                    container.innerHTML = data.events.map(event => `
                        <div class="event-card">
                            <h4>${event.titre}</h4>
                            <p class="event-date">📅 ${new Date(event.date_evenement).toLocaleDateString('fr-FR')}</p>
                            <p class="event-lieu">📍 ${event.lieu}</p>
                            <p>${event.description.substring(0, 100)}...</p>
                            <a href="pages/evenement_detail.php?id=${event.id}" class="btn-detail">Voir détails</a>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<p class="no-events">Aucun événement à venir pour le moment.</p>';
                }
            });
    </script>
</body>
</html>