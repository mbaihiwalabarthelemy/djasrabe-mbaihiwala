<?php
session_start();
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté en tant qu'agence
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
$ville_id = $ville['id'];

// Statistiques du jour
$today = date('Y-m-d');

// Trajets disponibles aujourd'hui depuis cette ville
$trajets_query = "SELECT COUNT(*) as count FROM trajets 
                  WHERE ville_depart_id = ? AND date_depart = ?";
$trajets_stmt = $conn->prepare($trajets_query);
$trajets_stmt->bind_param("is", $ville_id, $today);
$trajets_stmt->execute();
$trajets_count = $trajets_stmt->get_result()->fetch_assoc()['count'];

// Réservations du jour pour cette agence
$reservations_query = "SELECT COUNT(*) as count FROM reservations r 
                       JOIN trajets t ON r.trajet_id = t.id 
                       WHERE t.ville_depart_id = ? AND DATE(r.date_reservation) = ? 
                       AND r.mode_reservation = 'agence'";
$reservations_stmt = $conn->prepare($reservations_query);
$reservations_stmt->bind_param("is", $ville_id, $today);
$reservations_stmt->execute();
$reservations_count = $reservations_stmt->get_result()->fetch_assoc()['count'];

// Chiffre d'affaires du jour
$ca_query = "SELECT COALESCE(SUM(r.montant_total), 0) as total FROM reservations r 
             JOIN trajets t ON r.trajet_id = t.id 
             WHERE t.ville_depart_id = ? AND DATE(r.date_reservation) = ? 
             AND r.mode_reservation = 'agence' AND r.statut_paiement = 'paye'";
$ca_stmt = $conn->prepare($ca_query);
$ca_stmt->bind_param("is", $ville_id, $today);
$ca_stmt->execute();
$ca_total = $ca_stmt->get_result()->fetch_assoc()['total'];

// Dernières réservations
$recent_query = "SELECT r.*, u.nom, u.prenom, u.telephone, 
                 t.date_depart, t.heure_depart, t.prix,
                 vd.nom as ville_depart, va.nom as ville_arrivee
                 FROM reservations r
                 JOIN utilisateurs u ON r.utilisateur_id = u.id
                 JOIN trajets t ON r.trajet_id = t.id
                 JOIN villes vd ON t.ville_depart_id = vd.id
                 JOIN villes va ON t.ville_arrivee_id = va.id
                 WHERE t.ville_depart_id = ? AND r.mode_reservation = 'agence'
                 ORDER BY r.date_reservation DESC LIMIT 10";
