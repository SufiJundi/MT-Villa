<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$error = '';
$edit = null;

if (isset($_GET['edit'])) {
    $taskId = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM housekeeping WHERE task_id=?');
    $stmt->bind_param('i', $taskId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();

    if (!$edit) {
        header('Location: housekeeping_tasks.php?message=' . urlencode('Housekeeping task not found.'));
        exit();
    }
}

if (isset($_POST['save_task'])) {
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $bookingId = !empty($_POST['booking_id']) ? (int) $_POST['booking_id'] : null;
    $requestId = !empty($_POST['request_id']) ? (int) $_POST['request_id'] : null;
    $villaId = (int) $_POST['villa_id'];
    $housekeeperId = !empty($_POST['housekeeper_id']) ? (int) $_POST['housekeeper_id'] : null;
    $title = clean($_POST['task_title']);
    $description = clean($_POST['task_description']);
    $scheduledDate = $_POST['scheduled_date'];
    $status = $_POST['status'];

    if (empty($housekeeperId)) {
        $error = 'Please assign a housekeeper.';
    } elseif ($taskId) {
        $oldTask = $conn->prepare('SELECT housekeeper_id FROM housekeeping WHERE task_id=?');
        $oldTask->bind_param('i', $taskId);
        $oldTask->execute();
        $oldHousekeeperId = $oldTask->get_result()->fetch_assoc()['housekeeper_id'] ?? null;

        $stmt = $conn->prepare('UPDATE housekeeping SET booking_id=?, request_id=?, villa_id=?, housekeeper_id=?, task_title=?, task_description=?, scheduled_date=?, status=?, updated_at=NOW() WHERE task_id=?');
        $stmt->bind_param('iiiissssi', $bookingId, $requestId, $villaId, $housekeeperId, $title, $description, $scheduledDate, $status, $taskId);

        if ($stmt->execute()) {
            if ($housekeeperId !== $oldHousekeeperId) {
                add_notification($conn, $housekeeperId, 'New Housekeeping Task', "You have been assigned: $title on $scheduledDate.", 'housekeeping', 'system');
            }

            header('Location: housekeeping_tasks.php?message=' . urlencode('Schedule updated.'));
            exit();
        }

        $error = 'Schedule could not be updated.';
    } else {
        $stmt = $conn->prepare('INSERT INTO housekeeping (booking_id, request_id, villa_id, housekeeper_id, task_title, task_description, scheduled_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('iiiissss', $bookingId, $requestId, $villaId, $housekeeperId, $title, $description, $scheduledDate, $status);

        if ($stmt->execute()) {
            add_notification($conn, $housekeeperId, 'New Housekeeping Task', "You have been assigned: $title on $scheduledDate.", 'housekeeping', 'system');
            header('Location: housekeeping_tasks.php?message=' . urlencode('Schedule created and notification sent.'));
            exit();
        }

        $error = 'Schedule could not be created.';
    }

    $edit = [
        'task_id' => $taskId,
        'booking_id' => $bookingId,
        'request_id' => $requestId,
        'villa_id' => $villaId,
        'housekeeper_id' => $housekeeperId,
        'task_title' => $title,
        'task_description' => $description,
        'scheduled_date' => $scheduledDate,
        'status' => $status,
    ];
}

$villas = $conn->query('SELECT * FROM villas ORDER BY villa_name ASC');
$staff = $conn->query("SELECT * FROM users WHERE role='housekeeper' ORDER BY full_name ASC");
$bookings = $conn->query("SELECT b.*, v.villa_name FROM bookings b JOIN villas v ON b.villa_id=v.villa_id WHERE b.status='confirmed' ORDER BY b.check_out DESC");
$requests = $conn->query("SELECT r.*, v.villa_name FROM service_requests r JOIN villas v ON r.villa_id=v.villa_id WHERE r.status IN('pending','approved') ORDER BY r.created_at DESC");

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1><?= $edit ? 'Update Housekeeping Schedule' : 'Create Housekeeping Schedule' ?></h1>
            <p class="small">Assign a housekeeper and set the work schedule.</p>
        </div>
        <a class="btn btn-secondary" href="housekeeping_tasks.php">Back to Task List</a>
    </div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card form-card">
        <form method="POST" class="form-grid">
            <input type="hidden" name="task_id" value="<?= (int) ($edit['task_id'] ?? 0) ?>">

            <label for="booking_id">Related Booking</label>
            <select id="booking_id" name="booking_id">
                <option value="">Not related</option>
                <?php while ($booking = $bookings->fetch_assoc()): ?>
                    <option value="<?= $booking['booking_id'] ?>" <?= ($edit['booking_id'] ?? ($_GET['booking_id'] ?? '')) == $booking['booking_id'] ? 'selected' : '' ?>>
                        #<?= $booking['booking_id'] ?> - <?= htmlspecialchars($booking['villa_name']) ?> checkout <?= $booking['check_out'] ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="request_id">Related Request</label>
            <select id="request_id" name="request_id">
                <option value="">Not related</option>
                <?php while ($request = $requests->fetch_assoc()): ?>
                    <option value="<?= $request['request_id'] ?>" <?= ($edit['request_id'] ?? '') == $request['request_id'] ? 'selected' : '' ?>>
                        #<?= $request['request_id'] ?> - <?= htmlspecialchars($request['villa_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="villa_id">Villa</label>
            <select id="villa_id" name="villa_id" required>
                <?php while ($villa = $villas->fetch_assoc()): ?>
                    <option value="<?= $villa['villa_id'] ?>" <?= ($edit['villa_id'] ?? '') == $villa['villa_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($villa['villa_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="housekeeper_id">Housekeeper</label>
            <select id="housekeeper_id" name="housekeeper_id" required>
                <option value="">Select a housekeeper</option>
                <?php while ($housekeeper = $staff->fetch_assoc()): ?>
                    <option value="<?= $housekeeper['user_id'] ?>" <?= ($edit['housekeeper_id'] ?? '') == $housekeeper['user_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($housekeeper['full_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="task_title">Task Title</label>
            <input id="task_title" name="task_title" required value="<?= htmlspecialchars($edit['task_title'] ?? 'Post-checkout housekeeping') ?>">

            <label for="task_description">Description</label>
            <textarea id="task_description" name="task_description"><?= htmlspecialchars($edit['task_description'] ?? '') ?></textarea>

            <label for="scheduled_date">Scheduled Date</label>
            <input id="scheduled_date" type="date" name="scheduled_date" required value="<?= htmlspecialchars($edit['scheduled_date'] ?? date('Y-m-d')) ?>">

            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['pending', 'in_progress', 'completed', 'incomplete'] as $status): ?>
                    <option value="<?= $status ?>" <?= ($edit['status'] ?? 'pending') === $status ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('_', ' ', $status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="save_task"><?= $edit ? 'Update Schedule' : 'Create Schedule' ?></button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
