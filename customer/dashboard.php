<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('customer');

$userId = (int) $_SESSION['user_id'];

$bookingStats = $conn->query("SELECT
    COUNT(*) AS total,
    SUM(status = 'pending') AS pending,
    SUM(status = 'confirmed') AS confirmed
    FROM bookings
    WHERE user_id = $userId")->fetch_assoc();

$serviceTotal = $conn->query("SELECT COUNT(*) AS total FROM service_requests WHERE user_id = $userId")
    ->fetch_assoc()['total'];

$villas = $conn->query("SELECT villa_name, location, capacity, price_per_night
    FROM villas
    WHERE status = 'available'
    ORDER BY villa_id DESC
    LIMIT 4");

$bookings = $conn->query("SELECT b.check_in, b.check_out, b.total_price, b.status, v.villa_name
    FROM bookings b
    JOIN villas v ON b.villa_id = v.villa_id
    WHERE b.user_id = $userId
    ORDER BY b.created_at DESC
    LIMIT 4");

$serviceRequests = $conn->query("SELECT r.request_type, r.status, r.created_at, v.villa_name
    FROM service_requests r
    JOIN villas v ON r.villa_id = v.villa_id
    WHERE r.user_id = $userId
    ORDER BY r.created_at DESC
    LIMIT 4");

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Customer Dashboard</h1>
            <p class="page-subtitle">A quick view of villas, bookings, and service requests.</p>
        </div>
        <a class="btn" href="villas.php">Book Villa</a>
    </div>

    <div class="grid grid-4">
        <div class="card stat">
            <h3>Total Bookings</h3>
            <div class="num"><?= (int) $bookingStats['total'] ?></div>
        </div>
        <div class="card stat">
            <h3>Pending Bookings</h3>
            <div class="num"><?= (int) $bookingStats['pending'] ?></div>
        </div>
        <div class="card stat">
            <h3>Confirmed Bookings</h3>
            <div class="num"><?= (int) $bookingStats['confirmed'] ?></div>
        </div>
        <div class="card stat">
            <h3>Service Requests</h3>
            <div class="num"><?= (int) $serviceTotal ?></div>
        </div>
    </div>

    <div class="grid grid-3 dashboard-overview">
        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Available Villas</h2>
                <a href="villas.php">View all</a>
            </div>

            <div class="dashboard-list">
                <?php if ($villas->num_rows > 0): ?>
                    <?php while ($villa = $villas->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong><?= htmlspecialchars($villa['villa_name']) ?></strong>
                                <span><?= htmlspecialchars($villa['location']) ?: 'Location not specified' ?></span>
                            </div>
                            <div class="dashboard-list__meta">
                                <small><?= (int) $villa['capacity'] ?> guests</small>
                                <small>RM <?= number_format((float) $villa['price_per_night'], 2) ?>/night</small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="dashboard-list__empty">No villas are available at the moment.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Booking Status</h2>
                <a href="bookings.php">View all</a>
            </div>

            <div class="dashboard-list">
                <?php if ($bookings->num_rows > 0): ?>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong><?= htmlspecialchars($booking['villa_name']) ?></strong>
                                <span><?= htmlspecialchars($booking['check_in']) ?> to <?= htmlspecialchars($booking['check_out']) ?></span>
                            </div>
                            <div class="dashboard-list__meta">
                                <?= status_badge($booking['status']) ?>
                                <small>RM <?= number_format((float) $booking['total_price'], 2) ?></small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="dashboard-list__empty">You have not made a booking yet.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card dashboard-list-card">
            <div class="dashboard-list-card__header">
                <h2>Service Status</h2>
                <a href="service_requests.php">View all</a>
            </div>

            <div class="dashboard-list">
                <?php if ($serviceRequests->num_rows > 0): ?>
                    <?php while ($request = $serviceRequests->fetch_assoc()): ?>
                        <div class="dashboard-list__item">
                            <div>
                                <strong><?= htmlspecialchars($request['request_type']) ?></strong>
                                <span><?= htmlspecialchars($request['villa_name']) ?> · <?= date('d M Y', strtotime($request['created_at'])) ?></span>
                            </div>
                            <div class="dashboard-list__meta">
                                <?= status_badge($request['status']) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="dashboard-list__empty">You have not submitted a service request yet.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
