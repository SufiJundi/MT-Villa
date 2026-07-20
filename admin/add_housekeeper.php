<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$error = '';

if (isset($_POST['register_staff'])) {
    $name = clean($_POST['full_name']);
    $email = strtolower(clean($_POST['email']));
    $phone = clean($_POST['phone_number']);
    $birthDate = $_POST['date_of_birth'] ?? '';
    $password = $_POST['password'];

    if (!str_ends_with($email, '@staff.com')) {
        $error = 'Housekeeper email must use @staff.com.';
    } elseif (!birth_date_is_valid($birthDate)) {
        $error = 'Please choose a valid date of birth.';
    } elseif (!password_is_valid($password)) {
        $error = 'Password does not meet requirements.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'housekeeper';
        $stmt = $conn->prepare('INSERT INTO users(full_name,email,password,phone_number,DOB,role) VALUES(?,?,?,?,?,?)');
        $stmt->bind_param('ssssss', $name, $email, $hash, $phone, $birthDate, $role);

        if ($stmt->execute()) {
            header('Location: register_housekeeper.php?message=' . urlencode('Housekeeper registered.'));
            exit();
        }

        $error = 'Email exists or the account could not be created.';
    }
}

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Register Housekeeper Account</h1>
            <p class="small">Create an account for a housekeeper.</p>
        </div>
        <a class="btn btn-secondary" href="register_housekeeper.php">Back to Housekeeper List</a>
    </div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card form-card">
        <form method="POST" class="form-grid">
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>

            <label for="email">Email (@staff.com)</label>
            <input id="email" type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>

            <label for="phone_number">Phone</label>
            <input id="phone_number" name="phone_number" value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>" required>

            <label for="date_of_birth">Date of Birth</label>
            <input id="date_of_birth" type="date" name="date_of_birth" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" onkeyup="previewPasswordRules()" required>
            <div class="password-rules" id="passwordStatus">Password must be strong.</div>

            <button type="submit" name="register_staff">Register Housekeeper</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
