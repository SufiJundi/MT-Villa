<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('customer'); 

$villas = $conn->query("SELECT * FROM villas WHERE status='available' ORDER BY villa_id DESC"); 

include '../includes/header.php'; 
?>

<div class="wrapper">
    <div class="page-title">
        <h1>Available Villas</h1>
    </div>

    <div class="grid grid-2">

        <?php while($v = $villas->fetch_assoc()): ?>

            <?php
            $image = $v['image'];

            if (empty($image)) {
                $image = 'assets/images/villa-placeholder.svg';
            }

            if ($image === 'villa-placeholder.svg') {
                $image = 'assets/images/villa-placeholder.svg';
            }

            $image_path = '../' . $image;
            ?>

            <div class="card villa-card">

                <div class="villa-img">
                    <img 
                        src="<?= htmlspecialchars($image_path) ?>" 
                        alt="<?= htmlspecialchars($v['villa_name']) ?>"
                    >
                </div>

                <div class="villa-content">
                    <h2><?= htmlspecialchars($v['villa_name']) ?></h2>

                    <p>
                        <b>Location:</b> <?= htmlspecialchars($v['location']) ?>
                    </p>

                    <p>
                        <?= htmlspecialchars($v['description']) ?>
                    </p>

                    <p>
                        <b>Facilities:</b> <?= htmlspecialchars($v['facilities']) ?>
                    </p>

                    <p>
                        <b>Capacity:</b> <?= $v['capacity'] ?> guests
                    </p>

                    <p>
                        <b>Price:</b> RM <?= number_format($v['price_per_night'], 2) ?> / night
                    </p>

                    <a 
                        class="btn" 
                        href="create_booking.php?villa_id=<?= $v['villa_id'] ?>"
                    >
                        Book This Villa
                    </a>
                </div>
            </div>

        <?php endwhile; ?>

    </div>
</div>

<?php include '../includes/footer.php'; ?>