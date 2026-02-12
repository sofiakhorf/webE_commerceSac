<?php
session_start();
require_once '../config/db.php';

// Vérification admin



if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../login.php');
    exit;
}


// Récupération des stats
$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as users FROM users");
    $stats['users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as products FROM products");
    $stats['products'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as orders FROM orders where status!='cancelled'");
    $stats['orders'] = $stmt->fetchColumn();
} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Fidele Admin</title>
    <link rel="stylesheet" href="../style/adminStyle.css">
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <h1 id="logo-admin">fidele</h1>
            <nav>
                <a href="index.php" class="active">Tableau de Bord</a>
                <a href="getStock.php">Gestion Stock</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </header>

        <main class="dashboard">
            <h2>Tableau de Bord Administrateur</h2>
            
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Utilisateurs</h3>
                    <p><?= $stats['users'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Produits</h3>
                    <p><?= $stats['products'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Commandes</h3>
                    <p><?= $stats['orders']  ?></p>
                </div>
            </div>

            <section class="recent-orders">
                <h3>Dernières Commandes</h3>
                
            </section>
        </main>
    </div>
</body>
</html>

