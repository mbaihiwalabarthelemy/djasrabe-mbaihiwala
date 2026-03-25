<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Statistiques
$stats = [];

// Nombre de trajets aujourd'hui
$query = "SELECT COUNT(*) as count FROM trajets WHERE date_depart = CURDATE()";
$result = $conn->query($query);
$stats['trajets_aujourdhui'] = $result->fetch_assoc()['count'];

// Réservations aujourd'hui
$query = "SELECT COUNT(*) as count FROM reservations WHERE DATE(date_reservation) = CURDATE()";
$result = $conn->query($query);
$stats['reservations_aujourdhui'] = $result->fetch_assoc()['count'];

// Chiffre d'affaires aujourd'hui
$query = "SELECT COALESCE(SUM(montant_total), 0) as total FROM reservations WHERE DATE(date_reservation) = CURDATE() AND statut_paiement = 'paye'";
$result = $conn->query($query);
$stats['ca_aujourdhui'] = $result->fetch_assoc()['total'];

// Places disponibles totales
$query = "SELECT COALESCE(SUM(places_disponibles), 0) as total FROM trajets WHERE date_depart >= CURDATE()";
$result = $conn->query($query);
$stats['places_disponibles'] = $result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Administration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .sidebar {
            background: #333;
            color: white;
            padding: 20px;
        }
        
        .sidebar h2 {
            color: #e67e22;
            margin-bottom: 30px;
        }
        
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        
        .sidebar li {
            margin-bottom: 10px;
        }
        
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px;
            display: block;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background: #e67e22;
        }
        
        .content {
            padding: 30px;
            background: #f4f4f4;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }
        
        .welcome {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .quick-action {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #333;
            transition: transform 0.3s;
        }
        
        .quick-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <h2>VoyageExpress</h2>
            <h3>Admin: <?php echo $_SESSION['admin_name']; ?></h3>
            <ul>
                <li><a href="dashboard.php" class="active">Tableau de bord</a></li>
                <li><a href="gestion_trajets.php">Gestion des trajets</a></li>
                <li><a href="gestion_reservations.php">Gestion des réservations</a></li>
                <li><a href="reservation_presentiel.php">🏢 Réservation présentiel</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </div>
        
        <div class="content">
            <h1>Tableau de bord</h1>
            
            <div class="welcome">
                <h2>Bienvenue, <?php echo $_SESSION['admin_name']; ?>!</h2>
                <p>Voici un résumé de l'activité d'aujourd'hui.</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Trajets aujourd'hui</h3>
                    <div class="value"><?php echo $stats['trajets_aujourdhui']; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Réservations aujourd'hui</h3>
                    <div class="value"><?php echo $stats['reservations_aujourdhui']; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>CA aujourd'hui</h3>
                    <div class="value"><?php echo number_format($stats['ca_aujourdhui'], 0, ',', ' '); ?> FCFA</div>
                </div>
                
                <div class="stat-card">
                    <h3>Places disponibles</h3>
                    <div class="value"><?php echo $stats['places_disponibles']; ?></div>
                </div>
            </div>
            
            <h2>Actions rapides</h2>
            <div class="quick-actions">
                <a href="gestion_trajets.php?action=ajouter" class="quick-action">
                    <h3>➕</h3>
                    <p>Ajouter un trajet</p>
                </a>
                
                <a href="gestion_reservations.php" class="quick-action">
                    <h3>📋</h3>
                    <p>Voir les réservations</p>
                </a>
                
                <a href="reservation_presentiel.php" class="quick-action">
                    <h3>🏢</h3>
                    <p>Réservation présentiel</p>
                </a>
            </div>
        </div>
    </div>
</body>
</html>