<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('customer'); 

$uid = $_SESSION['user_id']; 
$msg = $_GET['message'] ?? '';
$error = '';

$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: create_service_request.php');
    exit();
}

/*
Only show villas that belong to the customer's confirmed booking.
This prevents customer from requesting housekeeping for villas they did not book.
*/
$stmt = $conn->prepare("
    SELECT 
        b.booking_id,
        b.check_in,
        b.check_out,
        v.villa_id,
        v.villa_name
    FROM bookings b
    JOIN villas v ON b.villa_id = v.villa_id
    WHERE b.user_id = ?
    AND b.status = 'confirmed'
    AND b.check_out >= ?
    ORDER BY b.check_in ASC
");

$stmt->bind_param('is', $uid, $today);
$stmt->execute();
$booked_villas = $stmt->get_result();


if (isset($_POST['create_request'])) {

    $booking_id = (int)$_POST['booking_id'];
    $type = clean($_POST['request_type']);
    $desc = clean($_POST['description']);

    /*
    Validate booking again.
    This prevents customer from changing the form value manually.
    */
    $check = $conn->prepare("
        SELECT 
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
        LIMIT 1
    ");

    $check->bind_param('iis', $booking_id, $uid, $today);
    $check->execute();
    $booking = $check->get_result()->fetch_assoc();

    if (!$booking) {
        $error = 'Invalid request. You can only request housekeeping for your confirmed booked villa.';
    } else {

        $villa_id = $booking['villa_id'];
        $villa_name = $booking['villa_name'];

        /*
        1. Insert into service_requests table
        */
        $stmt = $conn->prepare("
            INSERT INTO service_requests
            (user_id, booking_id, villa_id, request_type, description)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            'iiiss',
            $uid,
            $booking_id,
            $villa_id,
            $type,
            $desc
        );

        if ($stmt->execute()) {

            /*
            Get the service request ID that was just created.
            This ID will be linked to housekeeping schedule.
            */
            $request_id = $conn->insert_id;

            /*
            2. Auto insert into housekeeping table.
            housekeeper_id is NULL because admin will assign later.
            */
            $task_title = 'Customer Request - ' . $type;
            $task_description = $desc;
            $scheduled_date = $today;

            $housekeeping = $conn->prepare("
                INSERT INTO housekeeping
                (booking_id, request_id, villa_id, housekeeper_id, task_title, task_description, scheduled_date, status)
                VALUES (?, ?, ?, NULL, ?, ?, ?, 'pending')
            ");

            $housekeeping->bind_param(
                'iiisss',
                $booking_id,
                $request_id,
                $villa_id,
                $task_title,
                $task_description,
                $scheduled_date
            );

            $housekeeping->execute();

            /*
            3. Send notification to admin/owner.
            Notification includes villa name.
            */
            $admin = $conn->query("
                SELECT user_id 
                FROM users 
                WHERE role = 'admin' 
                LIMIT 1
            ")->fetch_assoc();

            if ($admin) {
                add_notification(
                    $conn,
                    $admin['user_id'],
                    'New Housekeeping Request',
                    "{$_SESSION['full_name']} submitted a housekeeping request for {$villa_name}. Booking date: {$booking['check_in']} to {$booking['check_out']}. Request type: {$type}.",
                    'housekeeping',
                    'system'
                );
            }

            $msg = 'Housekeeping request submitted. Admin will assign a housekeeper.';
        } else {
            $error = 'Failed.';
        }
    }
}


/*
Display customer housekeeping request status.
*/
$stmt = $conn->prepare("
    SELECT 
        r.*,
        v.villa_name,
        b.check_in,
        b.check_out
    FROM service_requests r
    JOIN villas v ON r.villa_id = v.villa_id
    LEFT JOIN bookings b ON r.booking_id = b.booking_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");

$stmt->bind_param('i', $uid);
$stmt->execute();
$req = $stmt->get_result();

include '../includes/header.php'; 
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Service Requests</h1>
            <p class="page-subtitle">Track the progress of your housekeeping and facility requests.</p>
        </div>
        <a class="btn" href="create_service_request.php">Request Service</a>
    </div>

    <?php if ($msg === 'created'): ?>
        <div class="success">Your service request was submitted. An administrator will review it shortly.</div>
    <?php endif; ?>

    <div class="card table-wrap">
        <h2>Request Status</h2>

        <?php if ($req->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Villa</th>
                    <th>Booking Date</th>
                    <th>Request Type</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>

                <?php while ($request = $req->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($request['villa_name']) ?></td>
                        <td>
                            <?php if (!empty($request['check_in'])): ?>
                                <?= htmlspecialchars($request['check_in']) ?> to <?= htmlspecialchars($request['check_out']) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($request['request_type']) ?></td>
                        <td><?= status_badge($request['status']) ?></td>
                        <td><?= date('d M Y, g:i A', strtotime($request['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="dashboard-list__empty">No service requests have been submitted yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
