<?php
require_once __DIR__ . '/security.php';
require 'db.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php"); exit;
}

$customer_id = $_SESSION['customer_id'];
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) { session_destroy(); header("Location: customer_login.php"); exit; }

$success_message = '';
$error_message   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name']);
    $phone        = trim($_POST['phone']);
    $email        = trim($_POST['email']);
    $address      = trim($_POST['address']);
    $new_password     = trim($_POST['new_password'] ?? '');
    $current_password = (string)($_POST['current_password'] ?? '');

    // Changing the password or phone (the login) needs the current password,
    // except right after a first-time Order ID login, when no real password exists yet.
    $must_set        = !empty($_SESSION['must_set_password']);
    $changes_login   = $new_password !== '' || $phone !== $customer['phone'];
    $needs_current   = $changes_login && !$must_set && !empty($customer['password']);

    if ($name === '' || $phone === '') {
        $error_message = "Name and phone number are required.";
    } elseif ($new_password !== '' && strlen($new_password) < 8) {
        $error_message = "The new password must be at least 8 characters.";
    } elseif ($must_set && $new_password === '') {
        $error_message = "Please choose a new password to secure your account.";
    } elseif ($needs_current && !password_verify($current_password, $customer['password'])) {
        $error_message = "Your current password is not correct.";
    } else try {
        $query  = "UPDATE customers SET name=?, phone=?, email=?, address=?";
        $params = [$name, $phone, $email, $address];
        if (!empty($new_password)) {
            $query   .= ", password=?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        $query   .= " WHERE id=?";
        $params[] = $customer_id;

        $conn->prepare($query)->execute($params);

        $_SESSION['customer_name']  = $name;
        $_SESSION['customer_phone'] = $phone;

        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();

        if ($new_password !== '') {
            unset($_SESSION['must_set_password']);
            session_regenerate_id(true);
        }
        $success_message = "Profile updated successfully!";
    } catch (PDOException $e) {
        error_log('[profile] ' . $e->getMessage());
        $error_message = $e->getCode() == 23000
            ? "That phone number is already registered to another account."
            : "Something went wrong while saving. Please try again.";
    }
}

// Order stats for the profile sidebar
$stmt2 = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
$stmt2->execute([$customer['id']]);
$total_orders = $stmt2->fetchColumn();

$stmt2->execute([$customer['id']]);
$stmt3 = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status = 'Delivered'");
$stmt3->execute([$customer['id']]);
$delivered = $stmt3->fetchColumn();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>My Profile - AB FASHIONSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-banner {
            background: linear-gradient(135deg,#1e3a8a,#3b82f6);
            border-radius: 14px; padding: 26px 28px; color: white;
            margin-bottom: 22px; display: flex; align-items: center; gap: 20px;
        }
        .big-avatar {
            width: 76px; height: 76px; border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 34px; font-weight: 700; border: 3px solid rgba(255,255,255,0.5); flex-shrink: 0;
        }
        .profile-banner { flex-wrap: wrap; }
        .pb-info { flex: 1; min-width: 0; }
        .pb-info h2, .pb-info p { overflow-wrap: anywhere; }
        .info-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; }
        .info-row:last-child { border-bottom: none; }
        .profile-actions .btn, .stats-actions .btn { min-height: 42px; display: inline-flex; align-items: center; justify-content: center; }

        @media (max-width: 640px) {
            .profile-banner { padding: 18px 16px; gap: 14px; border-radius: 12px; margin-bottom: 16px; }
            .big-avatar { width: 58px; height: 58px; font-size: 26px; }
            .pb-info h2 { font-size: 17px !important; }
            .pb-status {
                flex-basis: 100%; margin-left: 0 !important; text-align: left !important;
                display: flex; align-items: center; justify-content: space-between; gap: 10px;
                padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.2);
            }
            .pb-status > div { margin-top: 0 !important; }
            .profile-actions { flex-direction: column; }
            .profile-actions .btn { width: 100%; }
        }
    </style>
</head>
<body>
<?php $active_page = 'profile'; include 'customer_layout.php'; ?>

<div class="main-content">

    <!-- Profile Banner -->
    <div class="profile-banner">
        <div class="big-avatar"><?php echo strtoupper(substr($customer['name'], 0, 1)); ?></div>
        <div class="pb-info">
            <h2 class="fw-bold mb-1" style="font-size:20px;"><?php echo htmlspecialchars($customer['name']); ?></h2>
            <p class="mb-1" style="opacity:.8;font-size:13px;"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($customer['phone']); ?></p>
            <?php if ($customer['email']): ?>
            <p class="mb-0" style="opacity:.8;font-size:13px;"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($customer['email']); ?></p>
            <?php endif; ?>
        </div>
        <div class="pb-status ms-auto text-end">
            <span class="badge bg-white text-success px-3 py-2">
                <i class="fas fa-check-circle me-1"></i> Active Account
            </span>
            <div style="font-size:12px;opacity:.7;margin-top:6px;">Member since <?php echo date('M Y', strtotime($customer['date_created'])); ?></div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Edit Form -->
        <div class="col-lg-8">
            <div class="form-card">
                <h5 class="fw-bold mb-4"><i class="fas fa-user-edit me-2 text-primary"></i>Edit Profile</h5>

                <?php if (!empty($_SESSION['must_set_password'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-lock me-2"></i><strong>Secure your account:</strong> you signed in with your Order ID.
                    Please choose your own password (at least 8 characters) below. / Tafadhali weka password yako mpya.
                </div>
                <?php endif; ?>
                <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo e($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">New Password <span class="text-muted fw-normal small">(leave blank to keep)</span></label>
                            <input type="password" name="new_password" class="form-control" placeholder="At least 8 characters" minlength="8" autocomplete="new-password">
                        </div>
                        <?php if (empty($_SESSION['must_set_password']) && !empty($customer['password'])): ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Current Password <span class="text-muted fw-normal small">(needed to change password or phone)</span></label>
                            <input type="password" name="current_password" class="form-control" autocomplete="current-password">
                        </div>
                        <?php endif; ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="profile-actions d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                        <button type="reset" class="btn btn-outline-secondary px-4">
                            <i class="fas fa-redo me-1"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Info -->
        <div class="col-lg-4">
            <div class="form-card mb-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Account Info</h6>
                <div class="info-row"><span class="text-muted">Account ID</span><strong>#<?php echo $customer['id']; ?></strong></div>
                <div class="info-row"><span class="text-muted">Member Since</span><strong><?php echo date('d M Y', strtotime($customer['date_created'])); ?></strong></div>
                <div class="info-row"><span class="text-muted">Role</span><strong>Customer</strong></div>
                <div class="info-row"><span class="text-muted">Status</span><span class="sbadge sb-delivered">Active</span></div>
            </div>
            <div class="form-card">
                <h6 class="fw-bold mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>My Stats</h6>
                <div class="info-row"><span class="text-muted">Total Orders</span><strong class="text-primary"><?php echo $total_orders; ?></strong></div>
                <div class="info-row"><span class="text-muted">Delivered</span><strong class="text-success"><?php echo $delivered; ?></strong></div>
                <div class="info-row"><span class="text-muted">Wallet</span><strong>TZS 0</strong></div>
                <div class="stats-actions mt-3 d-flex gap-2">
                    <a href="my_orders.php" class="btn btn-outline-primary btn-sm flex-fill">My Orders</a>
                    <a href="my_payments.php" class="btn btn-outline-secondary btn-sm flex-fill">Payments</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
