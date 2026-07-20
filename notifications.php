<?php
session_start();

$asset_prefix = '';

include 'config.php';
include 'includes/functions.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

$uid = $_SESSION['user_id'];
mark_read($conn, $uid);

$stmt = $conn->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$notifications = $stmt->get_result();

include 'includes/header.php';
?>

<div class="wrapper">
    <div class="page-title"><h1>Notifications</h1></div>

    <div class="grid">
        <?php if ($notifications->num_rows === 0): ?>
            <div class="card">No notifications yet.</div>
        <?php endif; ?>

        <?php while ($notification = $notifications->fetch_assoc()): ?>
            <div class="card">
                <h3><?= htmlspecialchars($notification['title']) ?> <?= status_badge($notification['status']) ?></h3>
                <p><?= nl2br(htmlspecialchars($notification['message'])) ?></p>
                <p class="small">
                    Type: <?= htmlspecialchars($notification['type']) ?> |
                    Channel: <?= htmlspecialchars($notification['channel']) ?> |
                    <?= $notification['created_at'] ?>
                </p>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
