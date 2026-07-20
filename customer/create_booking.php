<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('customer'); 

$uid = $_SESSION['user_id']; 
$error = '';
$success = ''; 

// Today date
$today = date('Y-m-d');

$villa_id = (int)($_GET['villa_id'] ?? 0); 

$stmt = $conn->prepare('SELECT * FROM villas WHERE villa_id=?');
$stmt->bind_param('i', $villa_id);
$stmt->execute();

$villa = $stmt->get_result()->fetch_assoc(); 

if (!$villa) {
    die('Villa not found.');
}

if (isset($_POST['create_booking'])) { 

    $in = $_POST['check_in'];
    $out = $_POST['check_out']; 

    // Validation: cannot book past date
    if ($in < $today) {
        $error = 'Check-in date cannot be in the past. Please select today or a future date.';
    } elseif ($out <= $in) {
        $error = 'Check-out date must be after check-in date.';
    } elseif (booking_overlap($conn, $villa_id, $in, $out)) {
        $error = 'This villa is not available for the selected dates.'; 
    } else {

        $total = calculate_total($in, $out, $villa['price_per_night']);

        $stmt = $conn->prepare('INSERT INTO bookings(user_id, villa_id, check_in, check_out, total_price) VALUES(?,?,?,?,?)');
        $stmt->bind_param('iissd', $uid, $villa_id, $in, $out, $total); 
      
        if ($stmt->execute()) { 

            $admin = $conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetch_assoc(); 
            
            if ($admin) {
                add_notification(
                    $conn,
                    $admin['user_id'],
                    'New Booking Request',
                    "{$_SESSION['full_name']} created a booking for {$villa['villa_name']} from $in to $out.",
                    'booking',
                    'system'
                ); 
            }

            $success = 'Booking submitted successfully. Please wait for admin confirmation.';
        } else {
            $error = 'Booking failed.'; 
        }
    }
}

include '../includes/header.php'; 
?>

<div class="wrapper">
    <div class="card form-card">
        <h1>Create Booking</h1>

        <p>
            <b><?= htmlspecialchars($villa['villa_name']) ?></b> — 
            RM <?= number_format($villa['price_per_night'], 2) ?> / night
        </p>

        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">
                <?= $success ?> 
                <a href="bookings.php">View status</a>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-grid">
            <label>Check-in Date</label>
            <input 
                type="date" 
                name="check_in" 
                id="check_in" 
                min="<?= $today ?>" 
                required
            >

            <label>Check-out Date</label>
            <input 
                type="date" 
                name="check_out" 
                id="check_out" 
                min="<?= $today ?>" 
                required
            >

            <button name="create_booking">Submit Booking</button>
        </form>
    </div>
</div>

<script>
document.getElementById("check_in").addEventListener("change", function () {
    let checkIn = this.value;
    let checkOut = document.getElementById("check_out");

    if (checkIn) {
        let nextDay = new Date(checkIn);
        nextDay.setDate(nextDay.getDate() + 1);

        let yyyy = nextDay.getFullYear();
        let mm = String(nextDay.getMonth() + 1).padStart(2, '0');
        let dd = String(nextDay.getDate()).padStart(2, '0');

        let minCheckOut = `${yyyy}-${mm}-${dd}`;

        checkOut.min = minCheckOut;

        if (checkOut.value <= checkIn) {
            checkOut.value = "";
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>