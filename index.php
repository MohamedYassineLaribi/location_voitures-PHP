<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Système de Location de Voitures</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">🚗 Location de Voitures</h1>
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="client/inscription.php">Inscription</a></li>
                <li><a href="client/connexion.php">Connexion Client</a></li>
                <li><a href="admin/connexion.php">Admin</a></li>
            </ul>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <h2>Bienvenue sur notre plateforme de location</h2>
            <p>Trouvez la voiture parfaite pour vos besoins</p>
            <div class="hero-buttons">
                <a href="client/inscription.php" class="btn btn-primary">S'inscrire</a>
                <a href="client/recherche.php" class="btn btn-secondary">Voir les voitures</a>
            </div>
        </div>
    </section>

    <section class="features">
        <div class="container">
            <h2>Nos Services</h2>
            <div class="feature-grid">
                <div class="feature-card">
                    <span class="feature-icon">🔍</span>
                    <h3>Recherche Facile</h3>
                    <p>Trouvez rapidement la voiture qui vous convient</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">💳</span>
                    <h3>Réservation Simple</h3>
                    <p>Réservez en quelques clics seulement</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">🚗</span>
                    <h3>Large Choix</h3>
                    <p>De nombreux véhicules disponibles</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">✅</span>
                    <h3>Service Fiable</h3>
                    <p>Confirmation instantanée de votre réservation</p>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <p>&copy; 2024 Système de Location de Voitures - DSI23</p>
    </footer>
</body>
</html>