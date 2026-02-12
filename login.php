<?php
// Activation des erreurs en développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php';

session_start();

// Redirection si déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérification de la présence des champs
        if (empty($_POST['email']) || empty($_POST['password'])) {
            throw new Exception('Veuillez remplir tous les champs.');
        }

        // Nettoyage et validation de l'email
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format d\'email invalide.');
        }

        $password = $_POST['password'];

        // Récupération de l'utilisateur
        $stmt = $pdo->prepare("SELECT id, email, password_hash, is_admin, firstname FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = $user['is_admin'];
            $_SESSION['firstname'] = $user['firstname'];
            
            
        // Redirection selon le type d'utilisateur
      if ($user['is_admin'] == 1) {
         header('Location: admin/index.php');
      } else {
           header('Location: index.php');
}
exit;
        } else {
            throw new Exception('Email ou mot de passe incorrect.');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Fidele</title>
    <link rel="stylesheet" href="style/loginStyle.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <h1 id="logo-login">fidele</h1>
        <h2>Connectez-vous</h2>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form id="login-form" method="POST">
            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($email); ?>">
            </div>
            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="login-button">Se Connecter</button>
            <p class="register-link">Pas encore de compte ? <a href="signUp.php">Inscrivez-vous</a></p>
        </form>
    </div>
</body>
</html>