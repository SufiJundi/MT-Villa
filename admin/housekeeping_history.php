<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$tasks = $conn->query('SELECT h.*, u.full_name housekeeper_name, v.villa_name FROM housekeeping h JOIN users u ON h.housekeeper_id=u.user_id JOIN villas v ON h.villa_id=v.villa_id ORDER BY h.updated_at DESC, h.created_at DESC');

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <h1>Housekeeping History</h1>
        <a class="btn" href="housekeeping_tasks.php">Back</a>
    </div>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Task</th>
                <th>Villa</th>
                <th>Housekeeper</th>
                <th>Date</th>
                <th>Status</th>
                <th>Updated</th>
            </tr>
            <?php while ($task = $tasks->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($task['task_title']) ?></td>
                    <td><?= htmlspecialchars($task['villa_name']) ?></td>
                    <td><?= htmlspecialchars($task['housekeeper_name']) ?></td>
                    <td><?= $task['scheduled_date'] ?></td>
                    <td><?= status_badge($task['status']) ?></td>
                    <td><?= $task['updated_at'] ?: $task['created_at'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
