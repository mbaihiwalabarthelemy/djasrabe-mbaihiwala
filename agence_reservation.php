<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['agence_id'])) {
    header("Location: agence_login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$agence_id = $_SESSION['agence_id'];
$agence_nom = $_SESSION['agence_nom'];
$agence_ville = $_SESSION['agence_ville'];
$agence_code = $_SESSION['agence_code'];

// Récupérer l'ID de la ville de l'agence
$ville_query = "SELECT id FROM villes WHERE nom = ?";
$ville_stmt = $conn->prepare($ville_query);
$ville_stmt->bind_param("s", $agence_ville);
$ville_stmt->execute();
$ville_result = $ville_stmt->get_result();
$ville = $ville_result->fetch_assoc();
$ville_depart_id = $ville['id'];

// Récupérer les villes d'arrivée
$villes_arrivee = $conn->query("SELECT * FROM villes WHERE id != $ville_depart_id ORDER BY nom");

// Variables pour la recherche
$trajets_disponibles = null;
$search_message = '';

// Traitement de la recherche
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['rechercher'])) {
    $ville_arrivee_id = $_POST['ville_arrivee'];
    $date_depart = $_POST['date_depart'];
    
    if(empty($ville_arrivee_id) || empty($date_depart)) {
        $search_message = '<div class="error-message">Veuillez sélectionner une destination et une date</div>';
    } else {
        $trajets_query = "SELECT t.*, va.nom as ville_arrivee 
                          FROM trajets t
                          JOIN villes va ON t.ville_arrivee_id = va.id
                          WHERE t.ville_depart_id = ? 
                          AND t.ville_arrivee_id = ?
                          AND t.date_depart = ?
                          AND t.places_disponibles > 0
                          ORDER BY t.heure_depart";
        $stmt = $conn->prepare($trajets_query);
        $stmt->bind_param("iis", $ville_depart_id, $ville_arrivee_id, $date_depart);
        $stmt->execute();
        $trajets_disponibles = $stmt->get_result();
        
        if($trajets_disponibles->num_rows == 0) {
            $search_message = '<div class="info-message">Aucun trajet disponible pour cette destination et cette date</div>';
        }
    }
}

