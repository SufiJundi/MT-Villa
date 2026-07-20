<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('admin'); 

$redirect = isset($_GET['booking_id'])
    ? 'create_housekeeping_schedule.php?booking_id=' . (int) $_GET['booking_id']
    : 'housekeeping_tasks.php';

header('Location: ' . $redirect);
exit();

$msg = '';
$error = '';

if (isset($_POST['save_task'])) {

    $tid = $_POST['task_id'] ?? '';
    $booking_id = !empty($_POST['booking_id']) ? (int)$_POST['booking_id'] : null;
    $request_id = !empty($_POST['request_id']) ? (int)$_POST['request_id'] : null;
    $villa_id = (int)$_POST['villa_id'];
    $hid = !empty($_POST['housekeeper_id']) ? (int)$_POST['housekeeper_id'] : null;
    $title = clean($_POST['task_title']);
    $desc = clean($_POST['task_description']);
    $date = $_POST['scheduled_date'];
    $status = $_POST['status'];

    if ($tid) {

        // Get old housekeeper before update
        $old = $conn->prepare("SELECT housekeeper_id FROM housekeeping WHERE task_id=?");
        $old->bind_param("i", $tid);
        $old->execute();
        $old_data = $old->get_result()->fetch_assoc();
        $old_housekeeper = $old_data['housekeeper_id'] ?? null;

        $stmt = $conn->prepare("
            UPDATE housekeeping 
            SET booking_id=?,
                request_id=?,
                villa_id=?,
                housekeeper_id=?,
                task_title=?,
                task_description=?,
                scheduled_date=?,
                status=?,
                updated_at=NOW()
            WHERE task_id=?
        ");

        $stmt->bind_param(
            'iiiissssi',
            $booking_id,
            $request_id,
            $villa_id,
            $hid,
            $title,
            $desc,
            $date,
            $status,
            $tid
        );

        if ($stmt->execute()) {

            // Notify housekeeper only when admin assigns or changes housekeeper
            if (!empty($hid) && $hid != $old_housekeeper) {
                add_notification(
                    $conn,
                    $hid,
                    'New Housekeeping Task',
                    "You have been assigned: $title on $date.",
                    'housekeeping',
                    'system'
                );
            }

            $msg = 'Schedule updated.';
        } else {
            $error = 'Failed.';
        }

    } else {

        if (empty($hid)) {
            $error = 'Please assign a housekeeper.';
        } else {

            $stmt = $conn->prepare("
                INSERT INTO housekeeping
                (booking_id, request_id, villa_id, housekeeper_id, task_title, task_description, scheduled_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                'iiiissss',
                $booking_id,
                $request_id,
                $villa_id,
                $hid,
                $title,
                $desc,
                $date,
                $status
            );

            if ($stmt->execute()) {
                add_notification(
                    $conn,
                    $hid,
                    'New Housekeeping Task',
                    "You have been assigned: $title on $date.",
                    'housekeeping',
                    'system'
                );

                $msg = 'Schedule created and notification sent.';
            } else {
                $error = 'Failed to create task.';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare('DELETE FROM housekeeping WHERE task_id=?');
    $stmt->bind_param('i', $id);

    $msg = $stmt->execute() ? 'Schedule deleted.' : 'Delete failed.';
}

$edit = null;

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare('SELECT * FROM housekeeping WHERE task_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $edit = $stmt->get_result()->fetch_assoc();
}

$villas = $conn->query('SELECT * FROM villas ORDER BY villa_name ASC');

$staff = $conn->query("
    SELECT * 
    FROM users 
    WHERE role='housekeeper'
    ORDER BY full_name ASC
");

$bookings = $conn->query("
    SELECT b.*, v.villa_name 
    FROM bookings b 
    JOIN villas v ON b.villa_id = v.villa_id 
    WHERE b.status = 'confirmed'
    ORDER BY b.check_out DESC
");

$requests = $conn->query("
    SELECT r.*, v.villa_name 
    FROM service_requests r 
    JOIN villas v ON r.villa_id = v.villa_id 
    WHERE r.status IN('pending','approved')
    ORDER BY r.created_at DESC
");

/*
Important:
LEFT JOIN users is used because customer request auto-created tasks
may not have housekeeper assigned yet.
*/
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
        <h1>Manage Housekeeping Schedule</h1>
        <a class="btn btn-secondary" href="housekeeping_history.php">View History</a>
    </div>

    <?php if ($msg): ?>
        <div class="success"><?= $msg ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <div class="grid grid-2">

        <div class="card">
            <h2><?= $edit ? 'Update' : 'Create' ?> Housekeeping Schedule</h2>

            <form method="POST" class="form-grid">

                <input 
                    type="hidden" 
                    name="task_id" 
                    value="<?= $edit['task_id'] ?? '' ?>"
                >

                <label>Related Booking</label>
                <select name="booking_id">
                    <option value="">Not related</option>

                    <?php while ($b = $bookings->fetch_assoc()): ?>
                        <option 
                            value="<?= $b['booking_id'] ?>" 
                            <?= (($edit['booking_id'] ?? ($_GET['booking_id'] ?? '')) == $b['booking_id']) ? 'selected' : '' ?>
                        >
                            #<?= $b['booking_id'] ?> - <?= htmlspecialchars($b['villa_name']) ?> checkout <?= $b['check_out'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Related Request</label>
                <select name="request_id">
                    <option value="">Not related</option>

                    <?php while ($r = $requests->fetch_assoc()): ?>
                        <option 
                            value="<?= $r['request_id'] ?>" 
                            <?= (($edit['request_id'] ?? '') == $r['request_id']) ? 'selected' : '' ?>
                        >
                            #<?= $r['request_id'] ?> - <?= htmlspecialchars($r['villa_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Villa</label>
                <select name="villa_id" required>
                    <?php while ($v = $villas->fetch_assoc()): ?>
                        <option 
                            value="<?= $v['villa_id'] ?>" 
                            <?= (($edit['villa_id'] ?? '') == $v['villa_id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($v['villa_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Housekeeper</label>
                <select name="housekeeper_id">
                    <option value="">Not assigned yet</option>

                    <?php while ($s = $staff->fetch_assoc()): ?>
                        <option 
                            value="<?= $s['user_id'] ?>" 
                            <?= (($edit['housekeeper_id'] ?? '') == $s['user_id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($s['full_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Task Title</label>
                <input 
                    name="task_title" 
                    required 
                    value="<?= htmlspecialchars($edit['task_title'] ?? 'Post-checkout housekeeping') ?>"
                >

                <label>Description</label>
                <textarea name="task_description"><?= htmlspecialchars($edit['task_description'] ?? '') ?></textarea>

                <label>Scheduled Date</label>
                <input 
                    type="date" 
                    name="scheduled_date" 
                    required 
                    value="<?= htmlspecialchars($edit['scheduled_date'] ?? date('Y-m-d')) ?>"
                >

                <label>Status</label>
                <select name="status">
                    <?php foreach (['pending','in_progress','completed','incomplete'] as $s): ?>
                        <option 
                            value="<?= $s ?>" 
                            <?= (($edit['status'] ?? 'pending') == $s) ? 'selected' : '' ?>
                        >
                            <?= ucfirst(str_replace('_', ' ', $s)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button name="save_task">Save Task</button>
            </form>
        </div>

        <div class="card table-wrap">
            <h2>Task List</h2>

            <table>
                <tr>
                    <th>Task</th>
                    <th>Villa</th>
                    <th>Housekeeper</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php while ($t = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($t['task_title']) ?></td>

                        <td><?= htmlspecialchars($t['villa_name']) ?></td>

                        <td>
                            <?php if (!empty($t['housekeeper_name'])): ?>
                                <?= htmlspecialchars($t['housekeeper_name']) ?>
                            <?php else: ?>
                                <span class="badge badge-pending">Not assigned</span>
                            <?php endif; ?>
                        </td>

                        <td><?= $t['scheduled_date'] ?></td>

                        <td><?= status_badge($t['status']) ?></td>

                        <td class="actions">
                            <a 
                                class="btn btn-secondary" 
                                href="?edit=<?= $t['task_id'] ?>"
                            >
                                Assign
                            </a>

                            <a 
                                class="btn btn-danger" 
                                onclick="return confirmAction('Delete task?')" 
                                href="?delete=<?= $t['task_id'] ?>"
                            >
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

            </table>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
