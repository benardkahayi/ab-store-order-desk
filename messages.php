<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/contact_lib.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit;
}

ensure_contact_table($conn);

// One-click actions (protected by the CSRF token in the link)
if (isset($_GET['mark'])) {
    require_csrf_param();
    $id = (int)$_GET['mark'];
    $read = ($_GET['read'] ?? '1') === '1' ? 1 : 0;
    $conn->prepare("UPDATE contact_messages SET is_read = ? WHERE id = ?")->execute([$read, $id]);
    header("Location: messages.php"); exit;
}
if (isset($_GET['delete'])) {
    require_csrf_param();
    $conn->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: messages.php?deleted=1"); exit;
}

$messages = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 500")->fetchAll();
$unread   = count(array_filter($messages, fn($m) => !$m['is_read']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - AB FASHIONSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .msg-card { background:#fff; border-radius:12px; padding:18px 20px; margin-bottom:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); }
        .msg-card.unread { border-left:4px solid #0d6efd; }
        .msg-meta { font-size:12.5px; color:#64748b; }
        .msg-body { white-space:pre-wrap; margin:10px 0 0; font-size:14px; }
    </style>
</head>
<body>
<?php $active_page = 'messages'; include 'admin_layout.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-envelope me-2 text-primary"></i>Messages</h1>
            <p>Messages sent from the website contact form</p>
        </div>
        <span class="badge bg-primary px-3 py-2" style="font-size:13px;"><?php echo $unread; ?> Unread</span>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success mb-3"><i class="fas fa-check-circle me-2"></i>Message deleted.</div>
    <?php endif; ?>

    <?php if (!$messages): ?>
        <div class="msg-card text-center text-muted py-5">
            <i class="fas fa-inbox fa-2x mb-2"></i><br>No messages yet.
        </div>
    <?php endif; ?>

    <?php foreach ($messages as $m): ?>
        <div class="msg-card <?php echo $m['is_read'] ? '' : 'unread'; ?>">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <strong><?php echo e($m['subject']); ?></strong>
                    <div class="msg-meta">
                        <?php echo e($m['name']); ?> ·
                        <a href="mailto:<?php echo e(rawurlencode($m['email'])); ?>?subject=<?php echo e(rawurlencode('Re: ' . $m['subject'])); ?>"><?php echo e($m['email']); ?></a> ·
                        <?php echo e(date('d M Y, H:i', strtotime($m['created_at']))); ?>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-start">
                    <?php if ($m['is_read']): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="messages.php?mark=<?php echo (int)$m['id']; ?>&read=0<?php echo csrf_query(); ?>">Mark unread</a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline-primary" href="messages.php?mark=<?php echo (int)$m['id']; ?>&read=1<?php echo csrf_query(); ?>">Mark read</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-danger" href="messages.php?delete=<?php echo (int)$m['id']; ?><?php echo csrf_query(); ?>"
                       onclick="return confirm('Delete this message?')"><i class="fas fa-trash"></i></a>
                </div>
            </div>
            <p class="msg-body"><?php echo e($m['message']); ?></p>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
