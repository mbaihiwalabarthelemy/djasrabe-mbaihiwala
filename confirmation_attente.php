<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$ref = isset($_GET['ref']) ? $_GET['ref'] : '';

if(!$ref) {
    header("Location: recherche.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$query = "SELECT r.*, t.date_depart, t.heure_depart, 
          vd.nom as ville_depart, va.nom as ville_arrivee
          FROM reservations r
          JOIN trajets t ON r.trajet_id = t.id
          JOIN villes vd ON t.ville_depart_id = vd.id
          JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE r.reference = ? AND r.client_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("si", $ref, $_SESSION['client_id']);
$stmt->execute();
$reservation = $stmt->get_result()->fetch_assoc();

if(!$reservation) {
    header("Location: recherche.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation en attente - VoyageExpress</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7fc; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .confirmation-card {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin: 20px;
        }
        .icon { font-size: 80px; margin-bottom: 20px; }
        h1 { color: #e67e22; margin-bottom: 15px; }
        .reference { background: #f8f9fa; padding: 10px; border-radius: 8px; font-family: monospace; font-size: 18px; margin: 20px 0; }
        .info { background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: left; }
        .info p { margin: 8px 0; }
        .btn-home { display: inline-block; background: #e67e22; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; margin-top: 20px; }
        .status { display: inline-block; padding: 5px 15px; background: #fff3cd; color: #856404; border-radius: 20px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="confirmation-card">
        <div class="icon">⏳</div>
        <h1>Réservation en attente</h1>
        <p>Votre réservation a été enregistrée avec succès !</p>
        
        <div class="reference">
            <strong>Référence :</strong> <?php echo $reservation['reference']; ?>
        </div>
        
        <div class="info">
            <p><strong>📌 Détails du voyage :</strong></p>
            <p>📍 <?php echo $reservation['ville_depart']; ?> → <?php echo $reservation['ville_arrivee']; ?></p>
            <p>📅 <?php echo date('d/m/Y', strtotime($reservation['date_depart'])); ?> à <?php echo $reservation['heure_depart']; ?></p>
            <p>👥 <?php echo $reservation['nombre_places']; ?> place(s)</p>
            <p>💰 Montant: <?php echo number_format($reservation['montant_total'], 0, ',', ' '); ?> FCFA</p>
            <p>💳 Paiement: <?php echo $reservation['mode_paiement'] == 'airtel_money' ? 'Airtel Money' : 'Virement bancaire'; ?></p>
            <p>🆔 Référence paiement: <?php echo $reservation['reference_paiement']; ?></p>
        </div>
        
        <div class="status">⏳ En attente de confirmation</div>
        
        <p style="margin-top: 20px; color: #666; font-size: 14px;">
            Votre réservation sera confirmée après validation de votre paiement.<br>
            Vous recevrez une notification dès que votre paiement sera confirmé.
        </p>
        
        <a href="dashboard.php" class="btn-home">Voir mes réservations</a>
    </div>
</body>
</html>