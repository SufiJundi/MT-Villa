<?php
ob_start();
session_start();

require_once 'config.php';
require_once 'includes/functions.php';

$loginError = '';
$registerError = '';
$loginSuccess = '';
$registrationComplete = false;
$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';

if (isset($_GET['registered'])) {
    $loginSuccess = 'Account created successfully. Please log in.';
}
if (isset($_GET['account_deleted'])) {
    $loginSuccess = 'Your account has been deleted successfully.';
}

if (isset($_POST['login'])) {
    $mode = 'login';
    $email = strtolower(trim($_POST['login_email'] ?? ''));
    $password = $_POST['login_password'] ?? '';

    $stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = trim($user['role']);

            if ($_SESSION['role'] === 'admin') { header('Location: admin/dashboard.php'); exit(); }
            if ($_SESSION['role'] === 'customer') { header('Location: customer/dashboard.php'); exit(); }
            if ($_SESSION['role'] === 'housekeeper') { header('Location: staff/dashboard.php'); exit(); }

            $loginError = 'Invalid user role.';
            session_unset();
            session_destroy();
        } else {
            $loginError = 'Wrong password.';
        }
    } else {
        $loginError = 'User not found.';
    }
}

if (isset($_POST['register'])) {
    $mode = 'register';
    $name = clean($_POST['full_name'] ?? '');
    $email = strtolower(clean($_POST['register_email'] ?? ''));
    $phone = clean($_POST['phone_number'] ?? '');
    $birthDate = $_POST['date_of_birth'] ?? '';
    $password = $_POST['register_password'] ?? '';

    if (!str_ends_with($email, '@gmail.com') && !str_ends_with($email, '@admin.com')) {
        $registerError = 'Customer must use @gmail.com. Admin must use @admin.com. Housekeeper cannot self-register.';
    } elseif (!birth_date_is_valid($birthDate)) {
        $registerError = 'Please choose a valid date of birth.';
    } elseif (!password_is_valid($password)) {
        $registerError = 'Password does not meet the requirements.';
    } else {
        $role = str_ends_with($email, '@admin.com') ? 'admin' : 'customer';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users(full_name,email,password,phone_number,DOB,role) VALUES(?,?,?,?,?,?)');
        $stmt->bind_param('ssssss', $name, $email, $hash, $phone, $birthDate, $role);

        if ($stmt->execute()) {
            $registrationComplete = true;
        } else {
            $registerError = 'Email already exists or registration failed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MT-Villa | Welcome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="landing-body">
    <main class="auth-switcher" id="authSwitcher" data-mode="<?= $mode === 'register' ? 'register' : 'login' ?>">
        <div class="auth-switcher__card<?= $mode === 'register' ? ' is-register-mode' : '' ?>">
            <section class="auth-form-pane auth-form-pane--login" aria-labelledby="login-title">
                <div class="auth-form-pane__content">
                    <a class="landing-brand" href="index.php" aria-label="MT-Villa home">
                        <span class="brand-mark">MT</span>
                        <span><b>MT-Villa</b><small>Service Management System</small></span>
                    </a>
                    <div class="auth-form-pane__intro">
                        <h1 id="login-title">Welcome Back!</h1>
                        <p>Please log in to your MT-Villa account.</p>
                    </div>

                    <?php if ($loginError): ?><div class="error" role="alert"><?= htmlspecialchars($loginError) ?></div><?php endif; ?>
                    <?php if ($loginSuccess): ?><div class="success" role="status"><?= htmlspecialchars($loginSuccess) ?></div><?php endif; ?>

                    <form method="POST" class="form-grid auth-form">
                        <label for="login_email">Email</label>
                        <input id="login_email" type="email" name="login_email" autocomplete="email" value="<?= htmlspecialchars($_POST['login_email'] ?? '') ?>" required>
                        <label for="login_password">Password</label>
                        <input id="login_password" type="password" name="login_password" autocomplete="current-password" required>
                        <button type="submit" name="login">Login</button>
                        <p class="auth-form__switch">New customer? <button type="button" class="auth-text-link" data-auth-mode="register">Create an account</button></p>
                    </form>
                </div>
            </section>

            <section class="auth-form-pane auth-form-pane--register" aria-labelledby="register-title">
                <div class="auth-form-pane__content">
                    <a class="landing-brand" href="index.php" aria-label="MT-Villa home">
                        <span class="brand-mark">MT</span>
                        <span><b>MT-Villa</b><small>Service Management System</small></span>
                    </a>
                    <div class="auth-form-pane__intro">
                        <h1 id="register-title">Account</h1>
                        <p>Join MT-Villa to manage your bookings and service requests.</p>
                    </div>

                    <?php if ($registerError): ?><div class="error" role="alert"><?= htmlspecialchars($registerError) ?></div><?php endif; ?>

                    <?php if ($registrationComplete): ?>
                        <div class="registration-success" role="status" aria-live="polite">
                            <span class="registration-success__check">&#10003;</span>
                            <h2>Account Created!</h2>
                            <p>Your account is ready. Taking you to the login page...</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" class="form-grid auth-form">
                            <label for="full_name">Full Name</label>
                            <input id="full_name" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                            <label for="register_email">Email</label>
                            <input id="register_email" type="email" name="register_email" value="<?= htmlspecialchars($_POST['register_email'] ?? '') ?>" required>
                            <label for="phone_number">Phone Number</label>
                            <input id="phone_number" name="phone_number" placeholder="60123456789" value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>" required>
                            <label for="date_of_birth">Date of Birth</label>
                            <input id="date_of_birth" type="date" name="date_of_birth" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>" required>
                            <label for="register_password">Password</label>
                            <input id="register_password" type="password" name="register_password" onkeyup="previewPasswordRules('register_password', 'registerPasswordStatus')" required>
                            <div class="password-rules" id="registerPasswordStatus">Password must have 8+ characters, uppercase, lowercase, number, and valid special character.</div>
                            <button type="submit" name="register">Create Account</button>
                            <p class="auth-form__switch">Already have an account? <button type="button" class="auth-text-link" data-auth-mode="login">Login</button></p>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <aside class="auth-switcher__overlay" aria-label="Mutiara Tijarah Villa">
                <div class="auth-switcher__overlay-content auth-switcher__overlay-content--login">
                    <span>MT-Villa</span>
                    <h2>New here?</h2>
                    <p>Create an account to start planning your villa stay.</p>                    
                </div>
                <div class="auth-switcher__overlay-content auth-switcher__overlay-content--register">
                    <span>Welcome back</span>
                    <h2>Already a member?</h2>
                    <p>Sign in to manage your booking and service requests.</p>
                </div>
            </aside>
        </div>
    </main>

    <footer class="footer">&copy; 2026 MT-Villa System for Mutiara Tijarah Villa</footer>
    <script src="assets/js/script.js"></script>
    <script>
        (function () {
            const switcher = document.getElementById('authSwitcher');
            const card = switcher.querySelector('.auth-switcher__card');
            const setMode = (mode) => {
                const isRegister = mode === 'register';
                card.classList.toggle('is-register-mode', isRegister);
                history.replaceState(null, '', isRegister ? 'index.php?mode=register' : 'index.php');
                window.setTimeout(() => document.getElementById(isRegister ? 'full_name' : 'login_email')?.focus(), 450);
            };
            switcher.querySelectorAll('[data-auth-mode]').forEach((button) => button.addEventListener('click', () => setMode(button.dataset.authMode)));
        }());
    </script>
    <?php if ($registrationComplete): ?>
        <script>window.setTimeout(function(){ window.location.replace('index.php?registered=1'); }, 1800);</script>
    <?php endif; ?>
</body>
</html>
