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
$user_id = $_SESSION['user_id'];

// Valider les données
if ($cart_item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID d\'article de panier invalide']);
    exit;
}

try {
    // Vérifier que l'élément du panier appartient bien à l'utilisateur actuel
    $stmt = $pdo->prepare("SELECT * FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_item_id, $user_id]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        echo json_encode(['success' => false, 'message' => 'Article de panier non trouvé ou non autorisé']);
        exit;
    }
    
    // Supprimer l'article du panier
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_item_id, $user_id]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}