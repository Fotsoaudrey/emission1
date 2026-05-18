<?php
// api.php
require_once 'db.php';
header('Content-Type: application/json');
$pdo = getDB();

$action = $_GET['action'] ?? '';

if ($action === 'mois') {
    $mois = $_GET['mois'] ?? date('Y-m');
    $stmt = $pdo->prepare("SELECT DISTINCT date_emission FROM emissions WHERE DATE_FORMAT(date_emission, '%Y-%m') = ? ORDER BY date_emission");
    $stmt->execute([$mois]);
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($dates);
} 
elseif ($action === 'emissions') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $stmt = $pdo->prepare("SELECT * FROM emissions WHERE date_emission = ? ORDER BY heure_debut");
    $stmt->execute([$date]);
    $emissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($emissions);
}
elseif ($action === 'profil') {
    // Vérifier si la table profil existe, sinon retourner tableau vide
    try {
        $stmt = $pdo->query("SELECT * FROM profil LIMIT 1");
        $profil = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($profil ?: []);
    } catch (PDOException $e) {
        echo json_encode([]);
    }
}
else {
    echo json_encode(['error' => 'Action inconnue']);
}