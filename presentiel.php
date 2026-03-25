<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Récupérer les trajets disponibles
$trajets = $conn->query("SELECT t.*, vd.nom as ville_depart, va.nom as ville_arrivee 
                         FROM trajets t
                         JOIN villes vd ON t.ville_depart_id = vd.id
                         JOIN villes va ON t.ville_arrivee_id = va.id
                         WHERE t.date_depart >= CURDATE() AND t.places_disponibles > 0
                         ORDER BY t.date_depart, t.heure_depart");

// Traitement de la réservation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reserver'])) {
    $conn->begin_transaction();
    
    try {
        // Générer référence unique
        $reference = 'PRES' . date('Ymd') . rand(1000, 9999);
        
        $trajet_id = intval($_POST['trajet_id']);
        $nom = mysqli_real_escape_string($conn, $_POST['nom']);
        $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
        $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
        $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
        $nombre_places = intval($_POST['nombre_places']);
        $montant_total = floatval($_POST['montant_total']);
        $mode_paiement = $_POST['mode_paiement'];
        
        // 1. Créer l'utilisateur
        $user_insert = "INSERT INTO utilisateurs (nom, prenom, telephone, email) VALUES (?, ?, ?, ?)";
        $user_stmt = $conn->prepare($user_insert);
        $user_stmt->bind_param("ssss", $nom, $prenom, $telephone, $email);
        $user_stmt->execute();
        $utilisateur_id = $conn->insert_id;
        
        // 2. Vérifier les places disponibles
        $places_check = $conn->query("SELECT places_disponibles FROM trajets WHERE id = $trajet_id");
        $trajet_data = $places_check->fetch_assoc();
        
        if($trajet_data['places_disponibles'] < $nombre_places) {
            throw new Exception("Plus de places disponibles");
        }
        
        // 3. Créer la réservation
        $reservation_insert = "INSERT INTO reservations 
                              (reference, utilisateur_id, trajet_id, nombre_places, 
                               montant_total, mode_paiement, statut_paiement, mode_reservation, code_qr) 
                              VALUES (?, ?, ?, ?, ?, ?, 'paye', 'agence', ?)";
        $reservation_stmt = $conn->prepare($reservation_insert);
        $reservation_stmt->bind_param("siiissss", $reference, $utilisateur_id, $trajet_id, 
                                     $nombre_places, $montant_total, $mode_paiement, $reference);
        $reservation_stmt->execute();
        
        // 4. Mettre à jour les places disponibles
        $conn->query("UPDATE trajets SET places_disponibles = places_disponibles - $nombre_places WHERE id = $trajet_id");
        
        $conn->commit();
        
        // Rediriger vers l'impression
        header("Location: ../client/ticket.php?ref=" . $reference);
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $error = "Erreur : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation présentiel - Administration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7fc;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 20px 30px;
        }

        .card-header h1 {
            font-size: 24px;
        }

        .card-header p {
            opacity: 0.9;
            margin-top: 5px;
        }

        .card-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #e67e22;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .price-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }

        .price-info .total {
            font-size: 28px;
            font-weight: bold;
            color: #e67e22;
        }

        .payment-options {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .payment-option {
            flex: 1;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .payment-option:hover {
            border-color: #e67e22;
        }

        .payment-option.selected {
            border-color: #e67e22;
            background: #fff3e0;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }

        .btn-submit:hover {
            background: #229954;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #e67e22;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>🏢 Réservation présentiel (Agence)</h1>
                <p>Enregistrer une réservation pour un client sur place</p>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="message error">❌ <?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($message): ?>
                    <div class="message success">✅ <?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" id="reservationForm">
                    <div class="form-group">
                        <label>Sélectionner le trajet *</label>
                        <select name="trajet_id" id="trajet_id" required onchange="updateInfo()">
                            <option value="">-- Choisissez un trajet --</option>
                            <?php while($t = $trajets->fetch_assoc()): ?>
                            <option value="<?php echo $t['id']; ?>" 
                                    data-prix="<?php echo $t['prix']; ?>"
                                    data-places="<?php echo $t['places_disponibles']; ?>"
                                    data-depart="<?php echo $t['ville_depart']; ?>"
                                    data-arrivee="<?php echo $t['ville_arrivee']; ?>"
                                    data-date="<?php echo $t['date_depart']; ?>"
                                    data-heure="<?php echo $t['heure_depart']; ?>">
                                <?php echo $t['ville_depart']; ?> → <?php echo $t['ville_arrivee']; ?> 
                                (<?php echo date('d/m/Y', strtotime($t['date_depart'])); ?> - <?php echo $t['heure_depart']; ?>)
                                - <?php echo number_format($t['prix'], 0, ',', ' '); ?> F
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div id="infoTrajet" style="display:none; background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
                        <p><strong>🚌 Trajet :</strong> <span id="trajet_depart"></span> → <span id="trajet_arrivee"></span></p>
                        <p><strong>📅 Date :</strong> <span id="trajet_date"></span> à <span id="trajet_heure"></span></p>
                        <p><strong>🪑 Places disponibles :</strong> <span id="trajet_places"></span></p>
                        <p><strong>💰 Prix unitaire :</strong> <span id="trajet_prix"></span> FCFA</p>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Nombre de places *</label>
                            <input type="number" name="nombre_places" id="nombre_places" min="1" max="10" value="1" required onchange="calculerTotal()">
                        </div>
                    </div>

                    <div class="price-info">
                        <p>Montant total à payer</p>
                        <div class="total" id="montant_total">0 FCFA</div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom du client *</label>
                            <input type="text" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label>Prénom du client *</label>
                            <input type="text" name="prenom" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Téléphone *</label>
                            <input type="tel" name="telephone" required placeholder="66 12 34 56">
                        </div>
                        <div class="form-group">
                            <label>Email (optionnel)</label>
                            <input type="email" name="email" placeholder="client@email.com">
                        </div>
                    </div>

                    <label><strong>Mode de paiement *</strong></label>
                    <div class="payment-options">
                        <div class="payment-option selected" onclick="selectPayment('especes', this)">
                            💵 Espèces
                        </div>
                        <div class="payment-option" onclick="selectPayment('airtel_money', this)">
                            📱 Airtel Money
                        </div>
                        <div class="payment-option" onclick="selectPayment('carte_bancaire', this)">
                            💳 Carte bancaire
                        </div>
                    </div>
                    <input type="hidden" name="mode_paiement" id="mode_paiement" value="especes">

                    <button type="submit" name="reserver" class="btn-submit">✅ Confirmer la réservation</button>
                </form>

                <a href="dashboard.php" class="back-link">← Retour au tableau de bord</a>
            </div>
        </div>
    </div>

    <script>
        let prixUnitaire = 0;
        let placesMax = 0;

        function updateInfo() {
            const select = document.getElementById('trajet_id');
            const selectedOption = select.options[select.selectedIndex];
            const infoDiv = document.getElementById('infoTrajet');
            
            if(select.value) {
                prixUnitaire = parseFloat(selectedOption.dataset.prix);
                placesMax = parseInt(selectedOption.dataset.places);
                
                document.getElementById('trajet_depart').innerText = selectedOption.dataset.depart;
                document.getElementById('trajet_arrivee').innerText = selectedOption.dataset.arrivee;
                document.getElementById('trajet_date').innerText = new Date(selectedOption.dataset.date).toLocaleDateString('fr-FR');
                document.getElementById('trajet_heure').innerText = selectedOption.dataset.heure;
                document.getElementById('trajet_places').innerText = placesMax;
                document.getElementById('trajet_prix').innerText = prixUnitaire.toLocaleString('fr-FR');
                
                infoDiv.style.display = 'block';
                
                const nbInput = document.getElementById('nombre_places');
                nbInput.max = placesMax;
                if(nbInput.value > placesMax) nbInput.value = placesMax;
                
                calculerTotal();
            } else {
                infoDiv.style.display = 'none';
                document.getElementById('montant_total').innerText = '0 FCFA';
            }
        }

        function calculerTotal() {
            const nb = parseInt(document.getElementById('nombre_places').value) || 0;
            const total = prixUnitaire * nb;
            document.getElementById('montant_total').innerHTML = total.toLocaleString('fr-FR') + ' FCFA';
            
            // Mettre à jour le champ hidden pour l'envoi
            const totalInput = document.createElement('input');
            totalInput.type = 'hidden';
            totalInput.name = 'montant_total';
            totalInput.value = total;
            const oldInput = document.querySelector('input[name="montant_total"]');
            if(oldInput) oldInput.remove();
            document.getElementById('reservationForm').appendChild(totalInput);
        }

        function selectPayment(mode, element) {
            document.getElementById('mode_paiement').value = mode;
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
        }
    </script>
</body>
</html>