<?php
session_start();
require_once '../config/db.php';
$error = '';
$success = '';

// Configuration des uploads
$uploadDir = '../img/';
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

// Vérification et création du dossier
if (!file_exists($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        die("Erreur : Impossible de créer le dossier d'upload");
    }
} elseif (!is_writable($uploadDir)) {
    die("Erreur : Le dossier n'est pas accessible en écriture");
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validation des champs
        $name = htmlspecialchars(trim($_POST['name']));
        $description = htmlspecialchars(trim($_POST['description']));
        $price = floatval($_POST['price']);
        $category = htmlspecialchars(trim($_POST['category']));
        $stock = intval($_POST['stock']);
        
        if (empty($name) || empty($price) || empty($category) || empty($stock)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis");
        }

        if ($price <= 0) {
            throw new Exception("Le prix doit être supérieur à 0");
        }

        if ($stock < 0) {
            throw new Exception("Le stock ne peut pas être négatif");
        }

        // Gestion de l'image
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            
            // Validation du fichier
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Erreur lors de l'upload : " . $this->getUploadError($file['error']));
            }
            
            if (!in_array($file['type'], $allowedTypes)) {
                throw new Exception("Type de fichier non autorisé. Formats acceptés : JPEG, PNG, GIF, WEBP");
            }
            
            if ($file['size'] > $maxFileSize) {
                throw new Exception("Fichier trop volumineux (max 5MB)");
            }
            
            // Génération d'un nom de fichier sécurisé
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
            $fileName = uniqid() . '_' . substr($baseName, 0, 50) . '.' . strtolower($extension);
            $targetPath = $uploadDir . $fileName;
            
            // Déplacement du fichier
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new Exception("Erreur lors du déplacement du fichier");
            }
            
            $imagePath = 'img/' . $fileName; // Chemin relatif pour la DB
        }

        // Insertion en base de données
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image_path, stock) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category, $imagePath, $stock]);
        
        $success = "Produit ajouté avec succès!";
    } catch (PDOException $e) {
        $error = "Erreur base de données : " . $e->getMessage();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fonction pour les messages d'erreur d'upload
function getUploadError($errorCode) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'Fichier trop volumineux (php.ini)',
        UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux (formulaire)',
        UPLOAD_ERR_PARTIAL => 'Upload partiel',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
        UPLOAD_ERR_CANT_WRITE => 'Erreur d\'écriture',
        UPLOAD_ERR_EXTENSION => 'Extension PHP bloquée'
    ];
    return $errors[$errorCode] ;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Stock - Fidele Admin</title>
    <link rel="stylesheet" href="../style/adminStyle.css">
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <h1 id="logo-admin">fidele</h1>
            <nav>
                <a href="index.php">Tableau de Bord</a>
                <a href="getStock.php" class="active">Gestion Stock</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </header>

        <main class="stock-management">
            <h2>Ajouter un Produit</h2>
            
            <?php if ($error): ?>
                <div class="alert error"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?= $success ?></div>
            <?php endif; ?>

            <form action="getStock.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Nom du Produit *</label>
                    <input type="text" id="name" name="name" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group half-width">
                        <label for="price">Prix (€) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0.01" required value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>">
                    </div>
                    <div class="form-group half-width">
                        <label for="stock">Stock *</label>
                        <input type="number" id="stock" name="stock" min="0" required value="<?= isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="category">Catégorie *</label>
                    <select id="category" name="category" required>
                        <option value="">Sélectionnez...</option>
                        <option value="sac a dos" <?= (isset($_POST['category']) && $_POST['category'] === 'sac a dos') ? 'selected' : '' ?>>Sac a Dos</option>
                        <option value="porte feuille" <?= (isset($_POST['category']) && $_POST['category'] === 'porte feuille') ? 'selected' : '' ?>>Porte feuille</option>
                        <option value="sac a main" <?= (isset($_POST['category']) && $_POST['category'] === 'sac a main') ? 'selected' : '' ?>>Sac a Main</option>
                        <option value="Sac a bandouliere" <?= (isset($_POST['category']) && $_POST['category'] === 'Sac a bandouliere') ? 'selected' : '' ?>>Sac a bandouliere</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="image">Image du Produit</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <small>Formats acceptés: JPEG, PNG, GIF, WEBP (max 5MB)</small>
                </div>
                
                <button type="submit" class="submit-button">Ajouter le Produit</button>
            </form>
        </main>
    </div>
</body>
</html>