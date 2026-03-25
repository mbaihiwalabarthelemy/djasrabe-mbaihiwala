<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$client_id = $_SESSION['client_id'];

// Filtres
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Récupérer toutes les réservations du client (utiliser utilisateur_id au lieu de client_id)
$query = "SELECT r.*, t.date_depart, t.heure_depart, t.prix,
          vd.nom as ville_depart, va.nom as ville_arrivee
          FROM reservations r
          JOIN trajets t ON r.trajet_id = t.id
          JOIN villes vd ON t.ville_depart_id = vd.id
          JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE r.utilisateur_id = ?";

$params = [$client_id];
$types = "i";

if($status_filter != 'all') {
    $query .= " AND r.statut_paiement = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if($search) {
    $query .= " AND (r.reference LIKE ? OR vd.nom LIKE ? OR va.nom LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$query .= " ORDER BY r.date_reservation DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$reservations = $stmt->get_result();

// Calcul des statistiques
$total_reservations = $reservations->num_rows;
$total_depense = 0;
$stats = ['paye' => 0, 'en_attente' => 0, 'annule' => 0, 'refuse' => 0];

$reservations->data_seek(0);
while($r = $reservations->fetch_assoc()) {
    $stats[$r['statut_paiement']]++;
    $total_depense += $r['montant_total'];
}

// Réinitialiser le pointeur
$reservations->data_seek(0);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes réservations - VoyageExpress</title>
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

        header {
            background: #333;
            color: white;
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo a {
            color: #e67e22;
            text-decoration: none;
            font-size: 24px;
            font-weight: bold;
        }

        nav ul {
            list-style: none;
            display: flex;
        }

        nav ul li {
            margin-left: 20px;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            transition: color 0.3s;
        }

        nav ul li a:hover {
            color: #e67e22;
        }

        .logout-btn {
            background: rgba(231, 76, 60, 0.8);
            padding: 8px 15px;
            border-radius: 5px;
        }

        .logout-btn:hover {
            background: #e74c3c;
            color: white !important;
        }

        .container {
            max-width: 1200px;
            margin: 100px auto 40px;
            padding: 0 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #666;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
        }

        .stat-label {
            color: #666;
            margin-top: 5px;
        }

        .stat-card.total .stat-number { color: #e67e22; }
        .stat-card.paye .stat-number { color: #27ae60; }
        .stat-card.attente .stat-number { color: #f39c12; }
        .stat-card.annule .stat-number { color: #95a5a6; }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            justify-content: space-between;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 20px;
            background: #f0f0f0;
            border-radius: 25px;
            text-decoration: none;
            color: #666;
            transition: all 0.3s;
        }

        .filter-tab:hover,
        .filter-tab.active {
            background: #e67e22;
            color: white;
        }

        .search-box {
            display: flex;
            gap: 10px;
        }

        .search-box input {
            padding: 8px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            width: 250px;
        }

        .search-box button {
            padding: 8px 20px;
            background: #e67e22;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
        }

        .reservations-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .reservation-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid #e67e22;
        }

        .reservation-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .reservation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
        }

        .reservation-ref {
            font-weight: bold;
            font-size: 16px;
            color: #e67e22;
        }

        .reservation-date {
            color: #999;
            font-size: 13px;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-paye {
            background: #d4edda;
            color: #155724;
        }

        .status-en_attente {
            background: #fff3cd;
            color: #856404;
        }

        .status-annule {
            background: #f8d7da;
            color: #721c24;
        }

        .status-refuse {
            background: #f8d7da;
            color: #721c24;
        }

        .reservation-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        .price-value {
            font-size: 18px;
            color: #27ae60;
        }

        .reservation-actions {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }

        .btn-ticket, .btn-cancel {
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-ticket {
            background: #e67e22;
            color: white;
        }

        .btn-ticket:hover {
            background: #d35400;
        }

        .btn-cancel {
            background: #e74c3c;
            color: white;
        }

        .btn-cancel:hover {
            background: #c0392b;
        }

        .no-reservations {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 10px;
        }

        .no-reservations p {
            margin-bottom: 20px;
            color: #999;
            font-size: 18px;
        }

        .btn-reserver {
            display: inline-block;
            background: #e67e22;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {
            .filters {
                flex-direction: column;
                align-items: stretch;
            }
            .search-box {
                width: 100%;
            }
            .search-box input {
                flex: 1;
            }
            .reservation-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            .container {
                margin-top: 80px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">
                <a href="../index.php">VoyageExpress</a>
            </div>
            <nav>
                <ul>
                    <li><a href="../index.php">ACCUEIL</a></li>
                    <li><a href="../agences.php">NOS AGENCES</a></li>
                    <li><a href="trajets_disponibles.php">🚌 TRAJETS</a></li>
                    <li><a href="dashboard.php">MON COMPTE</a></li>
                    <li><a href="profil.php">👤 PROFIL</a></li>
                    <li><a href="logout.php" class="logout-btn">DÉCONNEXION</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>📋 Mes réservations</h1>
            <p>Retrouvez toutes vos réservations et suivez leur statut</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-number"><?php echo $total_reservations; ?></div>
                <div class="stat-label">Total réservations</div>
            </div>
            <div class="stat-card paye">
                <div class="stat-number"><?php echo $stats['paye']; ?></div>
                <div class="stat-label">Confirmées</div>
            </div>
            <div class="stat-card attente">
                <div class="stat-number"><?php echo $stats['en_attente']; ?></div>
                <div class="stat-label">En attente</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_depense, 0, ',', ' '); ?> F</div>
                <div class="stat-label">Total dépensé</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters">
            <div class="filter-tabs">
                <a href="?status=all" class="filter-tab <?php echo $status_filter == 'all' ? 'active' : ''; ?>">Toutes</a>
                <a href="?status=paye" class="filter-tab <?php echo $status_filter == 'paye' ? 'active' : ''; ?>">Confirmées</a>
                <a href="?status=en_attente" class="filter-tab <?php echo $status_filter == 'en_attente' ? 'active' : ''; ?>">En attente</a>
                <a href="?status=annule" class="filter-tab <?php echo $status_filter == 'annule' ? 'active' : ''; ?>">Annulées</a>
            </div>
            <form method="GET" class="search-box">
                <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                <input type="text" name="search" placeholder="Référence, ville..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">🔍 Rechercher</button>
            </form>
        </div>

        <!-- Liste des réservations -->
        <div class="reservations-list">
            <?php if($reservations->num_rows > 0): ?>
                <?php while($res = $reservations->fetch_assoc()): ?>
                <div class="reservation-card">
                    <div class="reservation-header">
                        <div>
                            <span class="reservation-ref">🎫 <?php echo $res['reference']; ?></span>
                        </div>
                        <div>
                            <span class="reservation-date">📅 Réservé le <?php echo date('d/m/Y à H:i', strtotime($res['date_reservation'])); ?></span>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo $res['statut_paiement']; ?>">
                                <?php 
                                if($res['statut_paiement'] == 'paye') echo '✅ Confirmée';
                                elseif($res['statut_paiement'] == 'en_attente') echo '⏳ En attente';
                                elseif($res['statut_paiement'] == 'refuse') echo '❌ Refusée';
                                else echo '🚫 Annulée';
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="reservation-details">
                        <div class="detail-item">
                            <span class="detail-label">Trajet</span>
                            <span class="detail-value"><?php echo $res['ville_depart']; ?> → <?php echo $res['ville_arrivee']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Date de départ</span>
                            <span class="detail-value"><?php echo date('d/m/Y', strtotime($res['date_depart'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Heure de départ</span>
                            <span class="detail-value"><?php echo $res['heure_depart']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Nombre de places</span>
                            <span class="detail-value"><?php echo $res['nombre_places']; ?> place(s)</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Montant total</span>
                            <span class="detail-value price-value"><?php echo number_format($res['montant_total'], 0, ',', ' '); ?> FCFA</span>
                        </div>
                    </div>
                    
                    <div class="reservation-actions">
                        <a href="ticket.php?ref=<?php echo $res['reference']; ?>" class="btn-ticket">🖨️ Voir le ticket</a>
                        <?php if($res['statut_paiement'] == 'en_attente'): ?>
                            <a href="annuler_reservation.php?ref=<?php echo $res['reference']; ?>" class="btn-cancel" onclick="return confirm('Annuler cette réservation ?')">❌ Annuler</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-reservations">
                    <p>😕 Aucune réservation trouvée</p>
                    <?php if($search || $status_filter != 'all'): ?>
                        <p>Essayez de modifier vos filtres de recherche</p>
                        <a href="mes_reservations.php" class="btn-reserver">Voir toutes mes réservations</a>
                    <?php else: ?>
                        <p>Vous n'avez pas encore effectué de réservation</p>
                        <a href="trajets_disponibles.php" class="btn-reserver">Réservez votre premier voyage maintenant !</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 VoyageExpress - Tous droits réservés</p>
    </footer>
</body>
</html>