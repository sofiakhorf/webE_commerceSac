<?php
// Activation des erreurs PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration de la base de données
require_once 'config/db.php';

// Initialisation des données du formulaire
$formFields = [
    'firstname' => '',
    'lastname' => '',
    'email' => '',
    'address' => '',
    'city' => '',
    'country' => 'FR', // Valeur par défaut
    'phone' => '',
    'birthdate' => '',
    'gender' => ''
];
$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1. Récupération et nettoyage des données
        foreach ($formFields as $field => $value) {
            if (isset($_POST[$field])) {
                $formFields[$field] = trim($_POST[$field]);
            }
        }

        // 2. Validation des champs obligatoires
        if (empty($formFields['firstname'])) {
            throw new Exception("Le prénom est obligatoire");
        }
        
        if (empty($formFields['lastname'])) {
            throw new Exception("Le nom est obligatoire");
        }

        // 3. Validation de l'email
        if (empty($formFields['email'])) {
            throw new Exception("L'email est obligatoire");
        }
        
        $email = filter_var($formFields['email'], FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format d'email invalide");
        }
        $formFields['email'] = $email;

        // 4. Validation des mots de passe
        if (empty($_POST['password'])) {
            throw new Exception("Le mot de passe est obligatoire");
        }
        
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm-password'] ;
        
        if (strlen($password) < 8) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
        }
        
        if ($password !== $confirmPassword) {
            throw new Exception("Les mots de passe ne correspondent pas");
        }

        // 5. Vérification de l'email existant
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            throw new Exception("Cet email est déjà utilisé");
        }

        // 6. Hachage du mot de passe
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // 7. Insertion dans la base de données
        $stmt = $pdo->prepare("INSERT INTO users 
                              (email, password_hash, firstname, lastname, address, city, country, phone, birthdate, gender, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $email,
            $passwordHash,
            $formFields['firstname'],
            $formFields['lastname'],
            $formFields['address'],
            $formFields['city'],
            $formFields['country'],
            $formFields['phone'],
            !empty($formFields['birthdate']) ? $formFields['birthdate'] : null,
            !empty($formFields['gender']) ? $formFields['gender'] : null
        ]);

        // Succès - réinitialisation du formulaire
        $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
        $formFields = array_fill_keys(array_keys($formFields), '');

    } catch (PDOException $e) {
        $error = "Erreur technique : " . $e->getMessage();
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
    <title>Inscription - Fidele</title>
    <link rel="stylesheet" href="style/styleSignUp.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <h1 id="logo-login">fidele</h1>
        <h2>Créez votre compte</h2>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-row">
                <div class="form-group half-width">
                    <label for="firstname">Prénom *</label>
                    <input type="text" id="firstname" name="firstname" required 
                           value="<?php echo htmlspecialchars($formFields['firstname']); ?>">
                </div>
                <div class="form-group half-width">
                    <label for="lastname">Nom *</label>
                    <input type="text" id="lastname" name="lastname" required 
                           value="<?php echo htmlspecialchars($formFields['lastname']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($formFields['email']); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group half-width">
                    <label for="password">Mot de passe *</label>
                    <input type="password" id="password" name="password" required 
                           minlength="8" placeholder="8 caractères minimum">
                </div>
                <div class="form-group half-width">
                    <label for="confirm-password">Confirmation *</label>
                    <input type="password" id="confirm-password" name="confirm-password" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="address">Adresse</label>
                <input type="text" id="address" name="address" 
                       value="<?php echo htmlspecialchars($formFields['address']); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group half-width">
                    <label for="city">Ville</label>
                    <input type="text" id="city" name="city" 
                           value="<?php echo htmlspecialchars($formFields['city']); ?>">
                </div>
                <div class="form-group half-width">
                    <label for="country">Pays</label>
                    <select id="country" name="country">
                        <option value="FR" <?php echo $formFields['country'] === 'FR' ? 'selected' : ''; ?>>France</option>
                        <option value="BE" <?php echo $formFields['country'] === 'BE' ? 'selected' : ''; ?>>Belgique</option>
                        <option value="CH" <?php echo $formFields['country'] === 'CH' ? 'selected' : ''; ?>>Suisse</option>
                        <option value="CA" <?php echo $formFields['country'] === 'CA' ? 'selected' : ''; ?>>Canada</option>
                        <option value="MA" <?php echo $formFields['country'] === 'MA' ? 'selected' : ''; ?>>Maroc</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group half-width">
                    <label for="phone">Téléphone</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo htmlspecialchars($formFields['phone']); ?>">
                </div>
                <div class="form-group half-width">
                    <label for="birthdate">Date de naissance</label>
                    <input type="date" id="birthdate" name="birthdate" 
                           value="<?php echo htmlspecialchars($formFields['birthdate']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Genre</label>
                <div class="radio-group">
                    <label>
                        <input type="radio" name="gender" value="M" 
                               <?php echo $formFields['gender'] === 'M' ? 'checked' : ''; ?>> Masculin
                    </label>
                    <label>
                        <input type="radio" name="gender" value="F" 
                               <?php echo $formFields['gender'] === 'F' ? 'checked' : ''; ?>> Féminin
                    </label>
                    <label>
                        <input type="radio" name="gender" value="O" 
                               <?php echo $formFields['gender'] === 'O' ? 'checked' : ''; ?>> Autre
                    </label>
                </div>
            </div>
            
            <button type="submit" class="login-button">S'inscrire</button>
            <p class="register-link">Déjà un compte ? <a href="login.php">Connectez-vous</a></p>
        </form>
    </div>
</body>
</html>