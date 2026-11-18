<?php
// config/db.example.php - Copiar como config/db.php
function conectar_bd() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=localhost;dbname=pice_db;charset=utf8mb4', 'pice_user', 'CAMBIAR_CONTRASENA', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
