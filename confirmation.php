<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn->begin_transaction();
    
    try {
        // Générer référence unique
        $reference = 'VGE' . date('Ymd') . rand(1000, 9999);
        
        $trajet_id = $_POST['trajet_id'];
        $client_id = $_SESSION['client_id'];
        $nombre_places = intval($_POST['nombre_places']);
        $montant_total = floatval($_POST['montant_total']);
        $mode_paiement = $_POST['mode_paiement'];
        $reference_paiement = $_POST['reference_paiement'];
        
        // Vérifier les places
        $places_check = "SELECT places_disponibles FROM trajets WHERE id = ?";
        $places_stmt = $conn->prepare($places_check);
        $places_stmt->bind_param("i", $trajet_id);
        $places_stmt->execute();
        $trajet_data = $places_stmt->get_result()->fetch_assoc();
        
        if($trajet_data['places_disponibles'] < $nombre_places) {
            throw new Exception("Plus de places disponibles");
        }
        
        // Créer la réservation avec les infos de paiement
        $reservation_insert = "INSERT INTO reservations 
                              (reference, client_id, trajet_id, nombre_places, 
                               montant_total, mode_paiement, reference_paiement, statut_paiement, mode_reservation, code_qr) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', 'en_ligne', ?)";
        $reservation_stmt = $conn->prepare($reservation_insert);
        $reservation_stmt->bind_param("siiissss", $reference, $client_id, $trajet_id, 
                                     $nombre_places, $montant_total, $mode_paiement, $reference_paiement, $reference);
        $reservation_stmt->execute();
        
        // Mettre à jour les places
        $update_places = "UPDATE trajets SET places_disponibles = places_disponibles - ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_places);
        $update_stmt->bind_param("ii", $nombre_places, $trajet_id);
        $update_stmt->execute();
        
        $conn->commit();
        
        // Rediriger vers la page d'attente de confirmation
        header("Location: confirmation_attente.php?ref=" . $reference);
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        header("Location: erreur.php?msg=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: recherche.php");
    exit();
}
?>