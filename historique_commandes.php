<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Appel à la procédure GetOrderHistory
    $stmt = $pdo->prepare("CALL GetOrderHistory(?)");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erreur lors de la récupération de l'historique: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Commandes - Fidele</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/styleHeader.css" type="text/css"/>
    <link rel="stylesheet" href="style/footerStyle.css" type="text/css"/>
    <link rel="stylesheet" href="style/historiqueStyle.css">
</head>
<body>
    <header>
        
        <div class="containerNavBar" id="ContNav1">
            <h1 id="logo">fidele</h1>
            
        </div>
        
        <div class="containerNavBar" id="ContNav2">  
            <img src="img/sac.png" class="nav-icon" />
            <button onclick="window.location.href='index.php'">Home</button>
            <button onclick="window.location.href='historique_commandes.php'">Historique Commandes</button>
            <img src="img/logout.png" class="nav-icon" id="logout-icon" />
        </div>
    </header>

    <main class="historique-container">
        <h1>Votre Historique de Commandes</h1>
        
        <?php if (empty($orders)): ?>
            <p>Aucune commande trouvée.</p>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <h3>Commande #<?= $order['order_id'] ?></h3>
                            <span class="order-status <?= strtolower($order['status']) ?>">
                                <?= $order['status'] ?>
                            </span>
                        </div>
                        <div class="order-details">
                            <p><strong>Date:</strong> <?= $order['order_date'] ?></p>
                            <p><strong>Total:</strong> <?= number_format($order['total_amount'], 2) ?> DA</p>
                            <p><strong>Articles:</strong> <?= $order['products'] ?></p>
                            <p><strong>Nombre d'articles:</strong> <?= $order['total_items'] ?></p>
                            <p><strong>status:</strong> <?= $order['status'] ?></p>
                        </div>
                        
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-column">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="index.php">Accueil</a></li>
                    <li>Nos Produits</li>
                    <li>À Propos de Fidele</li>
                    <li>Contactez-nous</li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h4>Besoin d'aide ?</h4>
                <ul>
                    <li>FAQ</li>
                    <li>Livraison & Retours</li>
                    <li>Conditions Générales de Vente</li>
                    <li>Politique de Confidentialité</li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h4>Restons Connectés</h4>
                <p>Email: fideleKouba@fidele.com</p>
                <p>Téléphone: 0788987968</p>
                <div class="social-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-twitter"></i>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 Fidele. Tous droits réservés.</p>
        </div>
    </footer>

    <script>
        // Script pour gérer le logout
        document.getElementById('logout-icon').addEventListener('click', () => {
            fetch('logout.php', {
                method: 'POST'
            }).then(() => window.location.href = 'index.php');
        });
    </script>
</body>
</html>