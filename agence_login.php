<?php
session_start();
require_once '../config/database.php';  // Chemin corrigé

if(isset($_SESSION['agence_id'])) {
    header("Location: agence_dashboard.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $code_agence = $_POST['code_agence'];
    $password = $_POST['password'];
    
    // Comparaison directe sans password_verify
    $query = "SELECT * FROM agences WHERE code_agence = ? AND password = ? AND active = 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $code_agence, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows == 1) {
        $agence = $result->fetch_assoc();
        $_SESSION['agence_id'] = $agence['id'];
        $_SESSION['agence_nom'] = $agence['nom_agence'];
        $_SESSION['agence_ville'] = $agence['ville'];
        $_SESSION['agence_code'] = $agence['code_agence'];
        header("Location: agence_dashboard.php");
        exit();
    } else {
        $error = "Code agence ou mot de passe incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Agence - Connexion</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: "🏢";
            position: absolute;
            font-size: 100px;
            opacity: 0.1;
            right: -20px;
            bottom: -20px;
            transform: rotate(-15deg);
        }

        .login-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 16px;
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
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #e67e22;
            box-shadow: 0 0 0 4px rgba(230, 126, 34, 0.1);
            background: white;
        }

        .form-group input::placeholder {
            color: #aaa;
            font-size: 14px;
        }

        .error {
            background: #fee;
            color: #c33;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
            border-left: 4px solid #c33;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error::before {
            content: "⚠️";
            font-size: 20px;
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-top: 25px;
            border: 1px solid #e0e0e0;
        }

        .info-box h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box ul {
            list-style: none;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .info-box li {
            font-size: 13px;
            color: #666;
            padding: 5px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box li strong {
            color: #e67e22;
            font-weight: 600;
        }

        .info-box li::before {
            content: "•";
            color: #e67e22;
            font-weight: bold;
            font-size: 16px;
        }

        .default-password {
            background: #d4edda;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            text-align: center;
            font-size: 13px;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .default-password strong {
            font-size: 16px;
            color: #e67e22;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }

        .back-link a:hover {
            color: #e67e22;
        }

        @media (max-width: 768px) {
            .login-body {
                padding: 30px 20px;
            }
            
            .login-header h1 {
                font-size: 28px;
            }
            
            .info-box ul {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>🏢 Espace Agence</h1>
                <p>Réservation et gestion sur place</p>
            </div>
            
            <div class="login-body">
                <?php if($error): ?>
                    <div class="error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="code_agence">Code agence</label>
                        <input type="text" id="code_agence" name="code_agence" required 
                               placeholder="Ex: NDJ001, MOU001, SAR001..."
                               value="<?php echo isset($_POST['code_agence']) ? htmlspecialchars($_POST['code_agence']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Entrez votre mot de passe">
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <span>🔑</span> Accéder à l'espace agence
                    </button>
                </form>

                <div class="info-box">
                    <h3>📋 Codes d'accès agences</h3>
                    <ul>
                        <li><strong>NDJ001</strong> - N'Djamena - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>MOU001</strong> - Moundou - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>SAR001</strong> - Sarh - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>DOB001</strong> - Doba - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>ABE001</strong> - Abeche - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>BON001</strong> - Bongor - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>KEL001</strong> - Kelo - <span style="color:#e67e22;">agence123</span></li>
                        <li><strong>MON001</strong> - Mongo - <span style="color:#e67e22;">agence123</span></li>
                    </ul>
                    <div class="default-password">
                        🔐 Toutes les agences utilisent le même mot de passe : <strong>agence123</strong>
                    </div>
                </div>

                <div class="back-link">
                    <a href="../index.php">← Retour au site principal</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Animation au focus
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

        // Validation simple
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const code = document.getElementById('code_agence').value;
            const password = document.getElementById('password').value;
            
            if(code.trim() === '') {
                e.preventDefault();
                alert('Veuillez entrer le code agence');
                return false;
            }
            
            if(password.trim() === '') {
                e.preventDefault();
                alert('Veuillez entrer le mot de passe');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>