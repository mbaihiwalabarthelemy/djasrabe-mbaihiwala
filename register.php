<?php
session_start();
require_once '../config/database.php';

// Rediriger si déjà connecté
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nom_complet = trim($_POST['nom_complet']);
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    // Validation
    if(empty($username) || empty($password) || empty($nom_complet)) {
        $error = "Tous les champs obligatoires doivent être remplis";
    } elseif($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas";
    } elseif(strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } else {
        // Vérifier si l'utilisateur existe déjà
        $check_query = "SELECT id FROM admins WHERE username = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows > 0) {
            $error = "Ce nom d'utilisateur est déjà pris";
        } else {
            // Hasher le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer le nouvel admin (sans spécifier l'id)
            $insert_query = "INSERT INTO admins (username, password, nom_complet, email) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("ssss", $username, $hashed_password, $nom_complet, $email);
            
            if($insert_stmt->execute()) {
                $success = "Compte administrateur créé avec succès ! Vous pouvez maintenant vous connecter.";
            } else {
                $error = "Erreur lors de la création du compte : " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Administrateur - VoyageExpress</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            max-width: 500px;
            width: 100%;
        }

        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .register-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .register-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .register-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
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

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }

        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .optional {
            color: #999;
            font-size: 12px;
            font-weight: normal;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1>Créer un compte administrateur</h1>
                <p>Rejoignez l'équipe de gestion Express Sur Voyage</p>
            </div>
            
            <div class="register-body">
                <?php if($error): ?>
                    <div class="error-message">
                        ❌ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success-message">
                        ✅ <?php echo htmlspecialchars($success); ?>
                        <p style="margin-top: 10px;">
                            <a href="login.php" style="color: #155724; font-weight: bold;">Cliquez ici pour vous connecter</a>
                        </p>
                    </div>
                <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Nom complet *</label>
                        <input type="text" name="nom_complet" required placeholder="Entrez votre nom complet">
                    </div>
                    
                    <div class="form-group">
                        <label>Nom d'utilisateur *</label>
                        <input type="text" name="username" required placeholder="Choisissez un nom d'utilisateur">
                    </div>
                    
                    <div class="form-group">
                        <label>Email <span class="optional">(optionnel)</span></label>
                        <input type="email" name="email" placeholder="votre@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label>Mot de passe *</label>
                        <input type="password" name="password" required placeholder="Minimum 6 caractères" minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmer le mot de passe *</label>
                        <input type="password" name="confirm_password" required placeholder="Confirmez votre mot de passe">
                    </div>
                    
                    <button type="submit" class="btn-register">
                        Créer mon compte
                    </button>
                </form>
                
                <div class="login-link">
                    Déjà un compte ? <a href="login.php">Se connecter</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>