<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$ville = isset($_GET['ville']) ? $_GET['ville'] : '';

if(!$ville) {
    header("Location: ../agences.php");
    exit();
}

// Récupérer les infos de l'agence
$query = "SELECT * FROM agences WHERE ville = ? AND active = 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $ville);
$stmt->execute();
$result = $stmt->get_result();
$agence = $result->fetch_assoc();

if(!$agence) {
    header("Location: ../agences.php");
    exit();
}

// Récupérer l'ID de la ville de l'agence
$ville_depart = $ville;
$ville_query = "SELECT id FROM villes WHERE nom = ?";
$ville_stmt = $conn->prepare($ville_query);
$ville_stmt->bind_param("s", $ville_depart);
$ville_stmt->execute();
$ville_result = $ville_stmt->get_result();

// Vérifier si la ville existe
if($ville_result->num_rows > 0) {
    $ville_data = $ville_result->fetch_assoc();
    $ville_depart_id = $ville_data['id'];
} else {
    $ville_depart_id = 0;
}

// Récupérer les trajets depuis cette ville
$trajets = [];
$stats = ['trajets' => 0, 'places' => 0, 'reservations' => 0];

if($ville_depart_id > 0) {
    $trajets_query = "SELECT t.*, va.nom as destination 
                      FROM trajets t
                      JOIN villes va ON t.ville_arrivee_id = va.id
                      WHERE t.ville_depart_id = ? 
                      AND t.date_depart >= CURDATE()
                      AND t.places_disponibles > 0
                      ORDER BY t.date_depart, t.heure_depart
                      LIMIT 5";
    $trajets_stmt = $conn->prepare($trajets_query);
    $trajets_stmt->bind_param("i", $ville_depart_id);
    $trajets_stmt->execute();
    $trajets = $trajets_stmt->get_result();
    
    // Statistiques
    $stats_query = "SELECT 
                    COUNT(DISTINCT t.id) as trajets,
                    COALESCE(SUM(t.places_disponibles), 0) as places,
                    COUNT(r.id) as reservations
                    FROM trajets t
                    LEFT JOIN reservations r ON t.id = r.trajet_id AND DATE(r.date_reservation) = CURDATE()
                    WHERE t.ville_depart_id = ? AND t.date_depart >= CURDATE()";
    $stats_stmt = $conn->prepare($stats_query);
    $stats_stmt->bind_param("i", $ville_depart_id);
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    $stats = $stats_result->fetch_assoc();
    
    if(!$stats) {
        $stats = ['trajets' => 0, 'places' => 0, 'reservations' => 0];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agence de <?php echo htmlspecialchars($ville); ?> - VoyageExpress</title>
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

        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 20px;
            text-align: center;
        }

        .hero h1 {
            font-size: 56px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .hero .code {
            background: #e67e22;
            padding: 10px 30px;
            border-radius: 50px;
            display: inline-block;
            font-size: 24px;
            font-weight: bold;
        }

        .container {
            max-width: 1200px;
            margin: -50px auto 40px;
            padding: 0 20px;
            position: relative;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .info-block {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: transform 0.3s;
        }

        .info-block:hover {
            transform: translateY(-5px);
        }

        .info-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .info-block h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .info-block p {
            color: #333;
            font-size: 18px;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-number {
            font-size: 42px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .actions-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }

        .action-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #333;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }

        .action-card:hover {
            border-color: #e67e22;
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(230, 126, 34, 0.2);
        }

        .action-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .action-card h3 {
            margin-bottom: 10px;
            color: #e67e22;
        }

        .trajets-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-top: 30px;
        }

        .trajet-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .trajet-item:last-child {
            border-bottom: none;
        }

        .trajet-destination {
            font-size: 18px;
            font-weight: bold;
            color: #e67e22;
        }

        .trajet-info {
            color: #666;
        }

        .btn-reserver {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .btn-reserver:hover {
            background: #229954;
        }

        .btn-agence {
            display: inline-block;
            padding: 15px 30px;
            background: #e67e22;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }

        .btn-agence:hover {
            background: #d35400;
        }

        .contact-map {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .contact-info {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
        }

        .contact-item {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .contact-item:last-child {
            border-bottom: none;
        }

        .contact-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .contact-value {
            font-size: 18px;
            font-weight: 600;
        }

        .map-placeholder {
            background: #e0e0e0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 300px;
            color: #666;
        }

        .no-trajets {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 36px;
            }
            
            .contact-map {
                grid-template-columns: 1fr;
            }
            
            .trajet-item {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="hero">
        <h1>Agence de <?php echo htmlspecialchars($ville); ?></h1>
        <span class="code"><?php echo htmlspecialchars($agence['code_agence']); ?></span>
    </div>

    <div class="container">
        <!-- Carte d'information -->
        <div class="info-card">
            <div class="info-grid">
                <div class="info-block">
                    <div class="info-icon">🏢</div>
                    <h3>Nom de l'agence</h3>
                    <p><?php echo htmlspecialchars($agence['nom_agence']); ?></p>
                </div>
                <div class="info-block">
                    <div class="info-icon">📞</div>
                    <h3>Téléphone</h3>
                    <p><?php echo htmlspecialchars($agence['telephone']); ?></p>
                </div>
                <div class="info-block">
                    <div class="info-icon">✉️</div>
                    <h3>Email</h3>
                    <p><?php echo htmlspecialchars($agence['email']); ?></p>
                </div>
                <div class="info-block">
                    <div class="info-icon">🕒</div>
                    <h3>Horaires</h3>
                    <p>Lun-Sam: 7h-20h</p>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['trajets'] ?? 0; ?></div>
                <div>Trajets disponibles</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['places'] ?? 0; ?></div>
                <div>Places totales</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['reservations'] ?? 0; ?></div>
                <div>Réservations aujourd'hui</div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="actions-section">
            <a href="agence_login.php?code=<?php echo urlencode($agence['code_agence']); ?>" class="action-card">
                <div class="action-icon">🔑</div>
                <h3>Espace Agent</h3>
                <p>Accédez à votre espace de travail</p>
            </a>
            <a href="../client/recherche.php?depart=<?php echo urlencode($ville); ?>" class="action-card">
                <div class="action-icon">🎫</div>
                <h3>Réserver en ligne</h3>
                <p>Réservez un voyage au départ de cette agence</p>
            </a>
            <a href="#" class="action-card">
                <div class="action-icon">📍</div>
                <h3>Itinéraire</h3>
                <p>Comment venir à l'agence</p>
            </a>
        </div>

        <!-- Prochains trajets -->
        <div class="trajets-section">
            <h2 style="margin-bottom: 20px; color: #333;">🚌 Prochains départs</h2>
            
            <?php if(isset($trajets) && $trajets && $trajets->num_rows > 0): ?>
                <?php while($t = $trajets->fetch_assoc()): ?>
                <div class="trajet-item">
                    <div>
                        <div class="trajet-destination"><?php echo htmlspecialchars($ville); ?> → <?php echo htmlspecialchars($t['destination']); ?></div>
                        <div class="trajet-info">
                            📅 <?php echo date('d/m/Y', strtotime($t['date_depart'])); ?> à ⏰ <?php echo $t['heure_depart']; ?>
                        </div>
                        <div class="trajet-info">
                            💰 <?php echo number_format($t['prix'], 0, ',', ' '); ?> F | 🪑 <?php echo $t['places_disponibles']; ?> places
                        </div>
                    </div>
                    <a href="../client/reservation.php?trajet=<?php echo $t['id']; ?>" class="btn-reserver">Réserver</a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-trajets">
                    <p>😕 Aucun trajet disponible pour le moment</p>
                    <p style="margin-top: 10px; font-size: 14px;">Consultez l'agence pour plus d'informations</p>
                </div>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 30px;">
                <a href="../client/recherche.php?depart=<?php echo urlencode($ville); ?>" class="btn-agence">
                    Voir tous les trajets →
                </a>
            </div>
        </div>

        <!-- Contact et localisation -->
        <div class="contact-map">
            <div class="contact-info">
                <h3 style="margin-bottom: 20px; color: #333;">📍 Informations pratiques</h3>
                
                <div class="contact-item">
                    <div class="contact-label">Adresse complète</div>
                    <div class="contact-value"><?php echo htmlspecialchars($agence['adresse']); ?></div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-label">Téléphone direct</div>
                    <div class="contact-value"><?php echo htmlspecialchars($agence['telephone']); ?></div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-label">Email</div>
                    <div class="contact-value"><?php echo htmlspecialchars($agence['email']); ?></div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-label">Horaires d'ouverture</div>
                    <div class="contact-value">Lundi - Samedi: 07h00 - 20h00</div>
                    <div class="contact-value">Dimanche: 08h00 - 18h00</div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-label">Services disponibles</div>
                    <div class="contact-value">✓ Réservation en ligne</div>
                    <div class="contact-value">✓ Paiement espèces/mobile</div>
                    <div class="contact-value">✓ Impression de tickets</div>
                    <div class="contact-value">✓ Information voyageurs</div>
                </div>
            </div>
            
            <div class="map-placeholder">
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">🗺️</div>
                    <h3>Carte de localisation</h3>
                    <p>Agence située à <?php echo htmlspecialchars($agence['adresse']); ?></p>
                    <p style="margin-top: 20px; color: #999;">(Carte interactive à intégrer)</p>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>