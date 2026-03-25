<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Récupérer toutes les réservations avec les informations des clients
$sql = "SELECT r.*, 
        c.nom, c.prenom, c.telephone, c.email,
        t.date_depart, t.heure_depart, t.prix,
        vd.nom as ville_depart, va.nom as ville_arrivee
        FROM reservations r
        LEFT JOIN clients c ON r.client_id = c.id
        LEFT JOIN trajets t ON r.trajet_id = t.id
        LEFT JOIN villes vd ON t.ville_depart_id = vd.id
        LEFT JOIN villes va ON t.ville_arrivee_id = va.id
        ORDER BY r.id DESC";

$result = $conn->query($sql);

// Traiter les actions
$message = '';
if(isset($_POST['action'])) {
    $id = intval($_POST['id']);
    $action = $_POST['action'];
    
    if($action == 'accepter') {
        $conn->query("UPDATE reservations SET statut_paiement = 'paye' WHERE id = $id");
        $message = "✅ Réservation acceptée !";
    }
    elseif($action == 'refuser') {
        // Récupérer les places pour les remettre
        $res = $conn->query("SELECT trajet_id, nombre_places FROM reservations WHERE id = $id");
        if($row = $res->fetch_assoc()) {
            $conn->query("UPDATE trajets SET places_disponibles = places_disponibles + {$row['nombre_places']} WHERE id = {$row['trajet_id']}");
        }
        $conn->query("UPDATE reservations SET statut_paiement = 'refuse' WHERE id = $id");
        $message = "❌ Réservation refusée !";
    }
    elseif($action == 'annuler') {
        $res = $conn->query("SELECT trajet_id, nombre_places FROM reservations WHERE id = $id");
        if($row = $res->fetch_assoc()) {
            $conn->query("UPDATE trajets SET places_disponibles = places_disponibles + {$row['nombre_places']} WHERE id = {$row['trajet_id']}");
        }
        $conn->query("UPDATE reservations SET statut_paiement = 'annule' WHERE id = $id");
        $message = "🔄 Réservation annulée !";
    }
    elseif($action == 'supprimer') {
        $conn->query("DELETE FROM reservations WHERE id = $id");
        $message = "🗑️ Réservation supprimée !";
    }
    
    // Recharger la page
    header("Location: gestion_reservations.php?msg=" . urlencode($message));
    exit();
}

