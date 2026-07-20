<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$error = '';
$edit = null;
$uploadDir = '../uploads/villas/';
$dbUploadPath = 'uploads/villas/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

function upload_villa_image($file, $oldImage = '') {
    global $uploadDir, $dbUploadPath;

    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $oldImage;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']);

    if (!in_array($fileType, $allowedTypes) || $file['size'] > 5 * 1024 * 1024) {
        return false;
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = 'villa_' . time() . '_' . rand(1000, 9999) . '.' . $extension;

    if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
        return $dbUploadPath . $newName;
    }

    return false;
}

if (isset($_GET['edit'])) {
    $villaId = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM villas WHERE villa_id=?');
    $stmt->bind_param('i', $villaId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();

    if (!$edit) {
        header('Location: villas.php?message=' . urlencode('Villa record not found.'));
        exit();
    }
}

if (isset($_POST['save'])) {
    $villaId = (int) ($_POST['villa_id'] ?? 0);
    $name = clean($_POST['villa_name']);
    $location = clean($_POST['location']);
    $description = clean($_POST['description']);
    $facilities = clean($_POST['facilities']);
    $price = (float) $_POST['price_per_night'];
    $capacity = (int) $_POST['capacity'];
    $status = $_POST['status'];
    $oldImage = $_POST['old_image'] ?? '';
    $image = upload_villa_image($_FILES['image'] ?? null, $oldImage);

    if ($image === false) {
        $error = 'Image upload failed. Please upload a JPG, PNG, or WEBP image below 5MB.';
    } elseif ($villaId) {
        $stmt = $conn->prepare('UPDATE villas SET villa_name=?, location=?, description=?, facilities=?, price_per_night=?, capacity=?, image=?, status=? WHERE villa_id=?');
        $stmt->bind_param('ssssdissi', $name, $location, $description, $facilities, $price, $capacity, $image, $status, $villaId);

        if ($stmt->execute()) {
            header('Location: villas.php?message=' . urlencode('Villa updated.'));
            exit();
        }

        $error = 'Villa could not be updated.';
    } else {
        if (empty($image)) {
            $image = 'assets/images/villa-placeholder.svg';
        }

        $stmt = $conn->prepare('INSERT INTO villas(villa_name, location, description, facilities, price_per_night, capacity, image, status) VALUES(?,?,?,?,?,?,?,?)');
        $stmt->bind_param('ssssdiss', $name, $location, $description, $facilities, $price, $capacity, $image, $status);

        if ($stmt->execute()) {
            header('Location: villas.php?message=' . urlencode('Villa added.'));
            exit();
        }

        $error = 'Villa could not be added.';
    }

    $edit = [
        'villa_id' => $villaId,
        'villa_name' => $name,
        'location' => $location,
        'description' => $description,
        'facilities' => $facilities,
        'price_per_night' => $price,
        'capacity' => $capacity,
        'image' => $oldImage,
        'status' => $status,
    ];
}

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1><?= $edit ? 'Update Villa' : 'Add Villa' ?></h1>
            <p class="small">Enter the villa information and availability details.</p>
        </div>
        <a class="btn btn-secondary" href="villas.php">Back to Villa Records</a>
    </div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card form-card">
        <form method="POST" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="villa_id" value="<?= (int) ($edit['villa_id'] ?? 0) ?>">
            <input type="hidden" name="old_image" value="<?= htmlspecialchars($edit['image'] ?? '') ?>">

            <label for="villa_name">Name</label>
            <input id="villa_name" name="villa_name" required value="<?= htmlspecialchars($edit['villa_name'] ?? '') ?>">

            <label for="location">Location</label>
            <input id="location" name="location" value="<?= htmlspecialchars($edit['location'] ?? '') ?>">

            <label for="description">Description</label>
            <textarea id="description" name="description"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>

            <label for="facilities">Facilities</label>
            <textarea id="facilities" name="facilities"><?= htmlspecialchars($edit['facilities'] ?? '') ?></textarea>

            <label for="price_per_night">Price Per Night</label>
            <input id="price_per_night" type="number" step="0.01" name="price_per_night" required value="<?= htmlspecialchars($edit['price_per_night'] ?? '') ?>">

            <label for="capacity">Capacity</label>
            <input id="capacity" type="number" name="capacity" value="<?= htmlspecialchars($edit['capacity'] ?? '') ?>">

            <label for="image">Villa Image</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">

            <?php if (!empty($edit['image'])): ?>
                <p class="small">Current image:</p>
                <img src="../<?= htmlspecialchars($edit['image']) ?>" class="villa-preview" alt="Current villa image">
            <?php endif; ?>

            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['available', 'maintenance', 'unavailable'] as $status): ?>
                    <option value="<?= $status ?>" <?= ($edit['status'] ?? 'available') === $status ? 'selected' : '' ?>>
                        <?= ucfirst($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="save"><?= $edit ? 'Update Villa' : 'Add Villa' ?></button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
