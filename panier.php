<?php
// Inclure le fichier de configuration de la base de données
require_once 'config/db.php';

// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Récupérer le contenu du panier depuis la base de données
try {
    $stmt = $pdo->prepare("
        SELECT ci.id as cart_item_id, ci.quantity, p.id as product_id, p.name, p.price, p.image_path, p.description 
        FROM cart_items ci 
        JOIN products p ON ci.product_id = p.id 
        WHERE ci.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cartItems = $stmt->fetchAll();
    
    // Calculer le sous-total
    $subtotal = 0;
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    // Pour l'instant, le total est égal au sous-total (pas de frais supplémentaires)
    $total = $subtotal;
    
} catch (PDOException $e) {
    die("Erreur lors de la récupération du panier: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre Panier - Fidele</title>
    <link rel="stylesheet" href="style/styleHeader.css">
    <link rel="stylesheet" href="style/footerStyle.css">
    <link rel="stylesheet" href="style/panierStyle.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cookie&family=Italianno&display=swap" rel="stylesheet">
</head>
<body>
    <header style="position: static; background-color: #4a2c2a; padding: 15px 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" style="text-decoration: none;"><h1 id="logo" style="color: white; font-size: 50px; margin: 0;">fidele</h1></a>
            <a href="index.php" style="color: white; text-decoration: none;">Retour à l'accueil</a>
        </div>
    </header>
    
    <main class="cart-page-main">
        <h2>Votre Panier</h2>
        
        <div class="cart-container">
            <div id="cart-items-container">
                <?php if (count($cartItems) === 0): ?>
                    <p id="empty-cart-message" style="text-align: center; padding: 30px; color: #555;">Votre panier est vide.</p>
                <?php else: ?>
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item" data-id="<?= $item['product_id'] ?>" data-cart-id="<?= $item['cart_item_id'] ?>">
                            <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-img">
                            <div class="cart-item-details">
                                <h4><?= htmlspecialchars($item['name']) ?></h4>
                                <p class="item-price"><?= $item['price'] ?> DA</p>
                            </div>
                            <div class="cart-item-quantity">
                                <button data-action="decrease" aria-label="Diminuer quantité">-</button>
                                <input type="number" value="<?= $item['quantity'] ?>" min="1" readonly>
                                <button data-action="increase" aria-label="Augmenter quantité">+</button>
                            </div>
                            <div class="cart-item-total">
                                <?= number_format($item['price'] * $item['quantity'], 2) ?> DA
                            </div>
                            <div class="cart-item-remove">
                                <button data-action="remove" aria-label="Supprimer article">&times;</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="cart-summary">
                <h3>Récapitulatif</h3>
                <div class="summary-line">
                    <span>Sous-total :</span>
                    <span id="cart-subtotal"><?= number_format($subtotal, 2) ?> DA</span>
                </div>
                <div class="summary-line total">
                    <span>Total :</span>
                    <span id="cart-total"><?= number_format($total, 2) ?> DA</span>
                </div>
                <button class="checkout-button" <?= count($cartItems) === 0 ? 'disabled' : '' ?>>Passer la commande</button>
            </div>
        </div>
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
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const cartItemsContainer = document.getElementById('cart-items-container');
        const emptyCartMessage = document.getElementById('empty-cart-message');
        const cartSubtotalElement = document.getElementById('cart-subtotal');
        const cartTotalElement = document.getElementById('cart-total');
        const checkoutButton = document.querySelector('.checkout-button');
        
        // Événements pour les boutons de modification de quantité et suppression
        function addCartItemEventListeners() {
            const cartItemElements = document.querySelectorAll('.cart-item');
            
            cartItemElements.forEach(itemElement => {
                const productId = itemElement.dataset.id;
                const cartItemId = itemElement.dataset.cartId;
                const quantityInput = itemElement.querySelector('.cart-item-quantity input');
                const currentQuantity = parseInt(quantityInput.value);
                
                const decreaseBtn = itemElement.querySelector('button[data-action="decrease"]');
                const increaseBtn = itemElement.querySelector('button[data-action="increase"]');
                const removeBtn = itemElement.querySelector('button[data-action="remove"]');
                
                if (decreaseBtn) {
                    decreaseBtn.addEventListener('click', () => {
                        if (currentQuantity > 1) {
                            updateCartItemQuantity(cartItemId, currentQuantity - 1);
                        } else {
                            if (confirm(`Voulez-vous supprimer "${itemElement.querySelector('h4').textContent}" du panier ?`)) {
                                removeCartItem(cartItemId);
                            }
                        }
                    });
                }
                
                if (increaseBtn) {
                    increaseBtn.addEventListener('click', () => {
                        updateCartItemQuantity(cartItemId, currentQuantity + 1);
                    });
                }
                
                if (removeBtn) {
                    removeBtn.addEventListener('click', () => {
                        if (confirm(`Voulez-vous supprimer "${itemElement.querySelector('h4').textContent}" du panier ?`)) {
                            removeCartItem(cartItemId);
                        }
                    });
                }
            });
        }
        
        // Fonction pour mettre à jour la quantité d'un article dans le panier
        function updateCartItemQuantity(cartItemId, newQuantity) {
            if (newQuantity < 1) return;
            
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    cart_item_id: cartItemId,
                    quantity: newQuantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload(); // Recharger la page pour afficher les mises à jour
                } else {
                    alert(data.message || 'Erreur lors de la mise à jour du panier');
                }
            });
        }
        
        // Fonction pour supprimer un article du panier
        function removeCartItem(cartItemId) {
            fetch('remove_from_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    cart_item_id: cartItemId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload(); // Recharger la page pour afficher les mises à jour
                } else {
                    alert(data.message || 'Erreur lors de la suppression de l\'article');
                }
            });
        }
        
        // Gestion du bouton "Passer la commande"
        if (checkoutButton) {
            checkoutButton.addEventListener('click', () => {
                fetch('create_order.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Votre commande a été passée avec succès !');
                        window.location.href = 'commande_confirmation.php?order_id=' + data.order_id;
                    } else {
                        alert(data.message || 'Erreur lors de la création de la commande');
                    }
                });
            });
        }
        
        // Initialisation des écouteurs d'événements
        addCartItemEventListeners();
    });
    </script>
</body>
</html>