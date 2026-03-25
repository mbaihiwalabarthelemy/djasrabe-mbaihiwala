<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$ref = isset($_GET['ref']) ? $_GET['ref'] : '';

if(!$ref) {
    header("Location: mes_reservations.php");
    exit();
}

// Vérifier que la réservation appartient au client
$query = "SELECT r.*, t.places_disponibles, t.id as trajet_id 
          FROM reservations r 
          JOIN trajets t ON r.trajet_id = t.id 
          WHERE r.reference = ? AND r.client_id = ? AND r.statut_paiement = 'en_attente'";
$stmt = $conn->prepare($query);
$stmt->bind_param("si", $ref, $_SESSION['client_id']);
$stmt->execute();
$reservation = $stmt->get_result()->fetch_assoc();

if(!$reservation) {
    header("Location: mes_reservations.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_annulation'])) {
    $conn->begin_transaction();
    
    try {
        // Mettre à jour le statut de la réservation
        $update_res = "UPDATE reservations SET statut_paiement = 'annule' WHERE reference = ?";
        $stmt = $conn->prepare($update_res);
        $stmt->bind_param("s", $ref);
        $stmt->execute();
        
        // Remettre les places disponibles
        $update_places = "UPDATE trajets SET places_disponibles = places_disponibles + ? WHERE id = ?";
        $stmt = $conn->prepare($update_places);
        $stmt->bind_param("ii", $reservation['nombre_places'], $reservation['trajet_id']);
        $stmt->execute();
        
        $conn->commit();
        
        header("Location: mes_reservations.php?annule=success");
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $error = "Erreur lors de l'annulation";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Annuler une réservation - VoyageExpress</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7fc;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .cancel-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        .cancel-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .cancel-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        h2 { color: #e74c3c; margin-bottom: 15px; }
        p { color: #666; margin-bottom: 20px; line-height: 1.6; }
        .reservation-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .btn-confirm {
            background: #e74c3c;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-cancel {
            background: #95a5a6;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-confirm:hover { background: #c0392b; }
        .btn-cancel:hover { background: #7f8c8d; }
    </style>
</head>
<body>
    <div class="cancel-container">
        <div class="cancel-card">
            <div class="cancel-icon">❌</div>
            <h2>Annuler la réservation</h2>
            <p>Êtes-vous sûr de vouloir annuler cette réservation ?</p>
            
            <div class="reservation-info">
                <p><strong>Référence :</strong> <?php echo $reservation['reference']; ?></p>
                <p><strong>Montant :</strong> <?php echo number_format($reservation['montant_total'], 0, ',', ' '); ?> FCFA</p>
                <p><strong>Places :</strong> <?php echo $reservation['nombre_places']; ?> place(s)</p>
            </div>
            
            <?php if(isset($error)): ?>
                <div style="color: red; margin-bottom: 15px;">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="buttons">
                <form method="POST">
                    <button type="submit" name="confirm_annulation" class="btn-confirm">Oui, annuler</button>
                </form>
                <a href="mes_reservations.php" class="btn-cancel">Non, retour</a>
            </div>
        </div>
    </div>
</body>
</html>