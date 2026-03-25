<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $trajet_id = $_POST['trajet_id'];
    $nombre_places = $_POST['nombre_places'];
    
    // Récupérer les infos du trajet
    $query = "SELECT t.*, vd.nom as ville_depart, va.nom as ville_arrivee 
              FROM trajets t
              JOIN villes vd ON t.ville_depart_id = vd.id
              JOIN villes va ON t.ville_arrivee_id = va.id
              WHERE t.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $trajet_id);
    $stmt->execute();
    $trajet = $stmt->get_result()->fetch_assoc();
    
    $montant_total = $trajet['prix'] * $nombre_places;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement - VoyageExpress</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <h1>Finaliser la réservation</h1>
        
        <div class="resume-reservation">
            <h2>Résumé de votre réservation</h2>
            <p><strong>Trajet:</strong> <?php echo $trajet['ville_depart']; ?> → <?php echo $trajet['ville_arrivee']; ?></p>
            <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?></p>
            <p><strong>Heure:</strong> <?php echo $trajet['heure_depart']; ?></p>
            <p><strong>Nombre de places:</strong> <?php echo $nombre_places; ?></p>
            <p><strong>Prix unitaire:</strong> <?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</p>
            <p><strong>Montant total:</strong> <?php echo number_format($montant_total, 0, ',', ' '); ?> FCFA</p>
        </div>

        <form action="ticket.php" method="POST" class="form-paiement">
            <input type="hidden" name="trajet_id" value="<?php echo $trajet_id; ?>">
            <input type="hidden" name="nombre_places" value="<?php echo $nombre_places; ?>">
            <input type="hidden" name="montant_total" value="<?php echo $montant_total; ?>">
            
            <h2>Informations personnelles</h2>
            
            <div class="form-group">
                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom :</label>
                <input type="text" id="prenom" name="prenom" required>
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone :</label>
                <input type="tel" id="telephone" name="telephone" required>
            </div>

            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email">
            </div>

            <h2>Mode de paiement</h2>
            
            <div class="options-paiement">
                <label>
                    <input type="radio" name="mode_paiement" value="especes" checked>
                    Espèces (à bord)
                </label>
                <label>
                    <input type="radio" name="mode_paiement" value="mobile">
                    Mobile Money
                </label>
                <label>
                    <input type="radio" name="mode_paiement" value="carte">
                    Carte bancaire
                </label>
            </div>

            <button type="submit" class="btn-primary">Confirmer et payer</button>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>