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
    $trajet_id = $_POST['trajet_id'];
    $nombre_places = intval($_POST['nombre_places']);
    $montant_total = floatval($_POST['montant_total']);
    $prix_unitaire = floatval($_POST['prix_unitaire']);
    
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
    
    if(!$trajet || $trajet['places_disponibles'] < $nombre_places) {
        header("Location: recherche.php?error=places");
        exit();
    }
} else {
    header("Location: recherche.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser la réservation - VoyageExpress</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7fc; }
        header { background: #333; color: white; padding: 1rem 0; position: fixed; width: 100%; top: 0; z-index: 1000; }
        header .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: #e67e22; text-decoration: none; font-size: 24px; font-weight: bold; }
        nav ul { list-style: none; display: flex; }
        nav ul li { margin-left: 20px; }
        nav ul li a { color: white; text-decoration: none; }
        .container { max-width: 800px; margin: 100px auto 40px; padding: 0 20px; }
        .reservation-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .reservation-header { background: linear-gradient(135deg, #e67e22, #d35400); color: white; padding: 30px; text-align: center; }
        .reservation-body { padding: 30px; }
        .summary-section { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 30px; }
        .summary-section h2 { color: #e67e22; margin-bottom: 15px; font-size: 18px; border-left: 3px solid #e67e22; padding-left: 10px; }
        .summary-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
        .summary-row:last-child { border-bottom: none; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #e67e22; }
        .payment-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .payment-option { border: 2px solid #e0e0e0; border-radius: 12px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; background: white; }
        .payment-option:hover { border-color: #e67e22; transform: translateY(-3px); }
        .payment-option.selected { border-color: #e67e22; background: #fff3e0; }
        .payment-icon { font-size: 40px; margin-bottom: 10px; }
        .payment-name { font-weight: bold; margin-bottom: 5px; }
        .payment-desc { font-size: 11px; color: #999; }
        .payment-details { display: none; background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px; }
        .payment-details.active { display: block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .btn-confirm { width: 100%; background: #27ae60; color: white; padding: 15px; border: none; border-radius: 8px; font-size: 18px; font-weight: bold; cursor: pointer; transition: all 0.3s; }
        .btn-confirm:hover { background: #229954; transform: translateY(-2px); }
        footer { background: #333; color: white; text-align: center; padding: 20px; margin-top: 50px; }
        @media (max-width: 768px) { .payment-options { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo"><a href="../index.php">VoyageExpress</a></div>
            <nav><ul><li><a href="dashboard.php">MON COMPTE</a></li><li><a href="logout.php">DÉCONNEXION</a></li></ul></nav>
        </div>
    </header>

    <div class="container">
        <div class="reservation-card">
            <div class="reservation-header">
                <h1>📝 Finaliser votre réservation</h1>
                <p>Choisissez votre mode de paiement</p>
            </div>
            <div class="reservation-body">
                <div class="summary-section">
                    <h2>🚌 Détails du voyage</h2>
                    <div class="summary-row"><span>Trajet</span><span><strong><?php echo $trajet['ville_depart']; ?> → <?php echo $trajet['ville_arrivee']; ?></strong></span></div>
                    <div class="summary-row"><span>Date</span><span><?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?></span></div>
                    <div class="summary-row"><span>Heure</span><span><?php echo $trajet['heure_depart']; ?></span></div>
                    <div class="summary-row"><span>Nombre de places</span><span><?php echo $nombre_places; ?></span></div>
                    <div class="summary-row"><span>Prix unitaire</span><span><?php echo number_format($prix_unitaire, 0, ',', ' '); ?> FCFA</span></div>
                    <div class="summary-row"><span>Montant total</span><span><strong style="color:#e67e22;"><?php echo number_format($montant_total, 0, ',', ' '); ?> FCFA</strong></span></div>
                </div>

                <form action="confirmation.php" method="POST" id="paymentForm">
                    <input type="hidden" name="trajet_id" value="<?php echo $trajet_id; ?>">
                    <input type="hidden" name="nombre_places" value="<?php echo $nombre_places; ?>">
                    <input type="hidden" name="montant_total" value="<?php echo $montant_total; ?>">
                    <input type="hidden" name="prix_unitaire" value="<?php echo $prix_unitaire; ?>">
                    <input type="hidden" name="mode_paiement" id="mode_paiement" value="">
                    <input type="hidden" name="reference_paiement" id="reference_paiement" value="">
                    
                    <div class="summary-section">
                        <h2>💳 Mode de paiement</h2>
                        <div class="payment-options">
                            <div class="payment-option" onclick="selectPayment('airtel_money', this)">
                                <div class="payment-icon">📱</div>
                                <div class="payment-name">Airtel Money</div>
                                <div class="payment-desc">Paiement mobile</div>
                            </div>
                            <div class="payment-option" onclick="selectPayment('compte_bancaire', this)">
                                <div class="payment-icon">🏦</div>
                                <div class="payment-name">Compte Bancaire</div>
                                <div class="payment-desc">Virement bancaire</div>
                            </div>
                        </div>
                        
                        <div id="airtel_details" class="payment-details">
                            <h4 style="margin-bottom: 15px; color:#e67e22;">📱 Paiement par Airtel Money</h4>
                            <div class="form-group">
                                <label>Numéro Airtel Money *</label>
                                <input type="tel" id="airtel_number" pattern="[0-9]{8,9}">
                                <small style="color:#666;">Entrez votre numéro Airtel Money </small>
                            </div>
                            <div class="form-group">
                                <label>Code de transaction</label>
                                <input type="text" id="airtel_code" placeholder="Code reçu par SMS">
                                <small style="color:#666;">Entrez le code de confirmation reçu par SMS</small>
                            </div>
                            <div style="background:#fff3cd; padding:10px; border-radius:5px; margin-top:10px;">
                                <strong>📌 Instructions :</strong><br>
                                1. Composez *422# ou utilisez l'application Airtel Money<br>
                                2. Sélectionnez "Payer" et entrez le montant de <strong><?php echo number_format($montant_total, 0, ',', ' '); ?> FCFA</strong><br>
                                3. Entrez le numéro de l'agence: <strong>+235 66 12 34 56</strong><br>
                                4. Confirmez le paiement et entrez votre code PIN<br>
                                5. Saisissez le code de transaction reçu
                            </div>
                        </div>
                        
                        <div id="banque_details" class="payment-details">
                            <h4 style="margin-bottom: 15px; color:#e67e22;">🏦 Paiement par Virement Bancaire</h4>
                            <div class="form-group">
                                <label>Nom du titulaire du compte *</label>
                                <input type="text" id="nom_titulaire" placeholder="Nom complet">
                            </div>
                            <div class="form-group">
                                <label>Référence du virement *</label>
                                <input type="text" id="ref_virement" placeholder="Référence du virement">
                            </div>
                            <div style="background:#d1ecf1; padding:10px; border-radius:5px; margin-top:10px;">
                                <strong>🏦 Coordonnées bancaires :</strong><br>
                                <strong>Banque :</strong> Ecobank Tchad<br>
                                <strong>Nom du compte :</strong> VoyageExpress SARL<br>
                                <strong>Numéro de compte :</strong> 1234 5678 9012 3456<br>
                                <strong>IBAN :</strong> TD 1234 5678 9012 3456 7890<br>
                                <strong>SWIFT :</strong> ECOCTDND<br>
                                <strong>Montant à virer :</strong> <strong><?php echo number_format($montant_total, 0, ',', ' '); ?> FCFA</strong>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" onclick="validerPaiement()" class="btn-confirm"> Confirmer et payer</button>
                </form>
            </div>
        </div>
    </div>

    <footer><p>&copy; 2024 VoyageExpress - Tous droits réservés</p></footer>

    <script>
        let selectedPayment = '';
        let selectedElement = null;
        
        function selectPayment(mode, element) {
            selectedPayment = mode;
            
            // Retirer la classe selected de tous
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
            
            // Cacher tous les détails
            document.getElementById('airtel_details').classList.remove('active');
            document.getElementById('banque_details').classList.remove('active');
            
            // Afficher les détails correspondants
            if(mode === 'airtel_money') {
                document.getElementById('airtel_details').classList.add('active');
                document.getElementById('mode_paiement').value = 'airtel_money';
            } else if(mode === 'compte_bancaire') {
                document.getElementById('banque_details').classList.add('active');
                document.getElementById('mode_paiement').value = 'compte_bancaire';
            }
        }
        
        function validerPaiement() {
            if(!selectedPayment) {
                alert('Veuillez choisir un mode de paiement');
                return false;
            }
            
            let reference = '';
            
            if(selectedPayment === 'airtel_money') {
                let numero = document.getElementById('airtel_number').value;
                let code = document.getElementById('airtel_code').value;
                if(!numero) {
                    alert('Veuillez entrer votre numéro Airtel Money');
                    return false;
                }
                if(!code) {
                    alert('Veuillez entrer le code de transaction reçu par SMS');
                    return false;
                }
                reference = 'AM-' + numero + '-' + code;
            } else if(selectedPayment === 'compte_bancaire') {
                let nom = document.getElementById('nom_titulaire').value;
                let ref = document.getElementById('ref_virement').value;
                if(!nom) {
                    alert('Veuillez entrer le nom du titulaire du compte');
                    return false;
                }
                if(!ref) {
                    alert('Veuillez entrer la référence du virement');
                    return false;
                }
                reference = 'VIREMENT-' + ref;
            }
            
            document.getElementById('reference_paiement').value = reference;
            document.getElementById('paymentForm').submit();
        }
    </script>
</body>
</html>