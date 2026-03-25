<?php
session_start();
require_once '../config/database.php';  // ← Chemin corrigé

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
$ville_depart_id = $ville['id'];

// Récupérer toutes les villes d'arrivée
$villes_arrivee = $conn->query("SELECT * FROM villes WHERE id != $ville_depart_id ORDER BY nom");

// Gestion des filtres
$ville_arrivee_id = isset($_GET['ville_arrivee']) ? $_GET['ville_arrivee'] : '';
$date_depart = isset($_GET['date_depart']) ? $_GET['date_depart'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Construction de la requête
$query = "SELECT t.*, va.nom as destination 
          FROM trajets t
          JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE t.ville_depart_id = ? 
          AND t.date_depart >= CURDATE()";

$params = [$ville_depart_id];
$types = "i";

if($ville_arrivee_id) {
    $query .= " AND t.ville_arrivee_id = ?";
    $params[] = $ville_arrivee_id;
    $types .= "i";
}

if($date_depart) {
    $query .= " AND t.date_depart = ?";
    $params[] = $date_depart;
    $types .= "s";
}

if($search) {
    $query .= " AND va.nom LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

$query .= " ORDER BY t.date_depart, t.heure_depart";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$trajets = $stmt->get_result();

// Statistiques
$stats_query = "SELECT 
                COUNT(*) as total_trajets,
                SUM(places_disponibles) as places_totales,
                AVG(prix) as prix_moyen
                FROM trajets 
                WHERE ville_depart_id = ? AND date_depart >= CURDATE()";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $ville_depart_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trajets disponibles - <?php echo $agence_nom; ?></title>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #e67e22;
        }

        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }

        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 8px;
            color: #666;
            font-weight: 600;
            font-size: 14px;
        }

        .filter-group select,
        .filter-group input {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #e67e22;
        }

        .btn-filter {
            background: #e67e22;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-filter:hover {
            background: #d35400;
        }

        .btn-reset {
            background: #95a5a6;
            text-align: center;
            display: inline-block;
            text-decoration: none;
        }

        .btn-reset:hover {
            background: #7f8c8d;
        }

        .trajets-list {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .trajet-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;
            background: #f8f9fa;
            padding: 15px 20px;
            font-weight: bold;
            color: #666;
            border-bottom: 2px solid #e0e0e0;
        }

        .trajet-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
            align-items: center;
            transition: background 0.3s;
        }

        .trajet-item:hover {
            background: #f8f9fa;
        }

        .destination {
            font-weight: bold;
            color: #e67e22;
        }

        .places {
            font-weight: bold;
        }

        .places.suffisant {
            color: #27ae60;
        }

        .places.faible {
            color: #f39c12;
        }

        .places.critique {
            color: #e74c3c;
        }

        .btn-reserver {
            background: #27ae60;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 13px;
            transition: background 0.3s;
        }

        .btn-reserver:hover {
            background: #229954;
        }

        .no-data {
            text-align: center;
            padding: 60px;
            color: #999;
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
            
            .trajet-header, .trajet-item {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .trajet-header {
                display: none;
            }
            
            .trajet-item {
                border-bottom: 2px solid #e0e0e0;
                margin-bottom: 10px;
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
                        <?php echo $agence_ville; ?>
                    </p>
                </div>
            </div>
            
            <nav>
                <ul>
                    <li><a href="agence_dashboard.php"><i>📊</i> Tableau de bord</a></li>
                    <li><a href="agence_reservation.php"><i>➕</i> Nouvelle réservation</a></li>
                    <li><a href="agence_trajets.php" class="active"><i>🚌</i> Trajets disponibles</a></li>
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
                <h1>🚌 Trajets au départ de <span><?php echo $agence_ville; ?></span></h1>
                <div class="date"><?php echo date('l d F Y'); ?></div>
            </div>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total trajets</h3>
                    <div class="stat-number"><?php echo $stats['total_trajets'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Places disponibles</h3>
                    <div class="stat-number"><?php echo $stats['places_totales'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Prix moyen</h3>
                    <div class="stat-number"><?php echo number_format($stats['prix_moyen'] ?? 0, 0, ',', ' '); ?> F</div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Destination</label>
                        <select name="ville_arrivee">
                            <option value="">Toutes les destinations</option>
                            <?php 
                            $villes_arrivee->data_seek(0);
                            while($v = $villes_arrivee->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $v['id']; ?>" <?php echo $ville_arrivee_id == $v['id'] ? 'selected' : ''; ?>>
                                <?php echo $v['nom']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Date de départ</label>
                        <input type="date" name="date_depart" value="<?php echo $date_depart; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>Recherche</label>
                        <input type="text" name="search" placeholder="Nom de la ville..." value="<?php echo $search; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">🔍 Filtrer</button>
                    </div>
                    
                    <div class="filter-group">
                        <a href="agence_trajets.php" class="btn-filter btn-reset">↺ Réinitialiser</a>
                    </div>
                </form>
            </div>

            <!-- Liste des trajets -->
            <div class="trajets-list">
                <div class="trajet-header">
                    <div>Destination</div>
                    <div>Date</div>
                    <div>Heure</div>
                    <div>Prix</div>
                    <div>Places</div>
                    <div>Action</div>
                </div>
                
                <?php if($trajets->num_rows > 0): ?>
                    <?php while($trajet = $trajets->fetch_assoc()): 
                        $places_class = 'suffisant';
                        if($trajet['places_disponibles'] <= 5) {
                            $places_class = 'critique';
                        } elseif($trajet['places_disponibles'] <= 10) {
                            $places_class = 'faible';
                        }
                    ?>
                    <div class="trajet-item">
                        <div class="destination"><?php echo $trajet['destination']; ?></div>
                        <div><?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?></div>
                        <div><?php echo $trajet['heure_depart']; ?></div>
                        <div><?php echo number_format($trajet['prix'], 0, ',', ' '); ?> F</div>
                        <div>
                            <span class="places <?php echo $places_class; ?>">
                                <?php echo $trajet['places_disponibles']; ?> / <?php echo $trajet['places_totales']; ?>
                            </span>
                        </div>
                        <div>
                            <a href="agence_reservation.php?trajet=<?php echo $trajet['id']; ?>" class="btn-reserver">
                                Réserver
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-data">
                        <p>😕 Aucun trajet trouvé pour les critères sélectionnés</p>
                        <p style="margin-top: 10px; font-size: 14px;">
                            Essayez de modifier vos filtres ou de choisir une autre date
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>