<?php
// Inclure le fichier de configuration de la base de données
require_once 'config/db.php';

// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit;
}

// Récupérer les données JSON envoyées via POST
$data = json_decode(file_get_contents('php://input'), true);
$cart_item_id = isset($data['cart_item_id']) ? intval($data['cart_item_id']) : 0;
$quantity = isset($data['quantity']) ? intval($data['quantity']) : 0;
$user_id = $_SESSION['user_id'];

// Valider les données
if ($cart_item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID d\'article de panier invalide']);
    exit;
}
if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantité invalide']);
    exit;
}

try {
    // Vérifier que l'élément du panier appartient bien à l'utilisateur actuel
    $stmt = $pdo->prepare("
        SELECT ci.*, p.stock 
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.id = ? AND ci.user_id = ?
    ");
    $stmt->execute([$cart_item_id, $user_id]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        echo json_encode(['success' => false, 'message' => 'Article de panier non trouvé ou non autorisé']);
        exit;
    }
    
    
    
    // Mettre à jour la quantité
    $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$quantity, $cart_item_id, $user_id]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}