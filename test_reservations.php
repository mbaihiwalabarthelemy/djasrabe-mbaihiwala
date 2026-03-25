<?php
require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h2>Diagnostic des réservations</h2>";

// Vérifier les tables
echo "<h3>Tables dans la base :</h3>";
$tables = $conn->query("SHOW TABLES");
while($t = $tables->fetch_row()) {
    echo "- " . $t[0] . "<br>";
}

// Vérifier les réservations
echo "<h3>Réservations :</h3>";
$res = $conn->query("SELECT * FROM reservations");
echo "Nombre de réservations: " . $res->num_rows . "<br>";

// Vérifier les utilisateurs
echo "<h3>Utilisateurs :</h3>";
$users = $conn->query("SELECT * FROM utilisateurs");
echo "Nombre d'utilisateurs: " . $users->num_rows . "<br>";

// Vérifier la jointure
echo "<h3>Jointure réservations + utilisateurs :</h3>";
$join = $conn->query("SELECT r.*, u.nom, u.prenom FROM reservations r LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id");
while($j = $join->fetch_assoc()) {
    echo "Réf: " . $j['reference'] . " - Client: " . ($j['nom'] ?? 'Inconnu') . "<br>";
}
?>