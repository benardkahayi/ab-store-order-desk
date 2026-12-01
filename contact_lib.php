<?php
/** Storage for messages sent from the public contact form (contact.php). */

function ensure_contact_table(PDO $conn): void {
    static $done = false;
    if ($done) return;
    $conn->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        ip VARCHAR(45) NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_time (ip, created_at)
    )");
    $done = true;
}

/** Max messages one IP address may send per hour (stops spam floods). */
const CONTACT_MAX_PER_HOUR = 5;

function contact_rate_limited(PDO $conn, string $ip): bool {
    ensure_contact_table($conn);
    $stmt = $conn->prepare("SELECT COUNT(*) FROM contact_messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $stmt->execute([$ip]);
    return (int)$stmt->fetchColumn() >= CONTACT_MAX_PER_HOUR;
}

function save_contact_message(PDO $conn, string $name, string $email, string $subject, string $message, string $ip): void {
    ensure_contact_table($conn);
    $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, ip) VALUES (?, ?, ?, ?, ?)")
         ->execute([$name, $email, $subject, $message, $ip]);
}

function unread_contact_count(PDO $conn): int {
    try {
        ensure_contact_table($conn);
        return (int)$conn->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
