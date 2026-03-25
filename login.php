<?php
session_start();
require_once '../config/database.php';

if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $query = "SELECT * FROM admins WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if(password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['nom_complet'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Mot de passe incorrect";
        }
    } else {
        $error = "Nom d'utilisateur incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Connexion</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
        }

        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            border-left: 4px solid #4a24a3;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .forgot-password {
            text-align: right;
            margin-top: 5px;
        }

        .forgot-password a {
            color: #718096;
            font-size: 13px;
            text-decoration: none;
        }

        .forgot-password a:hover {
            color: #667eea;
        }

        /* ===== NOUVEAU STYLE POUR LE LIEN D'INSCRIPTION ===== */
        .register-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 2px dashed #e2e8f0;
            text-align: center;
        }

        .register-text {
            color: #4a5568;
            font-size: 15px;
            margin-bottom: 15px;
        }

        .register-btn {
            display: inline-block;
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(72, 187, 120, 0.3);
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(72, 187, 120, 0.4);
            background: linear-gradient(135deg, #3ca369 0%, #2f855a 100%);
        }

        .register-btn:active {
            transform: translateY(0);
        }

        .register-btn i {
            margin-right: 8px;
            font-size: 16px;
        }

        /* Option d'inscription simplifiée (alternative) */
        .register-link-simple {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }

        .register-link-simple a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .register-link-simple a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .login-body {
                padding: 30px 20px;
            }
            
            .register-btn {
                padding: 10px 25px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>VoyageExpress</h1>
                <p>Espace Administration</p>
            </div>
            
            <div class="login-body">
                <?php if($error): ?>
                    <div class="error">
                        <strong>Erreur :</strong> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" 
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                               required placeholder="Entrez votre nom d'utilisateur">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Entrez votre mot de passe">
                        <div class="forgot-password">
                            <a href=>Mot de passe oublié ?</a>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        Se connecter
                    </button>
                </form>
                
                <!-- OPTION 1: Bouton d'inscription moderne (recommandé) -->
                <div class="register-section">
                    <div class="register-text">
                        <strong>Première visite ?</strong> Créez votre compte administrateur
                    </div>
                    <a href="register.php" class="register-btn">
                        <i>➕</i> Créer un compte administrateur
                    </a>
                </div>
                <div class="back-link">
                    <a href="../index.php">← Retour au site principal</a>
                </div>

                <!-- OPTION 2: Lien simple (décommentez si vous préférez cette version)
                <div class="register-link-simple">
                    Pas encore de compte ? 
                    <a href="register.php">Créer un compte administrateur →</a>
                </div>
                -->

                <!-- OPTION 3: Version avec les deux (bouton + lien)
                <div class="register-section">
                    <div class="register-text">Nouvel administrateur ?</div>
                    <a href="register.php" class="register-btn">
                        <i>➕</i> S'inscrire maintenant
                    </a>
                    <div style="margin-top: 15px; font-size: 13px; color: #718096;">
                        Déjà un compte ? <a href="login.php" style="color: #667eea;">Se connecter</a>
                    </div>
                </div>
                -->
            </div>
        </div>
    </div>


    <script>
        // Animation supplémentaire au focus
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.2s';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Optionnel : Confirmation avant de quitter si formulaire rempli
        const form = document.querySelector('form');
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        
        form.addEventListener('submit', function(e) {
            if(usernameInput.value.trim() === '' || passwordInput.value.trim() === '') {
                e.preventDefault();
                alert('Veuillez remplir tous les champs');
            }
        });
    </script>
</body>
</html>