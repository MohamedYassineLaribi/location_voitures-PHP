<?php
session_start();

// Vérifier si l'admin est connecté
if (!isset($_SESSION['admin'])) {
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
$mode = 'liste'; // liste, ajouter, modifier
$voiture_edit = null;

// ===== GESTION DE LA SUPPRESSION =====
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("DELETE FROM Voitures WHERE ID = ?");
        $stmt->execute([$id]);
        $message = "Voiture supprimée avec succès.";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ===== GESTION DE L'AFFICHAGE DU FORMULAIRE MODIFICATION =====
if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM Voitures WHERE ID = ?");
    $stmt->execute([$id]);
    $voiture_edit = $stmt->fetch();
    if ($voiture_edit) {
        $mode = 'modifier';
    }
}

// ===== GESTION DE L'AFFICHAGE DU FORMULAIRE AJOUT =====
if (isset($_GET['action']) && $_GET['action'] === 'ajouter') {
    $mode = 'ajouter';
}

// ===== GESTION DE L'AJOUT =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $marque = trim($_POST['marque']);
    $modele = trim($_POST['modele']);
    $annee = (int)$_POST['annee'];
    $immatriculation = trim($_POST['immatriculation']);
    $disponibilite = isset($_POST['disponibilite']) ? 1 : 0;
    
    if (empty($marque) || empty($modele) || empty($annee) || empty($immatriculation)) {
        $error = "Tous les champs sont obligatoires.";
        $mode = 'ajouter';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO Voitures (Marque, Modele, Annee, Immatriculation, Disponibilite) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$marque, $modele, $annee, $immatriculation, $disponibilite]);
            $message = "Voiture ajoutée avec succès !";
            $mode = 'liste';
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Cette immatriculation existe déjà.";
            } else {
                $error = "Erreur lors de l'ajout : " . $e->getMessage();
            }
            $mode = 'ajouter';
        }
    }
}

// ===== GESTION DE LA MODIFICATION =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {
    $id = (int)$_POST['id'];
    $marque = trim($_POST['marque']);
    $modele = trim($_POST['modele']);
    $annee = (int)$_POST['annee'];
    $immatriculation = trim($_POST['immatriculation']);
    $disponibilite = isset($_POST['disponibilite']) ? 1 : 0;
    
    if (empty($marque) || empty($modele) || empty($annee) || empty($immatriculation)) {
        $error = "Tous les champs sont obligatoires.";
        $stmt = $conn->prepare("SELECT * FROM Voitures WHERE ID = ?");
        $stmt->execute([$id]);
        $voiture_edit = $stmt->fetch();
        $mode = 'modifier';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE Voitures SET Marque = ?, Modele = ?, Annee = ?, Immatriculation = ?, Disponibilite = ? WHERE ID = ?");
            $stmt->execute([$marque, $modele, $annee, $immatriculation, $disponibilite, $id]);
            $message = "Voiture modifiée avec succès !";
            $mode = 'liste';
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Cette immatriculation existe déjà.";
            } else {
                $error = "Erreur lors de la modification : " . $e->getMessage();
            }
            $stmt = $conn->prepare("SELECT * FROM Voitures WHERE ID = ?");
            $stmt->execute([$id]);
            $voiture_edit = $stmt->fetch();
            $mode = 'modifier';
        }
    }
}

// ===== RÉCUPÉRER TOUTES LES VOITURES =====
$stmt = $conn->query("SELECT * FROM Voitures ORDER BY created_at DESC");
$voitures = $stmt->fetchAll();

// ===== STATISTIQUES (requêtes corrigées) =====
$stmt = $conn->query("SELECT COUNT(*) as total FROM Voitures");
$total_voitures = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM Voitures WHERE Disponibilite = TRUE and id not in (select r.Voiture_ID from reservations r join voitures v on r.voiture_id=v.id );");
$voitures_disponibles = $stmt->fetch()['total'];

