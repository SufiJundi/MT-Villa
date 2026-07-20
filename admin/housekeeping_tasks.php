<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$msg = $_GET['message'] ?? '';

if (isset($_GET['delete'])) {
    $taskId = (int) $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM housekeeping WHERE task_id=?');
    $stmt->bind_param('i', $taskId);
    $msg = $stmt->execute() ? 'Schedule deleted.' : 'Delete failed.';
}

$tasks = $conn->query("
    SELECT
        h.*,
        u.full_name AS housekeeper_name,
        v.villa_name
    FROM housekeeping h
    LEFT JOIN users u ON h.housekeeper_id = u.user_id
    JOIN villas v ON h.villa_id = v.villa_id
    ORDER BY h.scheduled_date DESC, h.created_at DESC
");

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Housekeeping Task List</h1>
            <p class="small">View, assign, and update housekeeping schedules.</p>
        </div>
        <div class="actions action-buttons">
            <a class="btn" href="create_housekeeping_schedule.php">Create Schedule</a>
            <a class="btn btn-secondary" href="housekeeping_history.php">View History</a>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Task</th>
                <th>Villa</th>
                <th>Housekeeper</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($task = $tasks->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($task['task_title']) ?></td>
                    <td><?= htmlspecialchars($task['villa_name']) ?></td>
                    <td>
                        <?= $task['housekeeper_name'] ? htmlspecialchars($task['housekeeper_name']) : '<span class="badge badge-pending">Not assigned</span>' ?>
                    </td>
                    <td><?= htmlspecialchars($task['scheduled_date']) ?></td>
                    <td><?= status_badge($task['status']) ?></td>
                    <td class="actions action-buttons">
                        <?php if ($task['status'] === 'completed'): ?>
                            <span class="small no-services">No action</span>
                        <?php else: ?>
                            <a class="btn btn-secondary" href="create_housekeeping_schedule.php?edit=<?= $task['task_id'] ?>">Edit</a>
                            <a class="btn btn-danger" onclick="return confirmAction('Delete task?')" href="?delete=<?= $task['task_id'] ?>">Delete</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