// Traitement de la réservation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirmer_reservation'])) {
    $conn->begin_transaction();
    
    try {
        // Générer référence unique
        $reference = 'AGE' . date('Ymd') . rand(1000, 9999);
        
        // Récupérer les données
        $trajet_id = $_POST['trajet_id'];
        $nom = mysqli_real_escape_string($conn, $_POST['nom']);
        $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
        $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
        $nombre_places = intval($_POST['nombre_places']);
        $montant_total = floatval($_POST['montant_total']);
        
        // 1. Vérifier si l'utilisateur existe déjà
        $user_check = "SELECT id FROM utilisateurs WHERE telephone = ?";
        $user_stmt = $conn->prepare($user_check);
        $user_stmt->bind_param("s", $telephone);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        
        if($user_result->num_rows > 0) {
            $utilisateur = $user_result->fetch_assoc();
            $utilisateur_id = $utilisateur['id'];
        } else {
            // Créer nouvel utilisateur
            $user_insert = "INSERT INTO utilisateurs (nom, prenom, telephone) VALUES (?, ?, ?)";
            $user_stmt = $conn->prepare($user_insert);
            $user_stmt->bind_param("sss", $nom, $prenom, $telephone);
            $user_stmt->execute();
            $utilisateur_id = $conn->insert_id;
        }
        
        // 2. Vérifier les places disponibles
        $places_check = "SELECT places_disponibles FROM trajets WHERE id = ?";
        $places_stmt = $conn->prepare($places_check);
        $places_stmt->bind_param("i", $trajet_id);
        $places_stmt->execute();
        $places_result = $places_stmt->get_result();
        $trajet_data = $places_result->fetch_assoc();
        
        if($trajet_data['places_disponibles'] < $nombre_places) {
            throw new Exception("Plus de places disponibles");
        }
        
        // 3. Créer la réservation
        $reservation_insert = "INSERT INTO reservations 
                              (reference, utilisateur_id, trajet_id, nombre_places, 
                               montant_total, statut_paiement, mode_reservation, code_qr) 
                              VALUES (?, ?, ?, ?, ?, 'paye', 'agence', ?)";
        $reservation_stmt = $conn->prepare($reservation_insert);
        $reservation_stmt->bind_param("siiids", $reference, $utilisateur_id, $trajet_id, 
                                     $nombre_places, $montant_total, $reference);
        $reservation_stmt->execute();
        $reservation_id = $conn->insert_id;
        
        // 4. Mettre à jour les places disponibles
        $update_places = "UPDATE trajets SET places_disponibles = places_disponibles - ? 
                         WHERE id = ?";
        $update_stmt = $conn->prepare($update_places);
        $update_stmt->bind_param("ii", $nombre_places, $trajet_id);
        $update_stmt->execute();
        
        $conn->commit();
        
        // Rediriger vers l'impression
        header("Location: agence_impression.php?ref=" . $reference . "&success=1");
        exit();
        
    } catch(Exception $e) {
        $conn->rollback();
        $error_message = "Erreur lors de la réservation : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle réservation - <?php echo $agence_nom; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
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

        .dashboard {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #1a2634 100%);
            color: white;
            padding: 30px 20px;
            position: fixed;
            width: 280px;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            text-align: center;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 30px;
        }

        .sidebar-header h2 {
            color: #e67e22;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .agence-badge {
            background: rgba(230, 126, 34, 0.2);
            padding: 15px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .agence-badge h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .agence-badge p {
            color: #e67e22;
            font-weight: bold;
            font-size: 14px;
        }

        .sidebar nav ul {
            list-style: none;
        }

        .sidebar nav li {
            margin-bottom: 5px;
        }

        .sidebar nav a {
            color: #ecf0f1;
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 10px;
            transition: all 0.3s;
            font-size: 15px;
        }

        .sidebar nav a:hover, .sidebar nav a.active {
            background: #e67e22;
            color: white;
            transform: translateX(5px);
        }

        .sidebar-footer {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .logout-btn {
            display: block;
            padding: 12px;
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            text-decoration: none;
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #e74c3c;
            color: white;
        }

        /* Main Content */
        .main-content {
            grid-column: 2;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .header h1 span {
            color: #e67e22;
        }

        .search-section, .reservation-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .search-section h2, .reservation-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e67e22;
            display: inline-block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            color: #666;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input, .form-group select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #e67e22;
        }

        .btn-search, .btn-confirm {
            background: #e67e22;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-search:hover, .btn-confirm:hover {
            background: #d35400;
        }

        .trajets-list {
            margin-top: 20px;
        }

        .trajet-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }

        .trajet-card:hover {
            border-color: #e67e22;
            box-shadow: 0 5px 15px rgba(230,126,34,0.1);
        }

        .trajet-info h3 {
            color: #e67e22;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .trajet-info p {
            margin: 5px 0;
            color: #666;
        }

        .btn-select {
            background: #27ae60;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-select:hover {
            background: #229954;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #721c24;
        }

        .info-message {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #0c5460;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #155724;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            width: 90%;
            max-width: 500px;
            border-radius: 15px;
            padding: 30px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-content h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 22px;
        }

        .modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-cancel {
            background: #95a5a6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-cancel:hover {
            background: #7f8c8d;
        }

        @media (max-width: 1024px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            .sidebar {
                display: none;
            }
            .main-content {
                grid-column: 1;
            }
        }

        @media (max-width: 768px) {
            .trajet-card {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            .btn-select {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>VoyageExpress</h2>
                <div class="agence-badge">
                    <h3><?php echo $agence_nom; ?></h3>
                    <p>Code: <?php echo $agence_code; ?></p>
                    <p style="color:#fff; font-size:12px;">📍 <?php echo $agence_ville; ?></p>
                </div>
            </div>
            <nav>
                <ul>
                    <li><a href="agence_dashboard.php">📊 Tableau de bord</a></li>
                    <li><a href="agence_reservation.php" class="active">➕ Nouvelle réservation</a></li>
                    <li><a href="agence_trajets.php">🚌 Trajets disponibles</a></li>
                    <li><a href="agence_historique.php">📋 Historique</a></li>
                    <li><a href="agence_impression.php">🖨️ Imprimer ticket</a></li>
                </ul>
            </nav>
            <div class="sidebar-footer">
                <a href="agence_logout.php" class="logout-btn">🚪 Déconnexion</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>➕ Nouvelle réservation - <span><?php echo $agence_nom; ?></span></h1>
                <div><?php echo date('d/m/Y H:i'); ?></div>
            </div>

            <?php if(isset($error_message)): ?>
                <div class="error-message">❌ <?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php echo $search_message; ?>

            <!-- Étape 1: Rechercher un trajet -->
            <div class="search-section">
                <h2>1. Rechercher un trajet</h2>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Ville de départ</label>
                            <input type="text" value="<?php echo $agence_ville; ?>" disabled style="background:#f8f9fa;">
                        </div>
                        <div class="form-group">
                            <label>Destination *</label>
                            <select name="ville_arrivee" required>
                                <option value="">Sélectionnez une destination</option>
                                <?php while($v = $villes_arrivee->fetch_assoc()): ?>
                                <option value="<?php echo $v['id']; ?>"><?php echo $v['nom']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date de départ *</label>
                            <input type="date" name="date_depart" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" name="rechercher" class="btn-search">🔍 Rechercher les trajets</button>
                </form>
            </div>

            <!-- Étape 2: Sélectionner un trajet -->
            <?php if($trajets_disponibles !== null && $trajets_disponibles->num_rows > 0): ?>
            <div class="reservation-section">
                <h2>2. Sélectionner un trajet</h2>
                <div class="trajets-list">
                    <?php while($trajet = $trajets_disponibles->fetch_assoc()): ?>
                    <div class="trajet-card">
                        <div class="trajet-info">
                            <h3><?php echo $agence_ville; ?> → <?php echo $trajet['ville_arrivee']; ?></h3>
                            <p>📅 Date: <?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?></p>
                            <p>⏰ Heure: <?php echo $trajet['heure_depart']; ?></p>
                            <p>💰 Prix: <?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</p>
                            <p>🪑 Places disponibles: <?php echo $trajet['places_disponibles']; ?></p>
                        </div>
                        <button class="btn-select" onclick="ouvrirModal(<?php echo htmlspecialchars(json_encode($trajet)); ?>)">
                            Réserver ce trajet
                        </button>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de réservation -->
    <div id="reservationModal" class="modal">
        <div class="modal-content">
            <h3>📝 Informations du client</h3>
            <form method="POST" id="reservationForm">
                <input type="hidden" name="confirmer_reservation" value="1">
                <input type="hidden" name="trajet_id" id="modal_trajet_id">
                <input type="hidden" name="montant_total" id="modal_montant_total">
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Nom *</label>
                    <input type="text" name="nom" required>
                </div>
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" required>
                </div>
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Téléphone *</label>
                    <input type="tel" name="telephone" required placeholder="Ex: 66 12 34 56">
                </div>
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Nombre de places *</label>
                    <input type="number" name="nombre_places" id="modal_nb_places" min="1" max="10" value="1" required onchange="calculerTotal()">
                </div>
                
                <div class="form-group" style="margin-bottom:15px;">
                    <label>Montant total</label>
                    <input type="text" id="modal_total_affiche" readonly style="background:#f8f9fa; font-weight:bold; color:#e67e22;">
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="fermerModal()">Annuler</button>
                    <button type="submit" class="btn-confirm">✅ Confirmer la réservation</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let trajetSelectionne = null;
        let prixUnitaire = 0;

        function ouvrirModal(trajet) {
            trajetSelectionne = trajet;
            prixUnitaire = trajet.prix;
            
            document.getElementById('modal_trajet_id').value = trajet.id;
            document.getElementById('modal_nb_places').max = trajet.places_disponibles;
            document.getElementById('modal_montant_total').value = trajet.prix;
            document.getElementById('modal_total_affiche').value = trajet.prix.toLocaleString('fr-FR') + ' FCFA';
            
            document.getElementById('reservationModal').style.display = 'flex';
        }

        function calculerTotal() {
            let nbPlaces = document.getElementById('modal_nb_places').value;
            let total = prixUnitaire * nbPlaces;
            document.getElementById('modal_montant_total').value = total;
            document.getElementById('modal_total_affiche').value = total.toLocaleString('fr-FR') + ' FCFA';
        }

        function fermerModal() {
            document.getElementById('reservationModal').style.display = 'none';
        }

        window.onclick = function(event) {
            if(event.target == document.getElementById('reservationModal')) {
                fermerModal();
            }
        }
    </script>
</body>
</html>