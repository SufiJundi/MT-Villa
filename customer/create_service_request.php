<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('customer');

$userId = (int) $_SESSION['user_id'];
$error = '';
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_request'])) {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $type = clean($_POST['request_type'] ?? '');
    $description = clean($_POST['description'] ?? '');

    $check = $conn->prepare("SELECT
        b.booking_id,
        b.villa_id,
        b.check_in,
        b.check_out,
        v.villa_name
        FROM bookings b
        JOIN villas v ON b.villa_id = v.villa_id
        WHERE b.booking_id = ?
        AND b.user_id = ?
        AND b.status = 'confirmed'
        AND b.check_out >= ?
        LIMIT 1");
    $check->bind_param('iis', $bookingId, $userId, $today);
    $check->execute();
    $booking = $check->get_result()->fetch_assoc();

    if (!$booking) {
        $error = 'Please select one of your current confirmed bookings.';
    } elseif ($type === '') {
        $error = 'Please select a request type.';
    } else {
        $stmt = $conn->prepare("INSERT INTO service_requests
            (user_id, booking_id, villa_id, request_type, description)
            VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('iiiss', $userId, $bookingId, $booking['villa_id'], $type, $description);

        if ($stmt->execute()) {
            $requestId = $conn->insert_id;
            $taskTitle = 'Customer Request - ' . $type;

            $housekeeping = $conn->prepare("INSERT INTO housekeeping
                (booking_id, request_id, villa_id, housekeeper_id, task_title, task_description, scheduled_date, status)
                VALUES (?, ?, ?, NULL, ?, ?, ?, 'pending')");
            $housekeeping->bind_param(
                'iiisss',
                $bookingId,
                $requestId,
                $booking['villa_id'],
                $taskTitle,
                $description,
                $today
            );
            $housekeeping->execute();

            $admin = $conn->query("SELECT user_id FROM users WHERE role = 'admin' LIMIT 1")->fetch_assoc();
            if ($admin) {
                add_notification(
                    $conn,
                    $admin['user_id'],
                    'New Housekeeping Request',
                    "{$_SESSION['full_name']} submitted a {$type} request for {$booking['villa_name']}. Booking date: {$booking['check_in']} to {$booking['check_out']}.",
                    'housekeeping',
                    'system'
                );
            }

            header('Location: service_requests.php?message=created');
            exit();
        }

        $error = 'The service request could not be submitted. Please try again.';
    }
}

$stmt = $conn->prepare("SELECT
    b.booking_id,
    b.check_in,
    b.check_out,
    v.villa_name
    FROM bookings b
    JOIN villas v ON b.villa_id = v.villa_id
    WHERE b.user_id = ?
    AND b.status = 'confirmed'
    AND b.check_out >= ?
    ORDER BY b.check_in ASC");
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$bookedVillas = $stmt->get_result();

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Request Service</h1>
            <p class="page-subtitle">Submit a housekeeping or facility request for a current confirmed booking.</p>
        </div>
        <a class="btn btn-secondary" href="service_requests.php">Back to Request Status</a>
    </div>

    <section class="card form-card">
        <h2>Create Service Request</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($bookedVillas->num_rows > 0): ?>
            <form method="POST" class="form-grid">
                <label for="booking_id">Confirmed Booking</label>
                <select id="booking_id" name="booking_id" required>
                    <option value="">Select your booked villa</option>
                    <?php while ($villa = $bookedVillas->fetch_assoc()): ?>
                        <option value="<?= (int) $villa['booking_id'] ?>">
                            <?= htmlspecialchars($villa['villa_name']) ?> — <?= htmlspecialchars($villa['check_in']) ?> to <?= htmlspecialchars($villa['check_out']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label for="request_type">Request Type</label>
                <select id="request_type" name="request_type" required>
                    <option value="Housekeeping">Housekeeping</option>
                    <option value="Facility Issue">Facility Issue</option>
                </select>

                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Provide any helpful details about your request."></textarea>

                <div class="actions action-buttons">
                    <button class="btn" type="submit" name="create_request">Submit Request</button>
                </div>
            </form>
        <?php else: ?>
            <div class="info">You need a current confirmed booking before you can submit a service request.</div>
            <a class="btn" href="villas.php">View Villas</a>
        <?php endif; ?>
    </section>
</div>

<?php include '../includes/footer.php'; ?>
