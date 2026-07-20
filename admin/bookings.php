<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('admin'); 

$msg = '';
$auto_whatsapp_link = '';
$selectedStatus = $_GET['status'] ?? '';

if (!in_array($selectedStatus, ['confirmed', 'rejected'], true)) {
    $selectedStatus = '';
}

function format_whatsapp_phone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);

    // If Malaysia phone starts with 0, convert to 60
    if (substr($phone, 0, 1) === '0') {
        $phone = '6' . $phone;
    }

    return $phone;
}

if (isset($_GET['action'], $_GET['id'])) { 

    $id = (int)$_GET['id']; 
    $action = $_GET['action']; 

    $stmt = $conn->prepare("
        SELECT 
            b.*,
            u.full_name,
            u.user_id,
            u.phone_number,
            v.villa_name 
        FROM bookings b 
        JOIN users u ON b.user_id = u.user_id 
        JOIN villas v ON b.villa_id = v.villa_id 
        WHERE b.booking_id = ?
    ");

    $stmt->bind_param('i', $id);
    $stmt->execute();

    $b = $stmt->get_result()->fetch_assoc(); 

    if ($b && in_array($action, ['confirmed', 'rejected'])) { 

        $note = $action === 'confirmed' 
            ? 'Booking confirmed by admin.' 
            : 'Booking rejected by admin.'; 

        $stmt = $conn->prepare("
            UPDATE bookings 
            SET status = ?, admin_note = ? 
            WHERE booking_id = ?
        ");

        $stmt->bind_param('ssi', $action, $note, $id);
        $stmt->execute(); 

        if ($action === 'confirmed') {
            $title = 'Booking Confirmed';

            $message = "Hi {$b['full_name']}, your booking for {$b['villa_name']} from {$b['check_in']} to {$b['check_out']} has been CONFIRMED. Thank you for booking with Mutiara Tijarah Villa.";
        } else {
            $title = 'Booking Rejected';

            $message = "Hi {$b['full_name']}, we are sorry. Your booking for {$b['villa_name']} from {$b['check_in']} to {$b['check_out']} is not AVAILABLE. Please contact the villa owner for more details.";
        }

        // Save WhatsApp notification only
        add_notification(
            $conn,
            $b['user_id'],
            $title,
            $message,
            'booking',
            'whatsapp'
        );

        $phone = format_whatsapp_phone($b['phone_number']);

        if (!empty($phone)) {
            $wa_message = rawurlencode($message);
            $auto_whatsapp_link = "https://wa.me/$phone?text=$wa_message";
        }

        $msg = "Booking $action and WhatsApp notification recorded. WhatsApp message is ready to send.";
    }
}

$bookingQuery = "
    SELECT
        b.*,
        u.full_name,
        u.phone_number,
        v.villa_name
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN villas v ON b.villa_id = v.villa_id
";

if ($selectedStatus) {
    $bookingQuery .= ' WHERE b.status = ?';
}

$bookingQuery .= ' ORDER BY b.created_at DESC';

if ($selectedStatus) {
    $list = $conn->prepare($bookingQuery);
    $list->bind_param('s', $selectedStatus);
    $list->execute();
    $list = $list->get_result();
} else {
    $list = $conn->query($bookingQuery);
}

include '../includes/header.php'; 
?>

<?php if (!empty($auto_whatsapp_link)): ?>
    <script>
        window.open("<?= $auto_whatsapp_link ?>", "_blank");
    </script>
<?php endif; ?>

<div class="wrapper">
    <div class="page-title">
        <h1>Manage Booking Requests</h1>
    </div>

    <?php if ($msg): ?>
        <div class="success">
            <?= $msg ?>

            <?php if (!empty($auto_whatsapp_link)): ?>
                <br>
                <a class="btn btn-secondary" target="_blank" href="<?= $auto_whatsapp_link ?>">
                    Open WhatsApp Again
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="booking-filter">
        <label for="status">Filter by Status</label>
        <select id="status" name="status">
            <option value="">All Bookings</option>
            <option value="confirmed" <?= $selectedStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
            <option value="rejected" <?= $selectedStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <button type="submit">Filter</button>
        <?php if ($selectedStatus): ?>
            <a class="btn btn-secondary" href="bookings.php">Clear Filter</a>
        <?php endif; ?>
    </form>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Customer</th>
                <th>Villa</th>
                <th>Dates</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($b = $list->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($b['full_name']) ?><br>
                        <span class="small">
                            <?= htmlspecialchars($b['phone_number']) ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($b['villa_name']) ?>
                    </td>

                    <td>
                        <?= $b['check_in'] ?> -> <?= $b['check_out'] ?>
                    </td>

                    <td>
                        RM <?= number_format($b['total_price'], 2) ?>
                    </td>

                    <td>
                        <?= status_badge($b['status']) ?>
                    </td>

                    <td class="actions action-buttons">
                        <?php if ($b['status'] === 'pending'): ?>
                            <a 
                                class="btn" 
                                href="?action=confirmed&id=<?= $b['booking_id'] ?>"
                            >
                                Confirm
                            </a>

                            <a 
                                class="btn btn-danger" 
                                href="?action=rejected&id=<?= $b['booking_id'] ?>"
                            >
                                Reject
                            </a>
                        <?php endif; ?>

                        <?php if ($b['status'] === 'confirmed'): ?>
                            <a 
                                class="btn btn-gold" 
                                href="create_housekeeping_schedule.php?booking_id=<?= $b['booking_id'] ?>"
                            >
                                Schedule Cleaning
                            </a>
                        <?php elseif ($b['status'] === 'rejected'): ?>
                            <span class="small no-services">No Services</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
