<?php 
session_start(); 

$asset_prefix='../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('admin');

$c=$conn->query("SELECT COUNT(*) total FROM users WHERE role='customer'")->fetch_assoc()['total'];
$v=$conn->query("SELECT COUNT(*) total FROM villas")->fetch_assoc()['total'];
$b=$conn->query("SELECT COUNT(*) total FROM bookings WHERE status='pending'")->fetch_assoc()['total'];
$t=$conn->query("SELECT COUNT(*) total FROM housekeeping")->fetch_assoc()['total'];

$villaList = $conn->query("SELECT villa_name, location, capacity, price_per_night, status FROM villas ORDER BY created_at DESC LIMIT 5");
$bookingList = $conn->query("SELECT b.booking_id, b.check_in, b.check_out, b.status, u.full_name, v.villa_name FROM bookings b JOIN users u ON b.user_id=u.user_id JOIN villas v ON b.villa_id=v.villa_id ORDER BY b.created_at DESC LIMIT 5");
$taskList = $conn->query("
    SELECT
        h.task_title,
        h.scheduled_date,
        h.status,
        v.villa_name,
        u.full_name AS housekeeper_name
    FROM housekeeping h
    JOIN villas v ON h.villa_id = v.villa_id
    LEFT JOIN users u ON h.housekeeper_id = u.user_id
    ORDER BY
        CASE WHEN h.status = 'completed' THEN 1 ELSE 0 END,
        h.scheduled_date ASC,
        h.created_at DESC
    LIMIT 5
");

include '../includes/header.php'; ?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Admin Dashboard</h1>
        </div>
    </div>

    <div class="grid grid-4">
        <div class="card stat"><h3>Villas</h3><div class="num"><?= $v ?></div></div>
        <div class="card stat"><h3>Customers</h3><div class="num"><?= $c ?></div></div>
        <div class="card stat"><h3>Pending Bookings</h3><div class="num"><?= $b ?></div></div>
        <div class="card stat"><h3>Housekeeping Tasks</h3><div class="num"><?= $t ?></div></div>
    </div>

    <div class="grid grid-3 dashboard-overview">
        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Villas</h2>
                <a href="villas.php">View all</a>
            </div>
            <div class="dashboard-list">
                <?php if ($villaList->num_rows): ?>
                    <?php while ($villa = $villaList->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong><?= htmlspecialchars($villa['villa_name']) ?></strong>
                                <span><?= htmlspecialchars($villa['location']) ?> · <?= (int)$villa['capacity'] ?> guests</span>
                            </div>
                            <div class="dashboard-list__meta">
                                <?= status_badge($villa['status']) ?>
                                <small>RM <?= number_format($villa['price_per_night'], 2) ?>/night</small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="small dashboard-list__empty">No villas have been added yet.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Booking Process</h2>
                <a href="bookings.php">View all</a>
            </div>
            <div class="dashboard-list">
                <?php if ($bookingList->num_rows): ?>
                    <?php while ($booking = $bookingList->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong>#<?= (int)$booking['booking_id'] ?> · <?= htmlspecialchars($booking['full_name']) ?></strong>
                                <span><?= htmlspecialchars($booking['villa_name']) ?> · <?= htmlspecialchars($booking['check_in']) ?> to <?= htmlspecialchars($booking['check_out']) ?></span>
                            </div>
                            <?= status_badge($booking['status']) ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="small dashboard-list__empty">No booking requests yet.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Housekeeping Tasks</h2>
                <a href="housekeeping_tasks.php">View all</a>
            </div>
            <div class="dashboard-list">
                <?php if ($taskList->num_rows): ?>
                    <?php while ($task = $taskList->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong><?= htmlspecialchars($task['task_title']) ?></strong>
                                <span><?= htmlspecialchars($task['villa_name']) ?> · <?= htmlspecialchars($task['scheduled_date']) ?></span>
                                <span><?= htmlspecialchars($task['housekeeper_name'] ?: 'Not assigned') ?></span>
                            </div>
                            <?= status_badge($task['status']) ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="small dashboard-list__empty">No housekeeping tasks yet.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