$stmt = $conn->prepare("
    UPDATE Voitures 
    SET Disponibilite = FALSE 
    WHERE ID IN (
        SELECT Voiture_ID 
        FROM Reservations 
        WHERE Voiture_ID IS NOT NULL
    )
");
$stmt->execute();

$stmt = $conn->query("SELECT COUNT(*) as total FROM Clients");
$total_clients = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM Reservations");
$total_reservations = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Voitures - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-inline {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .form-inline-full {
            grid-column: 1 / -1;
        }
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo">Admin - Gestion des Voitures</h1>
            <ul class="nav-links">
                <li><a href="gestion.php">Gestion Voitures</a></li>
                <li><a href="deconnexion.php">Déconnexion (<?php echo htmlspecialchars($_SESSION['admin']); ?>)</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        
        <!-- STATISTIQUES -->
        <?php if ($mode === 'liste'): ?>
        <div class="dashboard-header">
            <h2>Tableau de bord</h2>
            <a href="?action=ajouter" class="btn btn-primary">Ajouter une voiture</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_voitures; ?></h3>
                <p>Total Voitures</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $voitures_disponibles; ?></h3>
                <p>Voitures Disponibles</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_clients; ?></h3>
                <p>Total Clients</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_reservations; ?></h3>
                <p>Total Réservations</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- MESSAGES -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- ===== FORMULAIRE D'AJOUT ===== -->
        <?php if ($mode === 'ajouter'): ?>
        <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); margin-bottom: 2rem;">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">Ajouter une nouvelle voiture</h2>
            <form method="POST" action="">
                <div class="form-inline">
                    <div class="form-group">
                        <label for="marque">Marque *</label>
                        <input type="text" id="marque" name="marque" required value="<?php echo isset($_POST['marque']) ? htmlspecialchars($_POST['marque']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="modele">Modèle *</label>
                        <input type="text" id="modele" name="modele" required value="<?php echo isset($_POST['modele']) ? htmlspecialchars($_POST['modele']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="annee">Année *</label>
                        <input type="number" id="annee" name="annee" min="1990" max="<?php echo date('Y') + 1; ?>" required value="<?php echo isset($_POST['annee']) ? $_POST['annee'] : date('Y'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="immatriculation">Immatriculation *</label>
                        <input type="text" id="immatriculation" name="immatriculation" required value="<?php echo isset($_POST['immatriculation']) ? htmlspecialchars($_POST['immatriculation']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="disponibilite" <?php echo (!isset($_POST['ajouter']) || isset($_POST['disponibilite'])) ? 'checked' : ''; ?>>
                        Disponible à la location
                    </label>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="ajouter" class="btn btn-primary" style="flex: 1;">Ajouter la voiture</button>
                    <a href="gestion.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Annuler</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- ===== FORMULAIRE DE MODIFICATION ===== -->
        <?php if ($mode === 'modifier' && $voiture_edit): ?>
        <div style="background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); margin-bottom: 2rem;">
            <h2 style="color: #667eea; margin-bottom: 1.5rem;">Modifier la voiture #<?php echo $voiture_edit['ID']; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $voiture_edit['ID']; ?>">
                
                <div class="form-inline">
                    <div class="form-group">
                        <label for="marque">Marque *</label>
                        <input type="text" id="marque" name="marque" required value="<?php echo htmlspecialchars($voiture_edit['Marque']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="modele">Modèle *</label>
                        <input type="text" id="modele" name="modele" required value="<?php echo htmlspecialchars($voiture_edit['Modele']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="annee">Année *</label>
                        <input type="number" id="annee" name="annee" min="1990" max="<?php echo date('Y') + 1; ?>" required value="<?php echo $voiture_edit['Annee']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="immatriculation">Immatriculation *</label>
                        <input type="text" id="immatriculation" name="immatriculation" required value="<?php echo htmlspecialchars($voiture_edit['Immatriculation']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="disponibilite" <?php echo $voiture_edit['Disponibilite'] ? 'checked' : ''; ?>>
                        Disponible à la location
                    </label>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="modifier" class="btn btn-primary" style="flex: 1;">Enregistrer les modifications</button>
                    <a href="gestion.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Annuler</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- ===== LISTE DES VOITURES ===== -->
        <h2 style="margin: 2rem 0 1rem;">Liste des Voitures (<?php echo count($voitures); ?>)</h2>
        
        <?php if (count($voitures) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Marque</th>
                        <th>Modèle</th>
                        <th>Année</th>
                        <th>Immatriculation</th>
                        <th>Disponibilité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($voitures as $voiture): ?>
                        <tr>
                            <td><strong><?php echo $voiture['ID']; ?></strong></td>
                            <td><?php echo htmlspecialchars($voiture['Marque']); ?></td>
                            <td><?php echo htmlspecialchars($voiture['Modele']); ?></td>
                            <td><?php echo $voiture['Annee']; ?></td>
                            <td><code><?php echo htmlspecialchars($voiture['Immatriculation']); ?></code></td>
                            <td>
                                <?php if ($voiture['Disponibilite']): ?>
                                    <span class="badge badge-success">Disponible</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Non disponible</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="?action=modifier&id=<?php echo $voiture['ID']; ?>" class="btn btn-sm btn-edit">Modifier</a>
                                    <a href="?action=supprimer&id=<?php echo $voiture['ID']; ?>" 
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette voiture ?\n\nMarque: <?php echo htmlspecialchars($voiture['Marque']); ?>\nModèle: <?php echo htmlspecialchars($voiture['Modele']); ?>\nImmatriculation: <?php echo htmlspecialchars($voiture['Immatriculation']); ?>')" 
                                       class="btn btn-sm btn-delete">Supprimer</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-error">
                Aucune voiture enregistrée. <a href="?action=ajouter">Ajouter la première voiture</a>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2025 Système de Location de Voitures </p>
    </footer>
</body>
</html>