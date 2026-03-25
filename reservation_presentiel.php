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
        $email = isset($_POST['email']) && !empty($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : null;
        $nombre_places = intval($_POST['nombre_places']);
        $montant_total = floatval($_POST['montant_total']);
        $mode_paiement = $_POST['mode_paiement'];
        
        // 1. Vérifier si l'utilisateur existe déjà par téléphone ou email
        $utilisateur_id = null;
        
        // Chercher par téléphone d'abord
        if($telephone) {
            $check_user = $conn->query("SELECT id FROM utilisateurs WHERE telephone = '$telephone'");
            if($check_user->num_rows > 0) {
                $user = $check_user->fetch_assoc();
                $utilisateur_id = $user['id'];
            }
        }
        
        // Si pas trouvé par téléphone, chercher par email
        if(!$utilisateur_id && $email) {
            $check_user = $conn->query("SELECT id FROM utilisateurs WHERE email = '$email'");
            if($check_user->num_rows > 0) {
                $user = $check_user->fetch_assoc();
                $utilisateur_id = $user['id'];
            }
        }
        
        // Si l'utilisateur n'existe pas, le créer
        if(!$utilisateur_id) {
            // Vérifier si l'email existe déjà (pour éviter l'erreur duplicate)
            if($email) {
                $check_email = $conn->query("SELECT id FROM utilisateurs WHERE email = '$email'");
                if($check_email->num_rows > 0) {
                    // Si l'email existe, on l'utilise sans créer
                    $user = $check_email->fetch_assoc();
                    $utilisateur_id = $user['id'];
                }
            }
        }
        
        // Si toujours pas d'utilisateur, on en crée un nouveau
        if(!$utilisateur_id) {
            if($email) {
                $user_insert = "INSERT INTO utilisateurs (nom, prenom, telephone, email) VALUES (?, ?, ?, ?)";
                $user_stmt = $conn->prepare($user_insert);
                $user_stmt->bind_param("ssss", $nom, $prenom, $telephone, $email);
            } else {
                $user_insert = "INSERT INTO utilisateurs (nom, prenom, telephone) VALUES (?, ?, ?)";
                $user_stmt = $conn->prepare($user_insert);
                $user_stmt->bind_param("sss", $nom, $prenom, $telephone);
            }
            $user_stmt->execute();
            $utilisateur_id = $conn->insert_id;
        }
        
        // 2. Vérifier les places disponibles
        $places_check = $conn->query("SELECT places_disponibles FROM trajets WHERE id = $trajet_id");
        $trajet_data = $places_check->fetch_assoc();
        
        if(!$trajet_data || $trajet_data['places_disponibles'] < $nombre_places) {
            throw new Exception("Plus de places disponibles");
        }
        
        // 3. Créer la réservation
        $reservation_insert = "INSERT INTO reservations 
                              (reference, utilisateur_id, trajet_id, nombre_places, 
                               montant_total, mode_paiement, statut_paiement, mode_reservation) 
                              VALUES (?, ?, ?, ?, ?, ?, 'paye', 'agence')";
        $reservation_stmt = $conn->prepare($reservation_insert);
        $reservation_stmt->bind_param("siiiss", $reference, $utilisateur_id, $trajet_id, 
                                     $nombre_places, $montant_total, $mode_paiement);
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
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: white; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #e67e22, #d35400); color: white; padding: 20px 25px; text-align: center; }
        .card-header h1 { font-size: 24px; margin-bottom: 5px; }
        .card-header p { font-size: 13px; opacity: 0.9; }
        .card-body { padding: 25px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #555; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group select, .form-group input { width: 100%; padding: 10px 14px; border: 2px solid #e8eef2; border-radius: 14px; font-size: 14px; transition: all 0.3s; }
        .form-group select:focus, .form-group input:focus { outline: none; border-color: #e67e22; box-shadow: 0 0 0 3px rgba(230,126,34,0.1); }
        .info-trajet { background: #fef9e6; padding: 12px 15px; border-radius: 14px; margin-bottom: 20px; border-left: 4px solid #e67e22; display: none; }
        .info-trajet p { margin: 5px 0; font-size: 13px; }
        .info-trajet strong { color: #e67e22; }
        .price-info { background: #e8f5e9; padding: 12px 15px; border-radius: 14px; margin: 15px 0; display: flex; justify-content: space-between; align-items: center; }
        .price-info .total { font-size: 22px; font-weight: bold; color: #e67e22; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .payment-options { display: flex; gap: 12px; margin: 15px 0 20px 0; }
        .payment-option { flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 14px; text-align: center; cursor: pointer; transition: all 0.3s; background: white; }
        .payment-option:hover { border-color: #e67e22; transform: translateY(-2px); }
        .payment-option.selected { border-color: #e67e22; background: #fff3e0; }
        .btn-submit { width: 100%; padding: 12px; background: #27ae60; color: white; border: none; border-radius: 14px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 10px; transition: all 0.3s; }
        .btn-submit:hover { background: #229954; transform: translateY(-2px); }
        .message { padding: 10px 15px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; }
        .message.error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .back-link { display: inline-block; margin-top: 15px; color: #e67e22; text-decoration: none; text-align: center; width: 100%; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; gap: 0; } .payment-options { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>🏢 Réservation présentiel</h1>
                <p>Enregistrer une réservation pour un client sur place</p>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" id="reservationForm">
                    <div class="form-group">
                        <label>🚌 Sélectionner un trajet</label>
                        <select name="trajet_id" id="trajet_id" required onchange="updateInfo()">
                            <option value="">-- Choisissez un trajet --</option>
                            <?php if($trajets && $trajets->num_rows > 0): ?>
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
                                </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="" disabled>Aucun trajet disponible</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div id="infoTrajet" class="info-trajet">
                        <p><strong>📍 Trajet :</strong> <span id="trajet_depart"></span> → <span id="trajet_arrivee"></span></p>
                        <p><strong>📅 Date :</strong> <span id="trajet_date"></span> à <span id="trajet_heure"></span></p>
                        <p><strong>🪑 Places disponibles :</strong> <span id="trajet_places"></span></p>
                        <p><strong>💰 Prix unitaire :</strong> <span id="trajet_prix"></span> FCFA</p>
                    </div>

                    <div class="form-group">
                        <label>👥 Nombre de places</label>
                        <input type="number" name="nombre_places" id="nombre_places" min="1" max="10" value="1" required onchange="calculerTotal()">
                    </div>

                    <div class="price-info">
                        <span>💰 Montant total</span>
                        <span class="total" id="montant_total_affichage">0 FCFA</span>
                    </div>
                    <input type="hidden" name="montant_total" id="montant_total_hidden" value="0">

                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 Nom</label>
                            <input type="text" name="nom" required placeholder="Nom du client">
                        </div>
                        <div class="form-group">
                            <label>👤 Prénom</label>
                            <input type="text" name="prenom" required placeholder="Prénom du client">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>📞 Téléphone</label>
                            <input type="tel" name="telephone" required placeholder="66 12 34 56">
                        </div>
                        <div class="form-group">
                            <label>✉️ Email <span style="color:#999; font-size:10px;">(optionnel)</span></label>
                            <input type="email" name="email" placeholder="client@email.com">
                        </div>
                    </div>

                    <label>💳 Mode de paiement</label>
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
            
            if(select.value && selectedOption.dataset.prix) {
                prixUnitaire = parseFloat(selectedOption.dataset.prix);
                placesMax = parseInt(selectedOption.dataset.places);
                
                document.getElementById('trajet_depart').innerText = selectedOption.dataset.depart || '-';
                document.getElementById('trajet_arrivee').innerText = selectedOption.dataset.arrivee || '-';
                document.getElementById('trajet_date').innerText = selectedOption.dataset.date ? new Date(selectedOption.dataset.date).toLocaleDateString('fr-FR') : '-';
                document.getElementById('trajet_heure').innerText = selectedOption.dataset.heure || '-';
                document.getElementById('trajet_places').innerText = placesMax || '0';
                document.getElementById('trajet_prix').innerText = prixUnitaire.toLocaleString('fr-FR') || '0';
                
                infoDiv.style.display = 'block';
                
                const nbInput = document.getElementById('nombre_places');
                nbInput.max = placesMax;
                if(parseInt(nbInput.value) > placesMax) nbInput.value = placesMax;
                
                calculerTotal();
            } else {
                infoDiv.style.display = 'none';
                document.getElementById('montant_total_affichage').innerHTML = '0 FCFA';
                document.getElementById('montant_total_hidden').value = '0';
                prixUnitaire = 0;
            }
        }

        function calculerTotal() {
            const nb = parseInt(document.getElementById('nombre_places').value) || 0;
            const total = prixUnitaire * nb;
            document.getElementById('montant_total_affichage').innerHTML = total.toLocaleString('fr-FR') + ' FCFA';
            document.getElementById('montant_total_hidden').value = total;
        }

        function selectPayment(mode, element) {
            document.getElementById('mode_paiement').value = mode;
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            const select = document.getElementById('trajet_id');
            if(select.value) updateInfo();
        });
    </script>
</body>
</html>