<?php 
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('housekeeper');

$id = (int) $_SESSION['user_id'];

$total = $conn->query("SELECT COUNT(*) total FROM housekeeping WHERE housekeeper_id=$id")->fetch_assoc()['total'];
$pending = $conn->query("SELECT COUNT(*) total FROM housekeeping WHERE housekeeper_id=$id AND status='pending'")->fetch_assoc()['total'];
$done = $conn->query("SELECT COUNT(*) total FROM housekeeping WHERE housekeeper_id=$id AND status='completed'")->fetch_assoc()['total'];

$tasks = $conn->query("SELECT h.task_title, h.scheduled_date, h.status, v.villa_name
    FROM housekeeping h
    JOIN villas v ON h.villa_id = v.villa_id
    WHERE h.housekeeper_id = $id
    ORDER BY FIELD(h.status, 'in_progress', 'pending', 'incomplete', 'completed'), h.scheduled_date ASC
    LIMIT 6");

include '../includes/header.php'; 
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Housekeeper Dashboard</h1>
            <p class="page-subtitle">Review your assigned tasks and their latest status.</p>
        </div>
        <a class="btn" href="tasks.php">View Tasks</a>
    </div>

    <div class="grid grid-3">
        <div class="card stat">
            <h3>Total Tasks</h3>
            <div class="num"><?= $total ?></div>
        </div>

        <div class="card stat">
            <h3>Pending</h3>
            <div class="num"><?= $pending ?></div>
        </div>

        <div class="card stat">
            <h3>Completed</h3>
            <div class="num"><?= $done ?></div>
        </div>
    </div>

    <section class="card dashboard-list-card dashboard-overview">
        <div class="dashboard-list-card__header">
            <h2>Task Status</h2>
            <a href="tasks.php">View all tasks</a>
        </div>

        <div class="dashboard-list">
            <?php if ($tasks->num_rows > 0): ?>
                <?php while ($task = $tasks->fetch_assoc()): ?>
                    <div class="dashboard-list__item">
                        <div>
                            <strong><?= htmlspecialchars($task['task_title']) ?></strong>
                            <span><?= htmlspecialchars($task['villa_name']) ?> · <?= htmlspecialchars($task['scheduled_date']) ?></span>
                        </div>
                        <div class="dashboard-list__meta">
                            <?= status_badge($task['status']) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="dashboard-list__empty">No housekeeping tasks have been assigned to you yet.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include '../includes/footer.php'; ?>
