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

// Récupérer les réservations du client
$stmt = $conn->prepare("
    SELECT r.*, v.Marque, v.Modele, v.Annee, v.Immatriculation 
    FROM Reservations r
    JOIN Voitures v ON r.Voiture_ID = v.ID
    WHERE r.Client_ID = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['client_id']]);
$reservations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Client</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">🚗 Location de Voitures</h1>
            <ul class="nav-links">
                <li><a href="dashboard.php">Tableau de bord</a></li>
                <li><a href="recherche.php">Rechercher une voiture</a></li>
                <li><a href="deconnexion.php">Déconnexion</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h2>Bienvenue, <?php echo htmlspecialchars($_SESSION['client_nom']); ?> !</h2>
            <a href="recherche.php" class="btn btn-primary">Nouvelle réservation</a>
        </div>

        <h3 style="margin-bottom: 1.5rem;">Mes Réservations</h3>
        
        <?php if (count($reservations) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Voiture</th>
                        <th>Immatriculation</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Statut</th>
                        <th>Date de réservation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td><?php echo $res['ID']; ?></td>
                            <td><?php echo htmlspecialchars($res['Marque'] . ' ' . $res['Modele'] . ' (' . $res['Annee'] . ')'); ?></td>
                            <td><?php echo htmlspecialchars($res['Immatriculation']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($res['Date_debut'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($res['Date_fin'])); ?></td>
                            <td>
                                <?php 
                                $status_class = '';
                                $status_text = '';
                                switch($res['Statut']) {
                                    case 'confirmee':
                                        $status_class = 'badge-success';
                                        $status_text = 'Confirmée';
                                        break;
                                    case 'en_attente':
                                        $status_class = 'badge-warning';
                                        $status_text = 'En attente';
                                        break;
                                    case 'terminee':
                                        $status_class = 'badge-info';
                                        $status_text = 'Terminée';
                                        break;
                                    case 'annulee':
                                        $status_class = 'badge-danger';
                                        $status_text = 'Annulée';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($res['created_at'])); ?></td>
                        </tr>
                        
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-error">
                Vous n'avez pas encore de réservations. 
                <a href="recherche.php">Rechercher une voiture</a>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 Système de Location de Voitures </p>
    </footer>
</body>
</html>