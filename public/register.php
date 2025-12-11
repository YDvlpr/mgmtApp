<?php
session_start();
require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/security.php';

$errors  = [];
$success = null;


// CSRF token setup (simple, but enough for your assignment)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors  = [];
$success = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {

        // Get and trim inputs
        $username = trim($_POST['username'] ?? '');
        $fname    = trim($_POST['fname'] ?? '');
        $lname    = trim($_POST['lname'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        // Basic server-side validation
        if ($username === '' || $email === '' || $password === '' || $confirm === '') {
            $errors[] = 'All fields marked * are required.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }

        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if (empty($errors)) {
            // Check if username or email already exists
            $stmt = $db->prepare("SELECT uid FROM users WHERE username = :username OR email = :email");
            $stmt->execute([
                ':username' => $username,
                ':email'    => $email,
            ]);

            if ($stmt->fetch()) {
                $errors[] = 'Username or email is already taken.';
            } else {
                // Hash password
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user (role defaults to 'user')
                $insert = $db->prepare("
                    INSERT INTO users (username, fname, lname, password, email, role)
                    VALUES (:username, :fname, :lname, :password, :email, 'user')
                ");

                $insert->execute([
                    ':username' => $username,
                    ':fname'    => $fname,
                    ':lname'    => $lname,
                    ':password' => $passwordHash,
                    ':email'    => $email,
                ]);

                $success = 'Registration successful. You can now log in.';
                unset($_SESSION['csrf_token']);
            }
        }
    }
}

// For sticky form fields on error:
function old($key) {
    return htmlspecialchars($_POST[$key] ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register | Project Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <style>
        body { padding-top: 70px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../include/navbar.php'; ?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <h2 class="mb-4 text-center">Register</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                <div class="mb-3">
                    <label for="username" class="form-label">Username *</label>
                    <input type="text"
                           class="form-control"
                           id="username"
                           name="username"
                           required
                           value="<?= old('username'); ?>">
                </div>

                <div class="mb-3">
                    <label for="fname" class="form-label">First name</label>
                    <input type="text"
                           class="form-control"
                           id="fname"
                           name="fname"
                           value="<?= old('fname'); ?>">
                </div>

                <div class="mb-3">
                    <label for="lname" class="form-label">Last name</label>
                    <input type="text"
                           class="form-control"
                           id="lname"
                           name="lname"
                           value="<?= old('lname'); ?>">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           required
                           pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$"
                           title="Please enter a valid email address, e.g. user@example.com"
                           value="<?= old('email'); ?>">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}"
                           title="At least 8 characters, with upper and lower case letters, a number and a special character."
                           required>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm password *</label>
                    <input type="password"
                           class="form-control"
                           id="confirm_password"
                           name="confirm_password"
                           required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Register</button>
            </form>

            <p class="mt-3 text-center">
                Already have an account?
                <a href="login.php">Log in here</a>
            </p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../include/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
