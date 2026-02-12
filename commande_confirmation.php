<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    // Activer le buffering des requêtes
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
    
    // Appel à votre procédure existante GetOrderDetails
    $stmt = $pdo->prepare("CALL GetOrderDetails(?)");
    $stmt->execute([$order_id]);
    $orderItems = $stmt->fetchAll();
    $orderItems1=$orderItems[0];
    // Fermer le curseur explicitement
    $stmt->closeCursor();
    
    if (!$orderItems) {
        header('Location: index.php');
        exit;
    }
    
    $orderInfo = $orderItems[0];

    // Traitement de l'annulation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
        if (strtolower($orderInfo['status']) === 'pending') {
            $pdo->beginTransaction();
            
            try {
                // Mise à jour directe qui déclenchera le trigger
                $updateStmt = $pdo->prepare("
                    UPDATE orders 
                    SET status = 'cancelled'
                    WHERE id = ? 
                    AND user_id = ?
                    AND status = 'pending'
                ");
                $updateStmt->execute([$order_id, $user_id]);
                
                if ($updateStmt->rowCount() > 0) {
                    $pdo->commit();
                    $_SESSION['success_message'] = "Commande annulée avec succès";
                    
                    // Réactualiser les données
                    header("Location: commande_confirmation.php?order_id=$order_id");
                    exit;
                } else {
                    $pdo->rollBack();
                    $_SESSION['error_message'] = "Échec de l'annulation - la commande a peut-être déjà été traitée";
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $_SESSION['error_message'] = "Erreur technique: " . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = "Annulation impossible - Statut actuel: " . $orderInfo['status'];
        }
        
        header("Location: commande_confirmation.php?order_id=$order_id");
        exit;
    }
} catch (PDOException $e) {
    die("Erreur lors de la récupération des données: " . $e->getMessage());
}
?>



<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Commande - Fidele</title>
    <link rel="stylesheet" href="style/styleHeader.css">
    <link rel="stylesheet" href="style/footerStyle.css">
    <link rel="stylesheet" href="style/panierStyle.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
    <style>
        .confirmation-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .confirmation-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .confirmation-header h2 {
            color: #4a2c2a;
        }
        .order-info {
            background-color: #f9f9f9;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .order-items {
            margin-bottom: 30px;
        }
        .order-item {
            display: flex;
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        .order-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            margin-right: 15px;
        }
        .order-item-info {
            flex-grow: 1;
        }
        .return-button {
            background-color: #4a2c2a;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            display: block;
            margin: 0 auto;
            text-align: center;
            text-decoration: none;
            width: fit-content;
        }
        .cancel-button {
    background-color: #dc3545;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    margin-top: 15px;
    transition: background-color 0.3s;
}

.cancel-button:hover {
    background-color: #c82333;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 20px;
    border: 1px solid #c3e6cb;
}
    </style>
</head>
<body>
    <header style="position: static; background-color: #4a2c2a; padding: 15px 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" style="text-decoration: none;"><h1 id="logo" style="color: white; font-size: 50px; margin: 0;">fidele</h1></a>
            <a href="index.php" style="color: white; text-decoration: none;">Retour à l'accueil</a>
        </div>
    </header>
    
    <main class="confirmation-container">
        <div class="confirmation-header">
            <h2>Merci pour votre commande !</h2>
            <p>Votre commande a été passée avec succès et sera traitée prochainement.</p>
            <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['success_message'] ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="order-info">
            <h3>Détails de la commande</h3>
            <p><strong>Numéro de commande :</strong> <?= $order_id ?></p>
            <p><strong>Date :</strong> <?= $orderItems1['order_date'] ?></p>
            <p><strong>Statut :</strong> <?= sanitize($orderItems1['status']) ?></p>
            <p><strong>Montant total :</strong> <?= number_format($orderItems1['total_amount'], 2) ?> DA</p>

            <?php if ($orderItems1['status'] != 'Cancelled'): ?>
                <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette commande ?');">
                    <button type="submit" name="cancel_order" class="cancel-button" style="background-color: #dc3545; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; margin-top: 10px;">
                        Annuler la commande
                    </button>
                </form>
            <?php endif; ?>
        
        </div>
        
        <div class="order-items">
            <h3>Articles commandés</h3>
            <?php foreach ($orderItems as $item): ?>
                <div class="order-item">
                    <img src="<?= sanitize($item['image_path']) ?>" alt="<?= sanitize($item['product_name']) ?>">
                    <div class="order-item-info">
                        <h4><?= sanitize($item['product_name']) ?></h4>
                        <p>Quantité : <?= $item['quantity'] ?></p>
                        <p>Prix unitaire : <?= number_format($item['price'], 2) ?> DA</p>
                        <p>Sous-total : <?= number_format($item['item_subtotal'] , 2) ?> DA</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <a href="index.php" class="return-button">Continuer mes achats</a>
    </main>
    
    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-column">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="produits.php">Nos Produits</a></li>
                    <li><a href="about.php">À Propos</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Aide</h4>
                <ul>
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="livraison.php">Livraison</a></li>
                    <li><a href="cgv.php">CGV</a></li>
                    <li><a href="privacy.php">Confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Contact</h4>
                <p>Email: fideleKouba@fidele.com</p>
                <p>Tél: 0788987968</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Fidele. Tous droits réservés.</p>
        </div>
    </footer>
</body>
</html>