if(isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

// Compter les statistiques
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN statut_paiement = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN statut_paiement = 'paye' THEN 1 ELSE 0 END) as paye,
    SUM(CASE WHEN statut_paiement = 'refuse' THEN 1 ELSE 0 END) as refuse,
    SUM(CASE WHEN statut_paiement = 'annule' THEN 1 ELSE 0 END) as annule,
    COALESCE(SUM(CASE WHEN statut_paiement = 'paye' THEN montant_total ELSE 0 END),0) as total_montant
    FROM reservations")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des réservations - Administration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        /* Menu */
        .menu {
            background: #333;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .menu a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
            padding: 5px 10px;
        }
        .menu a:hover, .menu a.active {
            background: #e67e22;
            border-radius: 5px;
        }
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        h1 {
            margin-bottom: 20px;
            color: #333;
        }
        .message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        /* Statistiques */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat .number {
            font-size: 28px;
            font-weight: bold;
            color: #e67e22;
        }
        .stat .label {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }
        /* Tableau */
        table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #ddd;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f9f9f9;
        }
        .status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .status-en_attente { background: #fff3cd; color: #856404; }
        .status-paye { background: #d4edda; color: #155724; }
        .status-refuse { background: #f8d7da; color: #721c24; }
        .status-annule { background: #e2e3e5; color: #383d41; }
        button {
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin: 2px;
        }
        .btn-accept { background: #28a745; color: white; }
        .btn-refuse { background: #dc3545; color: white; }
        .btn-cancel { background: #ffc107; color: #333; }
        .btn-delete { background: #6c757d; color: white; }
        .btn-ticket { background: #17a2b8; color: white; text-decoration: none; display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 12px; }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            thead {
                display: none;
            }
            tr {
                margin-bottom: 15px;
                border: 1px solid #ddd;
                padding: 10px;
                border-radius: 5px;
            }
            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border: none;
                padding: 8px;
            }
            td:before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="menu">
        <div style="font-size: 20px; font-weight: bold;">VoyageExpress Admin</div>
        <div>
            <a href="dashboard.php">📊 Tableau de bord</a>
            <a href="gestion_trajets.php">🚌 Trajets</a>
            <a href="gestion_reservations.php" class="active">📋 Réservations</a>
            <a href="logout.php">🚪 Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <h1>📋 Liste des réservations clients</h1>
        
        <?php if($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="stats">
            <div class="stat">
                <div class="number"><?php echo $stats['total']; ?></div>
                <div class="label">Total réservations</div>
            </div>
            <div class="stat">
                <div class="number" style="color:#f39c12;"><?php echo $stats['en_attente']; ?></div>
                <div class="label">En attente</div>
            </div>
            <div class="stat">
                <div class="number" style="color:#28a745;"><?php echo $stats['paye']; ?></div>
                <div class="label">Acceptées</div>
            </div>
            <div class="stat">
                <div class="number" style="color:#dc3545;"><?php echo $stats['refuse']; ?></div>
                <div class="label">Refusées</div>
            </div>
            <div class="stat">
                <div class="number" style="color:#6c757d;"><?php echo $stats['annule']; ?></div>
                <div class="label">Annulées</div>
            </div>
            <div class="stat">
                <div class="number"><?php echo number_format($stats['total_montant'], 0, ',', ' '); ?> F</div>
                <div class="label">Chiffre d'affaires</div>
            </div>
        </div>
        
        <!-- Tableau -->
        <?php if($result && $result->num_rows > 0): ?>
         <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Client</th>
                    <th>Téléphone</th>
                    <th>Email</th>
                    <th>Trajet</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Places</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td data-label="Référence"><strong><?php echo $row['reference']; ?></strong></td>
                    <td data-label="Client"><?php echo $row['nom'] . ' ' . $row['prenom']; ?></td>
                    <td data-label="Téléphone"><?php echo $row['telephone']; ?></td>
                    <td data-label="Email"><?php echo $row['email'] ?: 'Non renseigné'; ?></td>
                    <td data-label="Trajet"><?php echo $row['ville_depart'] . ' → ' . $row['ville_arrivee']; ?></td>
                    <td data-label="Date"><?php echo $row['date_depart'] ? date('d/m/Y', strtotime($row['date_depart'])) : '-'; ?></td>
                    <td data-label="Heure"><?php echo $row['heure_depart'] ?: '-'; ?></td>
                    <td data-label="Places"><?php echo $row['nombre_places']; ?></td>
                    <td data-label="Montant"><?php echo number_format($row['montant_total'], 0, ',', ' '); ?> F</td>
                    <td data-label="Statut">
                        <span class="status status-<?php echo $row['statut_paiement']; ?>">
                            <?php 
                            if($row['statut_paiement'] == 'paye') echo '✅ Acceptée';
                            elseif($row['statut_paiement'] == 'en_attente') echo '⏳ En attente';
                            elseif($row['statut_paiement'] == 'refuse') echo '❌ Refusée';
                            else echo '🚫 Annulée';
                            ?>
                        </span>
                    </td>
                    <td data-label="Actions">
                        <?php if($row['statut_paiement'] == 'en_attente'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="action" value="accepter" class="btn-accept" onclick="return confirm('Accepter cette réservation ?')">✅ Accepter</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="action" value="refuser" class="btn-refuse" onclick="return confirm('Refuser cette réservation ?')">❌ Refuser</button>
                            </form>
                        <?php elseif($row['statut_paiement'] == 'paye'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="action" value="annuler" class="btn-cancel" onclick="return confirm('Annuler cette réservation ?')">🔄 Annuler</button>
                            </form>
                        <?php endif; ?>
                        <a href="../client/ticket.php?ref=<?php echo $row['reference']; ?>" class="btn-ticket" target="_blank">🎫 Ticket</a>
                        <?php if($row['statut_paiement'] != 'paye'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="action" value="supprimer" class="btn-delete" onclick="return confirm('Supprimer cette réservation ?')">🗑️ Supprimer</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">
            <p>😕 Aucune réservation trouvée</p>
            <p>Les réservations des clients apparaîtront ici</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>