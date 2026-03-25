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

// Traitement de l'ajout
if(isset($_POST['ajouter'])) {
    $depart = intval($_POST['depart']);
    $arrivee = intval($_POST['arrivee']);
    $date = $_POST['date'];
    $heure = $_POST['heure'];
    $prix = floatval($_POST['prix']);
    $places = intval($_POST['places']);
    
    if($depart == $arrivee) {
        $error = "La ville de départ et d'arrivée doivent être différentes";
    } else {
        $query = "INSERT INTO trajets (ville_depart_id, ville_arrivee_id, date_depart, heure_depart, prix, places_disponibles, places_totales) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iissdii", $depart, $arrivee, $date, $heure, $prix, $places, $places);
        
        if($stmt->execute()) {
            $message = "✅ Trajet ajouté !";
        } else {
            $error = "❌ Erreur";
        }
    }
}

// Traitement de la modification
if(isset($_POST['modifier'])) {
    $id = intval($_POST['id']);
    $depart = intval($_POST['depart']);
    $arrivee = intval($_POST['arrivee']);
    $date = $_POST['date'];
    $heure = $_POST['heure'];
    $prix = floatval($_POST['prix']);
    $places = intval($_POST['places']);
    
    $query = "UPDATE trajets SET ville_depart_id = ?, ville_arrivee_id = ?, date_depart = ?, heure_depart = ?, prix = ?, places_totales = ?, places_disponibles = ? 
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iissdiii", $depart, $arrivee, $date, $heure, $prix, $places, $places, $id);
    
    if($stmt->execute()) {
        $message = "✏️ Trajet modifié !";
    } else {
        $error = "❌ Erreur";
    }
}

// Traitement de la suppression
if(isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $stmt = $conn->prepare("DELETE FROM trajets WHERE id = ?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        $message = "🗑️ Trajet supprimé !";
    }
}

