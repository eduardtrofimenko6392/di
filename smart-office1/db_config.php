<?php
// db_config.php
$host = 'localhost';
$dbname = 'diplom';
$user = 'root';          // для AMPPS обычно root
$pass = 'edik555edik';               // по умолчанию в AMPPS пароль пустой
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
