<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($id) {
    $conn->query("UPDATE reservations SET statut_paiement = 'paye' WHERE id = $id");
    header("Location: gestion_reservations.php?msg=Paiement confirmé !");
    exit();
} else {
    header("Location: gestion_reservations.php");
    exit();
}
?>