<?php
session_start();

$asset_prefix = '';
require_once 'config.php';
require_once 'includes/functions.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

function profile_csrf_is_valid(): bool {
    return isset($_POST['csrf_token'], $_SESSION['profile_csrf'])
        && hash_equals($_SESSION['profile_csrf'], $_POST['csrf_token']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!profile_csrf_is_valid()) {
        $error = 'Your form session has expired. Please try again.';
    } elseif (isset($_POST['update_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        $phoneNumber = trim($_POST['phone_number'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';

        if ($fullName === '' || strlen($fullName) > 100) {
            $error = 'Please enter a full name of no more than 100 characters.';
        } elseif ($phoneNumber === '' || strlen($phoneNumber) > 20) {
            $error = 'Please enter a phone number of no more than 20 characters.';
        } elseif ($newPassword !== '' && !password_is_valid($newPassword)) {
            $error = 'Your new password does not meet the password requirements.';
        } elseif ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET full_name=?, phone_number=?, password=? WHERE user_id=?');
            $stmt->bind_param('sssi', $fullName, $phoneNumber, $passwordHash, $userId);
            if ($stmt->execute()) {
                $_SESSION['full_name'] = $fullName;
                $success = 'Your profile and password have been updated.';
            } else {
                $error = 'Your profile could not be updated. Please try again.';
            }
        } else {
            $stmt = $conn->prepare('UPDATE users SET full_name=?, phone_number=? WHERE user_id=?');
            $stmt->bind_param('ssi', $fullName, $phoneNumber, $userId);
            if ($stmt->execute()) {
                $_SESSION['full_name'] = $fullName;
                $success = 'Your profile has been updated.';
            } else {
                $error = 'Your profile could not be updated. Please try again.';
            }
        }
    } elseif (isset($_POST['delete_account'])) {
        $currentPassword = $_POST['current_password'] ?? '';

        $stmt = $conn->prepare('SELECT password FROM users WHERE user_id=? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();

        if (!$account || !password_verify($currentPassword, $account['password'])) {
            $error = 'Your current password is incorrect.';
        } else {
            $stmt = $conn->prepare('DELETE FROM users WHERE user_id=?');
            $stmt->bind_param('i', $userId);
            if ($stmt->execute()) {
                session_unset();
                session_destroy();
                header('Location: login.php?account_deleted=1');
                exit();
            }
            $error = 'Your account could not be deleted. Please try again.';
        }
    }
}

$stmt = $conn->prepare('SELECT user_id, full_name, email, phone_number, DOB, role, created_at FROM users WHERE user_id=? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}

include 'includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>My Profile</h1>
            <p class="small">View and manage your MT-Villa account details.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card profile-layout">
        <section class="profile-details">
            <h2>Account Details</h2>
            <form method="POST" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">

                <label for="full_name">Full Name</label>
                <input id="full_name" name="full_name" maxlength="100" value="<?= htmlspecialchars($profile['full_name']) ?>" required>

                <label for="email">Email</label>
                <input id="email" type="email" value="<?= htmlspecialchars($profile['email']) ?>" readonly>

                <label for="phone_number">Phone Number</label>
                <input id="phone_number" name="phone_number" maxlength="20" value="<?= htmlspecialchars($profile['phone_number'] ?? '') ?>" required>

                <label for="date_of_birth">Date of Birth</label>
                <input id="date_of_birth" type="date" value="<?= htmlspecialchars($profile['DOB'] ?? '') ?>" readonly>
                
                <label for="role">Role</label>
                <input id="role" value="<?= htmlspecialchars(ucfirst($profile['role'])) ?>" readonly>

                <label for="new_password">New Password <span class="small">(optional)</span></label>
                <input id="new_password" type="password" name="new_password" autocomplete="new-password">
                <div class="password-rules">Leave this blank to keep your current password. A new password must have 8+ characters, uppercase, lowercase, number, and a valid special character.</div>

                <button type="submit" name="update_profile">Save Changes</button>
            </form>
        </section>

        <aside class="profile-summary">
            <h2>Profile Summary</h2>
            <table class="profile-summary-table">
                <tr><th>Account ID</th><td><?= (int) $profile['user_id'] ?></td></tr>
                <tr><th>Role</th><td><?= htmlspecialchars(ucfirst($profile['role'])) ?></td></tr>
                <tr><th>Member Since</th><td><?= htmlspecialchars(date('d M Y', strtotime($profile['created_at']))) ?></td></tr>
            </table>

            <h2 style="margin-top:28px">Delete Account</h2>
            <p class="small">This permanently deletes your account and all of its contents. This action cannot be undone.</p>
            <form method="POST" class="form-grid" onsubmit="return confirm('Permanently delete your account? This cannot be undone.');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['profile_csrf']) ?>">

                <label for="current_password">Current Password</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>

                <button class="btn-danger" type="submit" name="delete_account">Delete My Account</button>
            </form>
        </aside>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
