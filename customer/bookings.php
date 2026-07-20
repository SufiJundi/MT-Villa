<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('customer');

$uid = $_SESSION['user_id'];
$msg = '';

if (isset($_GET['cancel'])) {
    $id = (int) $_GET['cancel'];
    $stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE booking_id=? AND user_id=? AND status='pending'");
    $stmt->bind_param('ii', $id, $uid);
    $msg = $stmt->execute() ? 'Booking cancelled.' : 'Cancel failed.';
}

$stmt = $conn->prepare('SELECT b.*, v.villa_name FROM bookings b JOIN villas v ON b.villa_id=v.villa_id WHERE b.user_id=? ORDER BY b.created_at DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$list = $stmt->get_result();

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <h1>My Bookings</h1>
        <a class="btn" href="villas.php">New Booking</a>
    </div>

    <?php if ($msg): ?>
        <div class="success"><?= $msg ?></div>
    <?php endif; ?>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Villa</th>
                <th>Dates</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php while ($booking = $list->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($booking['villa_name']) ?></td>
                    <td><?= $booking['check_in'] ?> to <?= $booking['check_out'] ?></td>
                    <td>RM <?= number_format($booking['total_price'], 2) ?></td>
                    <td><?= status_badge($booking['status']) ?></td>
                    <td>
                        <?php if ($booking['status'] === 'pending'): ?>
                            <a class="btn btn-danger" onclick="return confirmAction('Cancel booking?')" href="?cancel=<?= $booking['booking_id'] ?>">Cancel</a>
                        <?php else: ?>
                            <span class="small">No action</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
