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
$success = '';
$error = '';

// Récupérer les informations actuelles du client
$query = "SELECT * FROM clients WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

// Traitement de la modification du profil
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_profile'])) {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $telephone = trim($_POST['telephone']);
        $email = trim($_POST['email']);
        
        // Validation
        if(empty($nom) || empty($prenom) || empty($telephone) || empty($email)) {
            $error = "Tous les champs sont obligatoires";
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email invalide";
        } else {
            // Vérifier si l'email n'est pas déjà utilisé par un autre client
            $check_email = "SELECT id FROM clients WHERE email = ? AND id != ?";
            $check_stmt = $conn->prepare($check_email);
            $check_stmt->bind_param("si", $email, $client_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if($check_result->num_rows > 0) {
                $error = "Cet email est déjà utilisé par un autre compte";
            } else {
                // Mettre à jour le profil
                $update_query = "UPDATE clients SET nom = ?, prenom = ?, telephone = ?, email = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssssi", $nom, $prenom, $telephone, $email, $client_id);
                
                if($update_stmt->execute()) {
                    // Mettre à jour la session
                    $_SESSION['client_nom'] = $nom . ' ' . $prenom;
                    $_SESSION['client_email'] = $email;
                    
                    $success = "Profil mis à jour avec succès !";
                    
                    // Recharger les données
                    $client['nom'] = $nom;
                    $client['prenom'] = $prenom;
                    $client['telephone'] = $telephone;
                    $client['email'] = $email;
                } else {
                    $error = "Erreur lors de la mise à jour";
                }
            }
        }
    }
    
    // Traitement du changement de mot de passe
    if(isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Vérifier le mot de passe actuel
        if(password_verify($current_password, $client['password'])) {
            if(strlen($new_password) < 6) {
                $error = "Le nouveau mot de passe doit contenir au moins 6 caractères";
            } elseif($new_password !== $confirm_password) {
                $error = "Les nouveaux mots de passe ne correspondent pas";
            } else {
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pass = "UPDATE clients SET password = ? WHERE id = ?";
                $pass_stmt = $conn->prepare($update_pass);
                $pass_stmt->bind_param("si", $hashed_password, $client_id);
                
                if($pass_stmt->execute()) {
                    $success = "Mot de passe modifié avec succès !";
                } else {
                    $error = "Erreur lors du changement de mot de passe";
                }
            }
        } else {
            $error = "Mot de passe actuel incorrect";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - VoyageExpress</title>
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
            max-width: 1000px;
            margin: 100px auto 40px;
            padding: 0 20px;
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }

        .profile-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .profile-card h2 {
            color: #e67e22;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .form-group input[readonly] {
            background: #f8f9fa;
            cursor: not-allowed;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
            animation: slideDown 0.3s ease;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .info-text {
            background: #d1ecf1;
            color: #0c5460;
            padding: 12px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 14px;
            text-align: center;
        }

        .separator {
            margin: 20px 0;
            text-align: center;
            position: relative;
        }

        .separator::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e0e0e0;
        }

        .separator span {
            background: white;
            padding: 0 15px;
            position: relative;
            color: #999;
            font-size: 14px;
        }

        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-header h1 {
                font-size: 24px;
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
                    <li><a href="dashboard.php">MON COMPTE</a></li>
                    <li><a href="logout.php" class="logout-btn">DÉCONNEXION</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="profile-header">
            <h1>👤 Mon profil</h1>
            <p>Gérez vos informations personnelles</p>
        </div>

        <?php if($success): ?>
            <div class="success-message">
                ✅ <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="error-message">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Formulaire d'informations personnelles -->
            <div class="profile-card">
                <h2>📝 Informations personnelles</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" value="<?php echo htmlspecialchars($client['nom']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" value="<?php echo htmlspecialchars($client['prenom']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($client['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Téléphone *</label>
                        <input type="tel" name="telephone" value="<?php echo htmlspecialchars($client['telephone']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Date d'inscription</label>
                        <input type="text" value="<?php echo date('d/m/Y', strtotime($client['date_inscription'])); ?>" readonly>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-primary">Mettre à jour le profil</button>
                </form>
            </div>

            <!-- Formulaire de changement de mot de passe -->
            <div class="profile-card">
                <h2>🔐 Sécurité</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Mot de passe actuel *</label>
                        <input type="password" name="current_password" required placeholder="Votre mot de passe actuel">
                    </div>
                    
                    <div class="form-group">
                        <label>Nouveau mot de passe *</label>
                        <input type="password" name="new_password" required placeholder="Minimum 6 caractères" minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmer le nouveau mot de passe *</label>
                        <input type="password" name="confirm_password" required placeholder="Confirmez votre nouveau mot de passe">
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-secondary">Changer le mot de passe</button>
                </form>
                
                <div class="info-text">
                    <strong>💡 Conseil sécurité :</strong> Utilisez un mot de passe d'au moins 8 caractères avec des lettres, chiffres et symboles.
                </div>
            </div>
        </div>
        
        <!-- Lien vers l'historique des réservations -->
        <div style="margin-top: 30px; text-align: center;">
            <a href="mes_reservations.php" style="color: #667eea; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                📋 Voir l'historique de mes réservations →
            </a>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2026 VoyageExpress - Tous droits réservés</p>
            <p>📍 Agences dans toutes les villes du Tchad</p>
        </div>
    </footer>

    <script>
        // Validation du formulaire de changement de mot de passe
        document.querySelector('form[name="change_password"]')?.addEventListener('submit', function(e) {
            const newPass = document.querySelector('input[name="new_password"]').value;
            const confirmPass = document.querySelector('input[name="confirm_password"]').value;
            
            if(newPass !== confirmPass) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas !');
                return false;
            }
            
            if(newPass.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères !');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>