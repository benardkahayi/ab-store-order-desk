-- Run once in phpMyAdmin (local XAMPP and InfinityFree) after updating the code.
-- Safe to run more than once.

-- 1. Allow the "In Transit" and "Arrived TZ" order statuses used by the admin panel.
ALTER TABLE orders
  MODIFY status ENUM('Processing','Shipped','In Transit','Arrived TZ','Delivered','Cancelled')
  DEFAULT 'Processing';

-- 2. Failed-login tracking (the code also creates this automatically).
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(20) NOT NULL,
  identifier VARCHAR(100) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_lookup (scope, ip, attempted_at)
);

-- 3. Contact form messages (the code also creates this automatically).
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  ip VARCHAR(45) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip, created_at)
);

-- 4. Old payment statuses from the removed handle_payment.php.
UPDATE payments SET status = 'completed' WHERE status = 'Approved';
UPDATE payments SET status = 'failed'    WHERE status = 'Rejected';
