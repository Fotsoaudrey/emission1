<?php
// db.php — Connexion à la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // ← Ton utilisateur MySQL
define('DB_PASS', '');            // ← Ton mot de passe MySQL
define('DB_NAME', 'emissions_tv');

function getDB() {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    return $pdo;
}
