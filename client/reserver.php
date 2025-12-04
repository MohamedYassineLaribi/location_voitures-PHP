<?php
session_start();

// Vérifier si le client est connecté
if (!isset($_SESSION['client_id'])) {
    header("Location: connexion.php");
    exit();
}

// Connexion à la base de données
try {
    $conn = new PDO("mysql:host=localhost;dbname=location_voitures;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$message = '';
$error = '';

// Récupérer les informations de l'URL
$voiture_id = isset($_GET['voiture_id']) ? (int)$_GET['voiture_id'] : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : '';
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : '';

// Récupérer les informations de la voiture
$stmt = $conn->prepare("SELECT * FROM Voitures WHERE ID = ?");
$stmt->execute([$voiture_id]);
$voiture = $stmt->fetch();

if (!$voiture || !$voiture['Disponibilite']) {
    $error = "Cette voiture n'est pas disponible.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $voiture_id = (int)$_POST['voiture_id'];
    
    // Validation des dates
    if (empty($date_debut) || empty($date_fin)) {
        $error = "Veuillez sélectionner les dates de location.";
    } elseif ($date_fin < $date_debut) {
        $error = "La date de fin doit être après la date de début.";
    } elseif ($date_debut < date('Y-m-d')) {
        $error = "La date de début ne peut pas être dans le passé.";
    } else {
        // REQUÊTE 1 CORRIGÉE : Vérifier la disponibilité
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM Reservations
            WHERE Voiture_ID = ?
              AND Statut IN ('confirmee', 'en_attente')
              AND (Date_debut <= ? AND Date_fin >= ?)
        ");
        $stmt->execute([$voiture_id, $date_fin, $date_debut]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $error = "Cette voiture n'est pas disponible pour ces dates.";
        } else {
            // REQUÊTE 2 CORRIGÉE : Insérer la réservation
            try {
                $stmt = $conn->prepare("
                    INSERT INTO Reservations (Date_debut, Date_fin, Voiture_ID, Client_ID, Statut)
                    VALUES (?, ?, ?, ?, 'confirmee')
                ");
                $stmt->execute([$date_debut, $date_fin, $voiture_id, $_SESSION['client_id']]);
                
                $message = "Réservation effectuée avec succès ! Votre numéro de réservation est : " . $conn->lastInsertId();
            } catch(PDOException $e) {
                $error = "Erreur lors de la réservation : " . $e->getMessage();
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
    <title>Réserver une voiture</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Location de Voitures</h1>
            <ul class="nav-links">
                <li><a href="dashboard.php">Tableau de bord</a></li>
                <li><a href="recherche.php">Rechercher</a></li>
                <li><a href="deconnexion.php">Déconnexion</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Réserver une voiture</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <p style="text-align: center;">
                <a href="dashboard.php" class="btn btn-primary">Voir mes réservations</a>
                <a href="recherche.php" class="btn btn-secondary">Nouvelle recherche</a>
            </p>
        <?php elseif ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <p style="text-align: center;">
                <a href="recherche.php" class="btn btn-primary">Retour à la recherche</a>
            </p>
        <?php else: ?>
            <div style="background: #f9f9f9; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3 style="color: #667eea; margin-bottom: 1rem;">Détails de la voiture</h3>
                <p><strong>Marque:</strong> <?php echo htmlspecialchars($voiture['Marque']); ?></p>
                <p><strong>Modèle:</strong> <?php echo htmlspecialchars($voiture['Modele']); ?></p>
                <p><strong>Année:</strong> <?php echo $voiture['Annee']; ?></p>
                <p><strong>Immatriculation:</strong> <?php echo htmlspecialchars($voiture['Immatriculation']); ?></p>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="voiture_id" value="<?php echo $voiture_id; ?>">
                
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
                
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        Confirmer la réservation
                    </button>
                    <a href="recherche.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                        Annuler
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 Système de Location de Voitures </p>
    </footer>
</body>
</html>