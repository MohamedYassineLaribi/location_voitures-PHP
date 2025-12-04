<?php
session_start();

// Connexion à la base de données
try {
    $conn = new PDO("mysql:host=localhost;dbname=location_voitures;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$voitures_disponibles = [];
$date_debut = '';
$date_fin = '';
$search_performed = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $search_performed = true;
    
    if (empty($date_debut) || empty($date_fin)) {
        $error = "Veuillez sélectionner les deux dates.";
    } elseif ($date_fin < $date_debut) {
        $error = "La date de fin doit être après la date de début.";
    } elseif ($date_debut < date('Y-m-d')) {
        $error = "La date de début ne peut pas être dans le passé.";
    } else {
        // REQUÊTE CORRIGÉE UNIQUEMENT ICI
        $stmt = $conn->prepare("
            SELECT v.* 
            FROM Voitures v
            WHERE v.Disponibilite = TRUE
              AND v.ID NOT IN (
                  SELECT r.Voiture_ID 
                  FROM Reservations r
                  WHERE r.Statut IN ('confirmee', 'en_attente')
                    AND r.Date_debut <= :date_fin 
                    AND r.Date_fin >= :date_debut
              )
            ORDER BY v.Marque, v.Modele
        ");
        $stmt->execute([
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin
        ]);
        $voitures_disponibles = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechercher une voiture</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Location de Voitures</h1>
            <ul class="nav-links">
                <li><a href="../index.php">Accueil</a></li>
                <?php if (isset($_SESSION['client_id'])): ?>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="deconnexion.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="connexion.php">Connexion</a></li>
                    <li><a href="inscription.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <div style="max-width: 1200px; margin: 2rem auto; padding: 0 2rem;">
        <h2 style="text-align: center; color: #667eea; margin-bottom: 2rem;">Rechercher une voiture</h2>
        
        <div class="form-container" style="max-width: 700px;">
            <form method="POST" action="">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="date_debut">Date de début *</label>
                        <input type="date" id="date_debut" name="date_debut" required 
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($date_debut); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_fin">Date de fin *</label>
                        <input type="date" id="date_fin" name="date_fin" required 
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($date_fin); ?>">
                    </div>
                </div>
                
                <button type="submit" name="search" class="btn btn-primary" style="width: 100%;">
                    Rechercher
                </button>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" style="max-width: 700px; margin: 1rem auto;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($search_performed): ?>
            <h3 style="margin: 2rem 0 1rem;">Voitures disponibles du <?php echo date('d/m/Y', strtotime($date_debut)); ?> au <?php echo date('d/m/Y', strtotime($date_fin)); ?></h3>
            
            <?php if (count($voitures_disponibles) > 0): ?>
                <div class="car-grid">
                    <?php foreach ($voitures_disponibles as $voiture): ?>
                        <div class="car-card">
                            <div class="car-info">
                                <h3><?php echo htmlspecialchars($voiture['Marque'] . ' ' . $voiture['Modele']); ?></h3>
                                <p class="car-details">
                                    <strong>Année:</strong> <?php echo $voiture['Annee']; ?><br>
                                    <strong>Immatriculation:</strong> <?php echo htmlspecialchars($voiture['Immatriculation']); ?><br>
                                    <span class="badge badge-success">Disponible</span>
                                </p>
                                
                                <?php if (isset($_SESSION['client_id'])): ?>
                                    <a href="reserver.php?voiture_id=<?php echo $voiture['ID']; ?>&date_debut=<?php echo $date_debut; ?>&date_fin=<?php echo $date_fin; ?>" 
                                       class="btn btn-primary" style="width: 100%; text-align: center;">
                                        Réserver
                                    </a>
                                <?php else: ?>
                                    <p style="text-align: center; color: #666;">
                                        <a href="connexion.php">Connectez-vous</a> pour réserver
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    Aucune voiture n'est disponible pour ces dates. Essayez d'autres dates.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <footer>
        <p>© 2025 Système de Location de Voitures </p>
    </footer>
</body>
</html>