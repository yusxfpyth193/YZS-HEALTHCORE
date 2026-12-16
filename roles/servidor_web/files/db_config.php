<?php
$DB_HOST = '10.10.20.10';
$DB_PORT = '3306';
$DB_NAME = 'yzs_healthcore';
$DB_USER = 'healthcore_app';
$DB_PASS = 'HealthCore_DB_2026!';

function getDBConnection() {
    global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS;
    $dsn = "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4";
    return new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3
    ]);
}