$recent_stmt = $conn->prepare($recent_query);
$recent_stmt->bind_param("i", $ville_id);
$recent_stmt->execute();
$recent_reservations = $recent_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Agence <?php echo $agence_nom; ?></title>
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

        .sidebar nav a i {
            margin-right: 10px;
            width: 20px;
            display: inline-block;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .header h1 span {
            color: #e67e22;
        }

        .date {
            color: #666;
            font-size: 16px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            border-left: 4px solid #e67e22;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #999;
            font-size: 13px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-card {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 30px 20px;
            border-radius: 15px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .action-card:nth-child(2) {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }

        .action-card:nth-child(3) {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .action-card span {
            font-size: 40px;
            display: block;
            margin-bottom: 15px;
        }

        .action-card h3 {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .action-card p {
            font-size: 13px;
            opacity: 0.9;
        }

        .recent-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title h2 {
            color: #333;
            font-size: 18px;
        }

        .view-all {
            color: #e67e22;
            text-decoration: none;
            font-size: 14px;
        }

        .reservation-table {
            width: 100%;
            border-collapse: collapse;
        }

        .reservation-table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #666;
            font-size: 13px;
            font-weight: 600;
        }

        .reservation-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            color: #333;
            font-size: 14px;
        }

        .reservation-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-paye {
            background: #d4edda;
            color: #155724;
        }

        .status-attente {
            background: #fff3cd;
            color: #856404;
        }

        .btn-small {
            padding: 5px 10px;
            background: #e67e22;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            transition: background 0.3s;
        }

        .btn-small:hover {
            background: #d35400;
        }

        .welcome-message {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .welcome-message h3 {
            font-size: 18px;
        }

        .welcome-message p {
            font-size: 14px;
            opacity: 0.9;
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
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .reservation-table {
                display: block;
                overflow-x: auto;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .welcome-message {
                flex-direction: column;
                text-align: center;
                gap: 10px;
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
                    <p style="color: #fff; font-size: 12px; margin-top: 5px;">
                        📍 <?php echo $agence_ville; ?>
                    </p>
                </div>
            </div>
            
            <nav>
                <ul>
                    <li><a href="agence_dashboard.php" class="active"><i>📊</i> Tableau de bord</a></li>
                    <li><a href="agence_reservation.php"><i>➕</i> Nouvelle réservation</a></li>
                    <li><a href="agence_trajets.php"><i>🚌</i> Trajets disponibles</a></li>
                    <li><a href="agence_historique.php"><i>📋</i> Historique</a></li>
                    <li><a href="agence_impression.php"><i>🖨️</i> Imprimer ticket</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="agence_logout.php" class="logout-btn">
                    <i>🚪</i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Tableau de bord - <span><?php echo $agence_nom; ?></span></h1>
                <div class="date">
                    <?php echo date('l d F Y'); ?>
                </div>
            </div>

            <!-- Message de bienvenue -->
            <div class="welcome-message">
                <div>
                    <h3>👋 Bienvenue, <?php echo $agence_nom; ?> !</h3>
                    <p>Agence de <?php echo $agence_ville; ?> - Code: <?php echo $agence_code; ?></p>
                </div>
                <div>
                    <p>📅 <?php echo date('H:i'); ?> - Service client actif</p>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Trajets aujourd'hui</h3>
                    <div class="stat-number"><?php echo $trajets_count; ?></div>
                    <div class="stat-label">Au départ de <?php echo $agence_ville; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Réservations du jour</h3>
                    <div class="stat-number"><?php echo $reservations_count; ?></div>
                    <div class="stat-label">Enregistrées aujourd'hui</div>
                </div>
                
                <div class="stat-card">
                    <h3>Chiffre d'affaires</h3>
                    <div class="stat-number"><?php echo number_format($ca_total, 0, ',', ' '); ?> F</div>
                    <div class="stat-label">Aujourd'hui</div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="actions-grid">
                <a href="agence_reservation.php" class="action-card">
                    <span>➕</span>
                    <h3>Nouvelle réservation</h3>
                    <p>Enregistrer un client sur place</p>
                </a>
                
                <a href="agence_impression.php" class="action-card">
                    <span>🖨️</span>
                    <h3>Imprimer ticket</h3>
                    <p>Générer et imprimer un ticket</p>
                </a>
                
                <a href="agence_trajets.php" class="action-card">
                    <span>🚌</span>
                    <h3>Trajets disponibles</h3>
                    <p>Voir les places restantes</p>
                </a>
            </div>

            <!-- Dernières réservations -->
            <div class="recent-section">
                <div class="section-title">
                    <h2>📋 Dernières réservations</h2>
                    <a href="agence_historique.php" class="view-all">Voir tout →</a>
                </div>

                <table class="reservation-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Client</th>
                            <th>Trajet</th>
                            <th>Date départ</th>
                            <th>Places</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($recent_reservations->num_rows > 0): ?>
                            <?php while($res = $recent_reservations->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $res['reference']; ?></strong></td>
                                <td><?php echo $res['nom'] . ' ' . $res['prenom']; ?></td>
                                <td><?php echo $res['ville_depart'] . ' → ' . $res['ville_arrivee']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($res['date_depart'])); ?></td>
                                <td><?php echo $res['nombre_places']; ?></td>
                                <td><?php echo number_format($res['montant_total'], 0, ',', ' '); ?> F</td>
                                <td>
                                    <span class="status-badge <?php echo $res['statut_paiement'] == 'paye' ? 'status-paye' : 'status-attente'; ?>">
                                        <?php echo $res['statut_paiement'] == 'paye' ? 'Payé' : 'En attente'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="agence_impression.php?ref=<?php echo $res['reference']; ?>" class="btn-small">
                                        🖨️ Ticket
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px; color: #999;">
                                    🚫 Aucune réservation aujourd'hui
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>