// Récupérer les trajets
$trajets = $conn->query("SELECT t.*, vd.nom as ville_depart, va.nom as ville_arrivee 
                         FROM trajets t
                         JOIN villes vd ON t.ville_depart_id = vd.id
                         JOIN villes va ON t.ville_arrivee_id = va.id
                         ORDER BY t.date_depart DESC, t.heure_depart");

// Récupérer les villes
$villes = $conn->query("SELECT * FROM villes ORDER BY nom");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des trajets</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
        }

        /* Header compact */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            color: white;
        }

        .header p {
            color: rgba(255,255,255,0.7);
            font-size: 13px;
            margin-top: 4px;
        }

        /* Bouton Ajouter compact */
        .btn-add {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 8px 20px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40,167,69,0.4);
        }

        /* Messages compacts */
        .message {
            padding: 10px 16px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 13px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.success {
            background: rgba(40,167,69,0.2);
            border-left: 3px solid #28a745;
            color: #d4edda;
        }

        .message.error {
            background: rgba(220,53,69,0.2);
            border-left: 3px solid #dc3545;
            color: #f8d7da;
        }

        /* Tableau compact */
        .table-container {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 12px 12px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            color: #333;
            font-size: 13px;
            font-weight: 500;
        }

        tr:hover {
            background: rgba(230,126,34,0.03);
        }

        .btn-edit, .btn-delete {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-edit {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: white;
            margin-right: 6px;
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .btn-edit:hover, .btn-delete:hover {
            transform: translateY(-1px);
        }

        .badge-places {
            background: #e67e22;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        /* Modal compact */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            width: 90%;
            max-width: 450px;
            border-radius: 24px;
            padding: 20px 24px;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-content h2 {
            font-size: 20px;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 16px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
            color: #555;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1.5px solid #e8eef2;
            border-radius: 14px;
            font-size: 13px;
            transition: all 0.2s;
            background: #fafcfd;
            font-family: inherit;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #e67e22;
            box-shadow: 0 0 0 2px rgba(230,126,34,0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-save {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-save:hover, .btn-cancel:hover {
            transform: translateY(-1px);
        }

        .no-data {
            text-align: center;
            padding: 30px;
            color: #999;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            th, td {
                padding: 8px;
                font-size: 11px;
            }
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>🚌 Gestion des trajets</h1>
                <p>Ajouter, modifier ou supprimer les trajets</p>
            </div>
            <button class="btn-add" onclick="ouvrirModalAjouter()">➕ Ajouter</button>
        </div>

        <?php if($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <?php if($trajets && $trajets->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Trajet</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Prix</th>
                        <th>Places</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($t = $trajets->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $t['ville_depart']; ?> → <?php echo $t['ville_arrivee']; ?></strong></td>
                        <td><?php echo date('d/m/Y', strtotime($t['date_depart'])); ?></td>
                        <td><?php echo $t['heure_depart']; ?></td>
                        <td style="color:#e67e22; font-weight:600;"><?php echo number_format($t['prix'], 0, ',', ' '); ?> F</td>
                        <td><span class="badge-places"><?php echo $t['places_disponibles']; ?>/<?php echo $t['places_totales']; ?></span></td>
                        <td>
                            <button class="btn-edit" onclick="modifierTrajet(<?php echo htmlspecialchars(json_encode($t)); ?>)">✏️</button>
                            <button class="btn-delete" onclick="supprimerTrajet(<?php echo $t['id']; ?>)">🗑️</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <p>😕 Aucun trajet trouvé</p>
                <p style="font-size:12px;">Cliquez sur "Ajouter" pour commencer</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal compact -->
    <div id="trajetModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">➕ Ajouter un trajet</h2>
            <form method="POST">
                <input type="hidden" name="id" id="trajetId">
                
                <div class="form-group">
                    <label>🚌 Départ</label>
                    <select name="depart" id="depart" required>
                        <option value="">Sélectionnez</option>
                        <?php $villes->data_seek(0); while($ville = $villes->fetch_assoc()): ?>
                        <option value="<?php echo $ville['id']; ?>"><?php echo $ville['nom']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>🎯 Arrivée</label>
                    <select name="arrivee" id="arrivee" required>
                        <option value="">Sélectionnez</option>
                        <?php $villes->data_seek(0); while($ville = $villes->fetch_assoc()): ?>
                        <option value="<?php echo $ville['id']; ?>"><?php echo $ville['nom']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>📅 Date</label>
                        <input type="date" name="date" id="date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>⏰ Heure</label>
                        <input type="time" name="heure" id="heure" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>💰 Prix (F)</label>
                        <input type="number" name="prix" id="prix" min="0" step="500" required placeholder="5000">
                    </div>
                    <div class="form-group">
                        <label>🪑 Places</label>
                        <input type="number" name="places" id="places" min="1" max="100" required placeholder="30">
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="fermerModal()" class="btn-cancel">Annuler</button>
                    <button type="submit" name="ajouter" id="btnAjouter" class="btn-save">Ajouter</button>
                    <button type="submit" name="modifier" id="btnModifier" class="btn-save" style="display:none;">Modifier</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function ouvrirModalAjouter() {
            document.getElementById('modalTitle').innerHTML = '➕ Ajouter un trajet';
            document.getElementById('btnAjouter').style.display = 'inline-block';
            document.getElementById('btnModifier').style.display = 'none';
            document.getElementById('trajetId').value = '';
            document.getElementById('depart').value = '';
            document.getElementById('arrivee').value = '';
            document.getElementById('date').value = '';
            document.getElementById('heure').value = '';
            document.getElementById('prix').value = '';
            document.getElementById('places').value = '';
            document.getElementById('trajetModal').style.display = 'flex';
        }

        function modifierTrajet(trajet) {
            document.getElementById('modalTitle').innerHTML = '✏️ Modifier le trajet';
            document.getElementById('btnAjouter').style.display = 'none';
            document.getElementById('btnModifier').style.display = 'inline-block';
            document.getElementById('trajetId').value = trajet.id;
            document.getElementById('depart').value = trajet.ville_depart_id;
            document.getElementById('arrivee').value = trajet.ville_arrivee_id;
            document.getElementById('date').value = trajet.date_depart;
            document.getElementById('heure').value = trajet.heure_depart;
            document.getElementById('prix').value = trajet.prix;
            document.getElementById('places').value = trajet.places_totales;
            document.getElementById('trajetModal').style.display = 'flex';
        }

        function supprimerTrajet(id) {
            if(confirm('Supprimer ce trajet ?')) {
                window.location.href = 'gestion_trajets.php?supprimer=' + id;
            }
        }

        function fermerModal() {
            document.getElementById('trajetModal').style.display = 'none';
        }

        window.onclick = function(event) {
            var modal = document.getElementById('trajetModal');
            if(event.target == modal) modal.style.display = 'none';
        }
    </script>
</body>
</html>