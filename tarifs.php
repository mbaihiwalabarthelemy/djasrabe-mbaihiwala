<?php
session_start();
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Définition des tarifs
$tarifs = [
    ['depart' => 'NDJAMENA', 'arrivee' => 'SARH', 'prix' => 20000, 'duree' => '8h', 'distance' => '650 km', 'depart_horaires' => '06:00, 10:00, 14:00'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'KOUMRA', 'prix' => 19000, 'duree' => '7h30', 'distance' => '600 km', 'depart_horaires' => '07:00, 11:00, 15:00'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'DOBA', 'prix' => 17000, 'duree' => '6h30', 'distance' => '520 km', 'depart_horaires' => '08:00, 12:00, 16:00'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'MOUNDOU', 'prix' => 15000, 'duree' => '6h', 'distance' => '480 km', 'depart_horaires' => '05:00, 09:00, 13:00, 17:00'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'KELO', 'prix' => 12500, 'duree' => '5h', 'distance' => '400 km', 'depart_horaires' => '07:30, 11:30, 15:30'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'BONGOR', 'prix' => 10000, 'duree' => '4h', 'distance' => '320 km', 'depart_horaires' => '08:00, 12:00, 16:00, 18:00'],
    ['depart' => 'NDJAMENA', 'arrivee' => 'GUELENDENG', 'prix' => 7500, 'duree' => '3h', 'distance' => '240 km', 'depart_horaires' => '09:00, 13:00, 17:00']
];

