<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Récupérer les villes pour les filtres
$villes_query = "SELECT * FROM villes ORDER BY nom";
$villes_result = $conn->query($villes_query);
$villes = [];
while($row = $villes_result->fetch_assoc()) {
    $villes[$row['id']] = $row['nom'];
}

// Filtres
$ville_depart = isset($_GET['depart']) ? intval($_GET['depart']) : 0;
$ville_arrivee = isset($_GET['arrivee']) ? intval($_GET['arrivee']) : 0;
$date_depart = isset($_GET['date']) ? $_GET['date'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Construction de la requête
$query = "SELECT t.*, vd.nom as ville_depart, va.nom as ville_arrivee 
          FROM trajets t
          JOIN villes vd ON t.ville_depart_id = vd.id
          JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE t.date_depart >= CURDATE() AND t.places_disponibles > 0";

$params = [];
$types = "";

if($ville_depart > 0) {
    $query .= " AND t.ville_depart_id = ?";
    $params[] = $ville_depart;
    $types .= "i";
}

if($ville_arrivee > 0) {
    $query .= " AND t.ville_arrivee_id = ?";
    $params[] = $ville_arrivee;
    $types .= "i";
}

if($date_depart) {
    $query .= " AND t.date_depart = ?";
    $params[] = $date_depart;
    $types .= "s";
}

if($search) {
    $query .= " AND (vd.nom LIKE ? OR va.nom LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$query .= " ORDER BY t.date_depart, t.heure_depart";

$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$trajets = $stmt->get_result();

// Statistiques
$stats_query = "SELECT COUNT(*) as total, SUM(places_disponibles) as places FROM trajets WHERE date_depart >= CURDATE()";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les trajets disponibles - VoyageExpress</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7fc; }

        header {
            background: #333;
            color: white;
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        header .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: #e67e22; text-decoration: none; font-size: 24px; font-weight: bold; }
        nav ul { list-style: none; display: flex; }
        nav ul li { margin-left: 20px; }
        nav ul li a { color: white; text-decoration: none; transition: color 0.3s; }
        nav ul li a:hover { color: #e67e22; }
        .logout-btn { background: rgba(231, 76, 60, 0.8); padding: 8px 15px; border-radius: 5px; }
        .logout-btn:hover { background: #e74c3c; color: white !important; }

        .container { max-width: 1200px; margin: 100px auto 40px; padding: 0 20px; }
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 32px; color: #333; margin-bottom: 10px; }
        .page-header p { color: #666; }

        .stats-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
        }
        .stat-item { text-align: center; }
        .stat-number { font-size: 32px; font-weight: bold; color: #e67e22; }
        .stat-label { color: #666; font-size: 14px; }

        .filters {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #666; font-weight: 600; font-size: 14px; }
        .filter-group select, .filter-group input {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        .filter-group select:focus, .filter-group input:focus {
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
        }
        .btn-filter:hover { background: #d35400; }
        .btn-reset {
            background: #95a5a6;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
        }
        .btn-reset:hover { background: #7f8c8d; }

        .trajets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        .trajet-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            position: relative;
            border-left: 4px solid #e67e22;
        }
        .trajet-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .trajet-destination {
            font-size: 18px;
            font-weight: bold;
            color: #e67e22;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
        }
        .trajet-details { margin-bottom: 15px; }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #f0f0f0;
        }
        .detail-label { color: #666; font-size: 14px; }
        .detail-value { font-weight: 600; color: #333; }
        .price { font-size: 20px; font-weight: bold; color: #27ae60; }
        .places { font-weight: bold; }
        .places.suffisant { color: #27ae60; }
        .places.faible { color: #f39c12; }
        .places.critique { color: #e74c3c; }
        .btn-reserver {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 15px;
            transition: all 0.3s;
        }
        .btn-reserver:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(230,126,34,0.3);
        }
        .btn-reserver-disabled {
            background: #95a5a6;
            cursor: not-allowed;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            color: white;
            margin-top: 15px;
        }
        .no-results {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 10px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }
        .pagination a, .pagination span {
            padding: 8px 15px;
            background: white;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        .pagination .active {
            background: #e67e22;
            color: white;
        }

        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {
            .trajets-grid { grid-template-columns: 1fr; }
            .filter-form { grid-template-columns: 1fr; }
            .stats-bar { flex-direction: column; text-align: center; }
            .container { margin-top: 80px; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo"><a href="../index.php">VoyageExpress</a></div>
            <nav>
                <ul>
                    <li><a href="../index.php">ACCUEIL</a></li>
                    <li><a href="../agences.php">NOS AGENCES</a></li>
                    <li><a href="dashboard.php">MON COMPTE</a></li>
                    <?php if(isset($_SESSION['client_id'])): ?>
                        <li><a href="trajets_disponibles.php" style="color:#e67e22;">🚌 TRAJETS</a></li>
                        <li><a href="logout.php" class="logout-btn">DÉCONNEXION</a></li>
                    <?php else: ?>
                        <li><a href="login.php">CONNEXION</a></li>
                        <li><a href="inscription.php">INSCRIPTION</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>🚌 Tous les trajets disponibles</h1>
            <p>Découvrez tous nos départs et réservez votre place en quelques clics</p>
        </div>

        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Trajets disponibles</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['places'] ?? 0; ?></div>
                <div class="stat-label">Places totales</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo date('d/m/Y'); ?></div>
                <div class="stat-label">Aujourd'hui</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Ville de départ</label>
                    <select name="depart">
                        <option value="">Toutes</option>
                        <?php foreach($villes as $id => $nom): ?>
                        <option value="<?php echo $id; ?>" <?php echo $ville_depart == $id ? 'selected' : ''; ?>>
                            <?php echo $nom; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Ville d'arrivée</label>
                    <select name="arrivee">
                        <option value="">Toutes</option>
                        <?php foreach($villes as $id => $nom): ?>
                        <option value="<?php echo $id; ?>" <?php echo $ville_arrivee == $id ? 'selected' : ''; ?>>
                            <?php echo $nom; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Date de départ</label>
                    <input type="date" name="date" value="<?php echo $date_depart; ?>" min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <label>Recherche</label>
                    <input type="text" name="search" placeholder="Ville..." value="<?php echo $search; ?>">
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn-filter">🔍 Filtrer</button>
                </div>
                <div class="filter-group">
                    <a href="trajets_disponibles.php" class="btn-reset">↺ Réinitialiser</a>
                </div>
            </form>
        </div>

        <!-- Liste des trajets -->
        <div class="trajets-grid">
            <?php if($trajets->num_rows > 0): ?>
                <?php while($trajet = $trajets->fetch_assoc()): 
                    $places_class = 'suffisant';
                    if($trajet['places_disponibles'] <= 5) {
                        $places_class = 'critique';
                    } elseif($trajet['places_disponibles'] <= 10) {
                        $places_class = 'faible';
                    }
                ?>
                <div class="trajet-card">
                    <div class="trajet-destination">
                        <?php echo $trajet['ville_depart']; ?> → <?php echo $trajet['ville_arrivee']; ?>
                    </div>
                    <div class="trajet-details">
                        <div class="detail-row">
                            <span class="detail-label">📅 Date</span>
                            <span class="detail-value"><?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">⏰ Heure</span>
                            <span class="detail-value"><?php echo $trajet['heure_depart']; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">💰 Prix</span>
                            <span class="detail-value price"><?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">🪑 Places</span>
                            <span class="detail-value places <?php echo $places_class; ?>">
                                <?php echo $trajet['places_disponibles']; ?> / <?php echo $trajet['places_totales']; ?>
                            </span>
                        </div>
                    </div>
                    <?php if(isset($_SESSION['client_id'])): ?>
                        <form action="reservation.php" method="POST">
                            <input type="hidden" name="trajet_id" value="<?php echo $trajet['id']; ?>">
                            <input type="hidden" name="nombre_places" value="1">
                            <input type="hidden" name="prix_unitaire" value="<?php echo $trajet['prix']; ?>">
                            <input type="hidden" name="montant_total" value="<?php echo $trajet['prix']; ?>">
                            <button type="submit" class="btn-reserver">Réserver maintenant</button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn-reserver">Connectez-vous pour réserver</a>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results" style="grid-column: 1/-1;">
                    <p>😕 Aucun trajet trouvé pour les critères sélectionnés</p>
                    <p style="margin-top: 10px;">
                        <a href="trajets_disponibles.php" class="btn-reserver" style="display: inline-block;">Voir tous les trajets</a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 VoyageExpress - Tous droits réservés</p>
        <p>📍 Agences dans toutes les villes du Tchad</p>
    </footer>
</body>
</html>