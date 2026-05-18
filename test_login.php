<?php
require_once 'db.php';
$pdo = getDB();
$email = 'admin@example.com';
$password = 'admin123';

$stmt = $pdo->prepare("SELECT id, password_hash FROM admins WHERE email = ?");
$stmt->execute([$email]);
$admin = $stmt->fetch();
if ($admin && password_verify($password, $admin['password_hash'])) {
    echo "Connexion réussie !";
} else {
    echo "Échec de la connexion. Hash incorrect ou email inexistant.";
}
?>