// Calculer les statistiques
$prix_min = min(array_column($tarifs, 'prix'));
$prix_max = max(array_column($tarifs, 'prix'));
$prix_moyen = array_sum(array_column($tarifs, 'prix')) / count($tarifs);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarifs de transport - Express Sur Voyage</title>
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
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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

        nav ul li a:hover, nav ul li a.active {
            color: #e67e22;
        }

        .page-header {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 120px 20px 60px;
            text-align: center;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-size: 42px;
            margin-bottom: 15px;
        }

        .page-header p {
            font-size: 18px;
            opacity: 0.9;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #e67e22;
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: #666;
            font-size: 14px;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 600;
            font-size: 13px;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn-filter {
            background: #e67e22;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-filter:hover {
            background: #d35400;
        }

        .btn-reset {
            background: #95a5a6;
        }

        .tarifs-table-container {
            background: white;
            border-radius: 15px;
            overflow-x: auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .tarifs-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .tarifs-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #666;
            border-bottom: 2px solid #e0e0e0;
        }

        .tarifs-table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .tarifs-table tr:hover {
            background: #f8f9fa;
        }

        .price {
            font-size: 18px;
            font-weight: bold;
            color: #e67e22;
        }

        .btn-reserver {
            background: #27ae60;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-reserver:hover {
            background: #229954;
        }

        .tarifs-cards {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }

        .tarif-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #e67e22;
        }

        .tarif-card h3 {
            color: #e67e22;
            margin-bottom: 10px;
        }

        .tarif-card .card-price {
            font-size: 24px;
            font-weight: bold;
            color: #e67e22;
            margin: 10px 0;
        }

        .info-box {
            background: #e8f4fd;
            padding: 30px;
            border-radius: 15px;
            margin-top: 30px;
            text-align: center;
        }

        .info-box h3 {
            color: #e67e22;
            margin-bottom: 15px;
        }

        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 32px;
            }
            
            .tarifs-table-container {
                display: none;
            }
            
            .tarifs-cards {
                display: grid;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">
                <a href="index.php">EXPRESS SUR VOYAGE</a>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">ACCUEIL</a></li>
                    <li><a href="agences.php">NOS AGENCES</a></li>
                    <li><a href="tarifs.php" class="active">💰 TARIFS</a></li>
                    <li><a href="client/login.php">CLIENT</a></li>
                    <li><a href="admin/login.php">ADMIN</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="page-header">
        <h1>💰 Tarifs de transport</h1>
        <p>Découvrez tous nos tarifs au départ de N'Djamena</p>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="value"><?php echo count($tarifs); ?></div>
                <div class="label">Destinations</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo number_format($prix_min, 0, ',', ' '); ?> F</div>
                <div class="label">Tarif minimum</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo number_format($prix_max, 0, ',', ' '); ?> F</div>
                <div class="label">Tarif maximum</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo number_format($prix_moyen, 0, ',', ' '); ?> F</div>
                <div class="label">Prix moyen</div>
            </div>
        </div>

        <div class="filters">
            <div class="filter-form">
                <div class="filter-group">
                    <label>Destination</label>
                    <select id="filterDestination">
                        <option value="">Toutes</option>
                        <?php foreach($tarifs as $t): ?>
                        <option value="<?php echo $t['arrivee']; ?>"><?php echo $t['arrivee']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Prix max (FCFA)</label>
                    <input type="number" id="filterPrix" placeholder="Ex: 15000">
                </div>
                <div class="filter-group">
                    <button class="btn-filter" onclick="filterTarifs()">🔍 Filtrer</button>
                </div>
                <div class="filter-group">
                    <button class="btn-filter btn-reset" onclick="resetFilters()">↺ Réinitialiser</button>
                </div>
            </div>
        </div>

        <!-- Tableau Desktop -->
        <div class="tarifs-table-container">
            <table class="tarifs-table" id="tarifsTable">
                <thead>
                    <tr>
                        <th>Destination</th>
                        <th>Distance</th>
                        <th>Durée</th>
                        <th>Horaires</th>
                        <th>Tarif</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($tarifs as $t): ?>
                    <tr data-destination="<?php echo $t['arrivee']; ?>" data-prix="<?php echo $t['prix']; ?>">
                        <td><strong><?php echo $t['depart']; ?> → <?php echo $t['arrivee']; ?></strong></td>
                        <td><?php echo $t['distance']; ?></td>
                        <td><?php echo $t['duree']; ?></td>
                        <td><?php echo $t['depart_horaires']; ?></td>
                        <td class="price"><?php echo number_format($t['prix'], 0, ',', ' '); ?> F</td>
                        <td><a href="client/recherche.php?depart=<?php echo urlencode($t['depart']); ?>&arrivee=<?php echo urlencode($t['arrivee']); ?>" class="btn-reserver">Réserver</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Cartes Mobile -->
        <div class="tarifs-cards" id="tarifsCards">
            <?php foreach($tarifs as $t): ?>
            <div class="tarif-card" data-destination="<?php echo $t['arrivee']; ?>" data-prix="<?php echo $t['prix']; ?>">
                <h3><?php echo $t['depart']; ?> → <?php echo $t['arrivee']; ?></h3>
                <div>📍 <?php echo $t['distance']; ?> • ⏰ <?php echo $t['duree']; ?></div>
                <div>🕐 Départs: <?php echo $t['depart_horaires']; ?></div>
                <div class="card-price"><?php echo number_format($t['prix'], 0, ',', ' '); ?> F</div>
                <a href="client/recherche.php?depart=<?php echo urlencode($t['depart']); ?>&arrivee=<?php echo urlencode($t['arrivee']); ?>" class="btn-reserver">Réserver</a>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="info-box">
            <h3>💡 Informations importantes</h3>
            <p>✅ Tarifs par personne • 🎁 10% réduction pour les groupes (5+) • 👶 -5 ans: 50%</p>
            <p>💳 Paiement accepté : Espèces à bord, Airtel Money, Virement bancaire</p>
            <p>📍 Départ: Agence N'Djamena - Avenue Charles de Gaulle | 📞 +235 68-10-83-47</p>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 Express Sur Voyage - Tous droits réservés</p>
    </footer>

    <script>
        function filterTarifs() {
            const dest = document.getElementById('filterDestination').value;
            const prix = document.getElementById('filterPrix').value;
            
            document.querySelectorAll('#tarifsTable tbody tr').forEach(row => {
                let show = true;
                if(dest && row.dataset.destination !== dest) show = false;
                if(prix && parseInt(row.dataset.prix) > parseInt(prix)) show = false;
                row.style.display = show ? '' : 'none';
            });
            
            document.querySelectorAll('.tarif-card').forEach(card => {
                let show = true;
                if(dest && card.dataset.destination !== dest) show = false;
                if(prix && parseInt(card.dataset.prix) > parseInt(prix)) show = false;
                card.style.display = show ? 'block' : 'none';
            });
        }
        
        function resetFilters() {
            document.getElementById('filterDestination').value = '';
            document.getElementById('filterPrix').value = '';
            filterTarifs();
        }
    </script>
</body>
</html>