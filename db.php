<?php
require_once __DIR__ . '/db_config.php';

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('[db] Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    die("Samahani, huduma haipatikani kwa sasa. Tafadhali jaribu tena baadaye. / Service temporarily unavailable.");
}
?>
