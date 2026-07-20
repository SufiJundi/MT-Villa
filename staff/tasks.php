<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('housekeeper');

$id = $_SESSION['user_id'];
$msg = '';

if (isset($_POST['update_status'])) {
    $taskId = (int) $_POST['task_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare('UPDATE housekeeping SET status=?, updated_at=NOW() WHERE task_id=? AND housekeeper_id=?');
    $stmt->bind_param('sii', $status, $taskId, $id);

    if ($stmt->execute()) {
        $admin = $conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetch_assoc();

        if ($admin) {
            add_notification(
                $conn,
                $admin['user_id'],
                'Housekeeping Status Updated',
                "{$_SESSION['full_name']} updated task #$taskId to $status.",
                'housekeeping',
                'system'
            );
        }

        $msg = 'Task status updated.';
    }
}

$stmt = $conn->prepare("SELECT h.*, v.villa_name FROM housekeeping h JOIN villas v ON h.villa_id=v.villa_id WHERE h.housekeeper_id=? AND h.status!='completed' ORDER BY h.scheduled_date ASC");
$stmt->bind_param('i', $id);
$stmt->execute();
$tasks = $stmt->get_result();

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title"><h1>Assigned Housekeeping Tasks</h1></div>

    <?php if ($msg): ?>
        <div class="success"><?= $msg ?></div>
    <?php endif; ?>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Task</th>
                <th>Villa</th>
                <th>Date</th>
                <th>Status</th>
                <th>Update</th>
            </tr>
            <?php while ($task = $tasks->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($task['task_title']) ?><br>
                        <span class="small"><?= htmlspecialchars($task['task_description']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($task['villa_name']) ?></td>
                    <td><?= $task['scheduled_date'] ?></td>
                    <td><?= status_badge($task['status']) ?></td>
                    <td>
                        <form method="POST" class="actions">
                            <input type="hidden" name="task_id" value="<?= $task['task_id'] ?>">
                            <select name="status">
                                <?php foreach (['pending', 'completed'] as $status): ?>
                                    <option value="<?= $status ?>" <?= $task['status'] === $status ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $status)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button name="update_status">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
