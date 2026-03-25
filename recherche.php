<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Récupérer les paramètres de recherche
$depart = isset($_GET['depart']) ? intval($_GET['depart']) : 0;
$arrivee = isset($_GET['arrivee']) ? intval($_GET['arrivee']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : '';
$places = isset($_GET['places']) ? intval($_GET['places']) : 1;

// Récupérer les noms des villes
$villes = [];
$result = $conn->query("SELECT id, nom FROM villes");
while($row = $result->fetch_assoc()) {
    $villes[$row['id']] = $row['nom'];
}

// Rechercher les trajets
$query = "SELECT t.*, vd.nom as ville_depart, va.nom as ville_arrivee 
          FROM trajets t
          JOIN villes vd ON t.ville_depart_id = vd.id
          JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE t.ville_depart_id = ? 
          AND t.ville_arrivee_id = ?
          AND t.date_depart = ?
          AND t.places_disponibles >= ?
          ORDER BY t.heure_depart";

$stmt = $conn->prepare($query);
$stmt->bind_param("iisi", $depart, $arrivee, $date, $places);
$stmt->execute();
$trajets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trajets disponibles - VoyageExpress</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7fc; }
        header { background: #333; color: white; padding: 1rem 0; }
        header .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: #e67e22; text-decoration: none; font-size: 24px; font-weight: bold; }
        nav ul { list-style: none; display: flex; }
        nav ul li { margin-left: 20px; }
        nav ul li a { color: white; text-decoration: none; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .page-header { margin-bottom: 30px; }
        .search-summary { background: white; padding: 20px; border-radius: 10px; margin-bottom: 30px; }
        .trajet-card {
            background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: center; transition: all 0.3s;
        }
        .trajet-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .trajet-destination { font-size: 22px; font-weight: bold; color: #e67e22; margin-bottom: 10px; }
        .trajet-details { display: flex; gap: 30px; margin-top: 10px; flex-wrap: wrap; }
        .price { font-size: 24px; font-weight: bold; color: #27ae60; }
        .btn-reserver {
            background: linear-gradient(135deg, #e67e22, #d35400); color: white; padding: 12px 30px;
            border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;
            text-decoration: none; display: inline-block; transition: all 0.3s;
        }
        .btn-reserver:hover { transform: translateY(-2px); }
        .btn-retour { background: #95a5a6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .no-results { text-align: center; padding: 60px; background: white; border-radius: 10px; }
        .warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        footer { background: #333; color: white; text-align: center; padding: 20px; margin-top: 50px; }
        @media (max-width: 768px) { .trajet-card { flex-direction: column; text-align: center; gap: 20px; } }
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
                    <?php if(isset($_SESSION['client_id'])): ?>
                        <li><a href="dashboard.php">MON COMPTE</a></li>
                        <li><a href="logout.php">DÉCONNEXION</a></li>
                    <?php else: ?>
                        <li><a href="login.php">CONNEXION</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>🚌 Trajets disponibles</h1>
            <a href="../index.php" class="btn-retour">← Nouvelle recherche</a>
        </div>

        <div class="search-summary">
            <p><strong>📍 Départ :</strong> <?php echo $villes[$depart] ?? 'Non spécifié'; ?></p>
            <p><strong>📍 Arrivée :</strong> <?php echo $villes[$arrivee] ?? 'Non spécifié'; ?></p>
            <p><strong>📅 Date :</strong> <?php echo date('d/m/Y', strtotime($date)); ?></p>
            <p><strong>👥 Nombre de places :</strong> <?php echo $places; ?></p>
        </div>

        <?php if(!isset($_SESSION['client_id'])): ?>
            <div class="warning">
                ⚠️ Vous n'êtes pas connecté. <a href="login.php" style="color:#856404;">Connectez-vous</a> ou 
                <a href="inscription.php" style="color:#856404;">créez un compte</a> pour réserver.
            </div>
        <?php endif; ?>

        <?php if($trajets->num_rows > 0): ?>
            <?php while($trajet = $trajets->fetch_assoc()): ?>
            <div class="trajet-card">
                <div class="trajet-info">
                    <div class="trajet-destination">
                        <?php echo $villes[$depart]; ?> → <?php echo $villes[$arrivee]; ?>
                    </div>
                    <div class="trajet-details">
                        <span>⏰ Départ: <?php echo $trajet['heure_depart']; ?></span>
                        <span>🪑 Places: <?php echo $trajet['places_disponibles']; ?></span>
                        <span class="price">💰 <?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</span>
                    </div>
                </div>
                <?php if(isset($_SESSION['client_id'])): ?>
                <form action="reservation.php" method="POST">
                    <input type="hidden" name="trajet_id" value="<?php echo $trajet['id']; ?>">
                    <input type="hidden" name="nombre_places" value="<?php echo $places; ?>">
                    <input type="hidden" name="prix_unitaire" value="<?php echo $trajet['prix']; ?>">
                    <input type="hidden" name="montant_total" value="<?php echo $trajet['prix'] * $places; ?>">
                    <button type="submit" class="btn-reserver">Réserver maintenant</button>
                </form>
                <?php else: ?>
                <a href="login.php" class="btn-reserver">Connectez-vous pour réserver</a>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="no-results">
            <p>😕 Aucun trajet disponible pour ces critères</p>
            <a href="../index.php" class="btn-reserver">Effectuer une nouvelle recherche</a>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 VoyageExpress - Tous droits réservés</p>
    </footer>
</body>
</html>