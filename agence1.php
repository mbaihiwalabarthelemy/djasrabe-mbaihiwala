<?php
session_start();
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Récupérer toutes les agences
$agences = $conn->query("SELECT * FROM agences WHERE active = 1 ORDER BY ville");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos Agences - Express Sur Voyage</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        nav ul li a:hover {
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
            padding: 0 20px 40px;
        }
        .agences-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
        }
        .agence-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .agence-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(230,126,34,0.2);
        }
        .agence-header {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .agence-header h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .agence-header .code {
            background: rgba(255,255,255,0.2);
            padding: 4px 12px;
            border-radius: 20px;
            display: inline-block;
            font-size: 12px;
        }
        .agence-body {
            padding: 20px;
        }
        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            padding: 8px 10px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: background 0.3s;
        }
        .info-item:hover {
            background: #e9ecef;
        }
        .info-icon {
            font-size: 20px;
            margin-right: 12px;
            width: 30px;
            text-align: center;
        }
        .info-content {
            flex: 1;
        }
        .info-content strong {
            display: block;
            color: #666;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-content span {
            color: #333;
            font-size: 13px;
            font-weight: 500;
        }
        .btn-acceder {
            display: block;
            width: 100%;
            padding: 12px;
            background: #e67e22;
            color: white;
            text-align: center;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-acceder:hover {
            background: #d35400;
        }
        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-top: 50px;
        }
        .no-agence {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 10px;
            color: #999;
        }
        @media (max-width: 768px) {
            .page-header h1 { font-size: 32px; }
            .agences-grid { grid-template-columns: 1fr; }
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
                    <li><a href="agences.php" class="active">NOS AGENCES</a></li>
                    <li><a href="tarifs.php">💰 TARIFS</a></li>
                    <li><a href="client/login.php">CLIENT</a></li>
                    <li><a href="admin/login.php">ADMIN</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="page-header">
        <h1>🏢 Nos Agences</h1>
        <p>Plus de 20 agences réparties sur tout le territoire tchadien</p>
    </div>

    <div class="container">
        <div class="agences-grid">
            <?php if($agences && $agences->num_rows > 0): ?>
                <?php while($agence = $agences->fetch_assoc()): ?>
                <div class="agence-card">
                    <div class="agence-header">
                        <h2><?php echo htmlspecialchars($agence['ville']); ?></h2>
                        <span class="code"><?php echo htmlspecialchars($agence['code_agence']); ?></span>
                    </div>
                    <div class="agence-body">
                        <div class="info-item">
                            <div class="info-icon">🏢</div>
                            <div class="info-content">
                                <strong>Agence</strong>
                                <span><?php echo htmlspecialchars($agence['nom_agence']); ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon">📞</div>
                            <div class="info-content">
                                <strong>Téléphone</strong>
                                <span><?php echo htmlspecialchars($agence['telephone']); ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon">✉️</div>
                            <div class="info-content">
                                <strong>Email</strong>
                                <span><?php echo htmlspecialchars($agence['email']); ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon">📍</div>
                            <div class="info-content">
                                <strong>Adresse</strong>
                                <span><?php echo htmlspecialchars($agence['adresse']); ?></span>
                            </div>
                        </div>
                    </div>
                    <a href="client/recherche.php?depart=<?php echo urlencode($agence['ville']); ?>" class="btn-acceder">
                        Réserver au départ de cette agence →
                    </a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-agence">
                    <p>😕 Aucune agence trouvée</p>
                    <p>Veuillez contacter l'administrateur</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2026 Express Sur Voyage - Tous droits réservés</p>
            <p>📍 Plus de 20 agences dans tout le Tchad</p>
            <p>📞 Service client: +235 68-10-83-47</p>
        </div>
    </footer>
</body>
</html>