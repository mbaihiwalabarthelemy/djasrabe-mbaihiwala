<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$ref = isset($_GET['ref']) ? $_GET['ref'] : '';

if(!$ref) {
    header("Location: ../index.php");
    exit();
}

// Récupérer les informations de la réservation avec la bonne jointure
$query = "SELECT r.*, 
          u.nom, u.prenom, u.telephone, u.email,
          t.date_depart, t.heure_depart, t.prix,
          vd.nom as ville_depart, va.nom as ville_arrivee
          FROM reservations r
          LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id
          LEFT JOIN trajets t ON r.trajet_id = t.id
          LEFT JOIN villes vd ON t.ville_depart_id = vd.id
          LEFT JOIN villes va ON t.ville_arrivee_id = va.id
          WHERE r.reference = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $ref);
$stmt->execute();
$reservation = $stmt->get_result()->fetch_assoc();

if(!$reservation) {
    header("Location: ../index.php");
    exit();
}

// Déterminer le libellé du mode de paiement
$mode_paiement_label = '';
$mode_paiement_icon = '';
if($reservation['mode_paiement'] == 'airtel_money') {
    $mode_paiement_label = 'Airtel Money';
    $mode_paiement_icon = '📱';
} elseif($reservation['mode_paiement'] == 'compte_bancaire') {
    $mode_paiement_label = 'Virement bancaire';
    $mode_paiement_icon = '🏦';
} else {
    $mode_paiement_label = 'Paiement à bord';
    $mode_paiement_icon = '💵';
}

// Déterminer le statut paiement
$statut_paiement_color = '';
$statut_paiement_text = '';
if($reservation['statut_paiement'] == 'paye') {
    $statut_paiement_color = '#27ae60';
    $statut_paiement_text = '✅ Payé';
} elseif($reservation['statut_paiement'] == 'en_attente') {
    $statut_paiement_color = '#f39c12';
    $statut_paiement_text = '⏳ En attente de confirmation';
} elseif($reservation['statut_paiement'] == 'refuse') {
    $statut_paiement_color = '#e74c3c';
    $statut_paiement_text = '❌ Refusé';
} else {
    $statut_paiement_color = '#95a5a6';
    $statut_paiement_text = '🚫 Annulé';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de réservation - VoyageExpress</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e0e0e0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        /* Format demi-page (A5) */
        .ticket-container {
            width: 210mm;
            min-height: 148mm;
            margin: 0 auto;
        }
        
        .ticket {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            position: relative;
            page-break-after: avoid;
            break-inside: avoid;
        }
        
        .ticket::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #e67e22, #f39c12, #e67e22);
        }
        
        .ticket-header {
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .ticket-header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .ticket-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .ticket-header .reference {
            background: rgba(255,255,255,0.2);
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-block;
            font-size: 14px;
            font-weight: bold;
            margin-top: 8px;
        }
        
        .ticket-body {
            padding: 20px;
        }
        
        .info-section {
            margin-bottom: 15px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .info-section h3 {
            color: #e67e22;
            margin-bottom: 10px;
            font-size: 14px;
            border-left: 3px solid #e67e22;
            padding-left: 8px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 6px;
            padding: 4px 0;
            font-size: 12px;
        }
        
        .info-label {
            width: 90px;
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            flex: 1;
            color: #333;
            font-weight: 500;
        }
        
        .qr-code {
            text-align: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .qr-code .code {
            font-family: monospace;
            font-size: 14px;
            letter-spacing: 2px;
            background: white;
            padding: 8px;
            border-radius: 8px;
            display: inline-block;
            border: 1px dashed #e67e22;
        }
        
        .footer {
            text-align: center;
            padding: 12px;
            background: #f8f9fa;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #e0e0e0;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-paye {
            background: #d4edda;
            color: #155724;
        }
        
        .status-en_attente {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-message {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 12px;
        }
        
        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: center;
        }
        
        .btn-print, .btn-home {
            padding: 8px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-print {
            background: #e67e22;
            color: white;
        }
        
        .btn-home {
            background: #27ae60;
            color: white;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .buttons {
                display: none;
            }
            .ticket {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .status-message {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .ticket-container {
                width: 100%;
            }
            .info-row {
                flex-direction: column;
                margin-bottom: 8px;
            }
            .info-label {
                width: 100%;
                margin-bottom: 2px;
            }
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <?php if($reservation['statut_paiement'] == 'en_attente'): ?>
        <div class="status-message" style="background:#fff3cd; color:#856404;">
            ⏳ Réservation en attente de confirmation
        </div>
        <?php elseif($reservation['statut_paiement'] == 'paye'): ?>
        <div class="status-message" style="background:#d4edda; color:#155724;">
            ✅ Réservation confirmée
        </div>
        <?php endif; ?>

        <div class="ticket" id="ticket">
            <div class="ticket-header">
                <h1>VOYAGEEXPRESS</h1>
                <p>Ticket de voyage</p>
                <div class="reference"><?php echo $reservation['reference']; ?></div>
            </div>
            
            <div class="ticket-body">
                <div class="info-section">
                    <h3>👤 PASSAGER</h3>
                    <div class="info-row">
                        <div class="info-label">Nom</div>
                        <div class="info-value"><?php echo htmlspecialchars($reservation['nom'] . ' ' . $reservation['prenom']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Téléphone</div>
                        <div class="info-value"><?php echo $reservation['telephone']; ?></div>
                    </div>
                    <?php if($reservation['email']): ?>
                    <div class="info-row">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($reservation['email']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="info-section">
                    <h3>🚌 VOYAGE</h3>
                    <div class="info-row">
                        <div class="info-label">Trajet</div>
                        <div class="info-value"><?php echo $reservation['ville_depart']; ?> → <?php echo $reservation['ville_arrivee']; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Date</div>
                        <div class="info-value"><?php echo date('d/m/Y', strtotime($reservation['date_depart'])); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Heure</div>
                        <div class="info-value"><?php echo $reservation['heure_depart']; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Places</div>
                        <div class="info-value"><?php echo $reservation['nombre_places']; ?> place(s)</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Prix unitaire</div>
                        <div class="info-value"><?php echo number_format($reservation['prix'], 0, ',', ' '); ?> FCFA</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Total</div>
                        <div class="info-value"><strong><?php echo number_format($reservation['montant_total'], 0, ',', ' '); ?> FCFA</strong></div>
                    </div>
                </div>

                <div class="info-section">
                    <h3>💳 PAIEMENT</h3>
                    <div class="info-row">
                        <div class="info-label">Mode</div>
                        <div class="info-value"><?php echo $mode_paiement_icon . ' ' . $mode_paiement_label; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Statut</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $reservation['statut_paiement']; ?>">
                                <?php echo $statut_paiement_text; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="qr-code">
                    <div class="code">🔲 <?php echo $reservation['reference']; ?> 🔲</div>
                    <p>Présentez ce code à l'embarquement</p>
                </div>
            </div>

            <div class="footer">
                <p>Merci de voyager avec VoyageExpress</p>
                <p>📞 Service client: +235 68-10-83-47</p>
            </div>
        </div>

        <div class="buttons">
            <button class="btn-print" onclick="window.print()">🖨️ Imprimer le ticket</button>
            <a href="../index.php" class="btn-home">🏠 Retour</a>
        </div>
    </div>
</body>
</html>