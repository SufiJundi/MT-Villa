<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('housekeeper');

$id = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT h.*, v.villa_name FROM housekeeping h JOIN villas v ON h.villa_id=v.villa_id WHERE h.housekeeper_id=? ORDER BY h.updated_at DESC, h.created_at DESC');
$stmt->bind_param('i', $id);
$stmt->execute();
$tasks = $stmt->get_result();

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title"><h1>My Task History</h1></div>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Task</th>
                <th>Villa</th>
                <th>Date</th>
                <th>Status</th>
                <th>Updated</th>
            </tr>
            <?php while ($task = $tasks->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($task['task_title']) ?></td>
                    <td><?= htmlspecialchars($task['villa_name']) ?></td>
                    <td><?= $task['scheduled_date'] ?></td>
                    <td><?= status_badge($task['status']) ?></td>
                    <td><?= $task['updated_at'] ?: $task['created_at'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
