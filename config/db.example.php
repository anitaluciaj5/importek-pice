<?php
// config/db.example.php - Plantilla. En el servidor se genera config/db.php (no se sube a Git).
const DB_DSN  = 'mysql:host=localhost;dbname=importek_db;charset=utf8mb4';
const DB_USER = 'importek_app';
const DB_PASS = 'CAMBIAR_CONTRASENA';

function conectar_bd(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
