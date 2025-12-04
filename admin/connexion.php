<?php
session_start();

// Connexion à la base de données (même si non utilisée ici)
try {
    $conn = new PDO("mysql:host=localhost;dbname=location_voitures;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        // Identifiants admin
        $login = "admin";
        $pass = "admin123";

        if ($username === $login && $password === $pass) {

            // IMPORTANT : créer une session admin
            $_SESSION['admin'] = true;

            header("Location: gestion.php");
            exit();

        } else {
            $error = "Nom d'utilisateur ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administrateur</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1 class="logo"> Location de Voitures - Admin</h1>
            <ul class="nav-links">
                <li><a href="../index.php">Accueil</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Connexion Administrateur</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required 
                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Se connecter</button>
        </form>
    </div>

    <footer>
        <p>&copy; 2025 Système de Location de Voitures </p>
    </footer>
</body>
</html>
