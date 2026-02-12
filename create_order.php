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
$user_id=$_SESSION['user_id'];



try {
    // Préparation de l'appel à la procédure stockée
    $stmt = $pdo->prepare("CALL FinalizeOrder(?, @order_id, @success, @message)");
    $stmt->execute([$user_id]);
    
    // Récupération des résultats
    $result = $pdo->query("SELECT @order_id as order_id, @success as success, @message as message")->fetch(PDO::FETCH_ASSOC);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'order_id' => $result['order_id'],
            'message' => $result['message']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du traitement de la commande: ' . $e->getMessage()
    ]);
}
?>