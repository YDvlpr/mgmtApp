<?php
session_start();

require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/app.php';      // for phases if needed
require_once __DIR__ . '/../config/security.php'; // csrf_token(), csrf_verify()

// Require login
if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$errors  = [];
$success = null;

// Allowed phases (must match your DB enum)
$allowedPhases = ['design', 'development', 'testing', 'deployment', 'complete'];

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {

        // Grab and trim inputs
        $title             = trim($_POST['title'] ?? '');
        $short_description = trim($_POST['short_description'] ?? '');
        $description       = trim($_POST['description'] ?? '');
        $start_date        = $_POST['start_date'] ?? '';
        $end_date          = $_POST['end_date'] ?? '';
        $phase             = $_POST['phase'] ?? '';

        // Basic validation
        if ($title === '' || $short_description === '' || $start_date === '' || $phase === '') {
            $errors[] = 'Please fill in all required fields.';
        }

        if (!in_array($phase, $allowedPhases, true)) {
            $errors[] = 'Invalid phase selected.';
        }

        // Optional: very light date validation (just non-empty; DB handles format)
        // You could additionally check with DateTime::createFromFormat if you want.

        if (empty($errors)) {
            // Prepare INSERT query
            $stmt = $db->prepare("
                INSERT INTO projects (title, start_date, end_date, short_description, description, phase, uid)
                VALUES (:title, :start_date, :end_date, :short_description, :description, :phase, :uid)
            ");

            $stmt->execute([
                ':title'             => $title,
                ':start_date'        => $start_date,
                ':end_date'          => $end_date ?: null, // NULL if empty
                ':short_description' => $short_description,
                ':description'       => $description,
                ':phase'             => $phase,
                ':uid'               => $_SESSION['uid'],
            ]);

            // Optional: get new pid if you want to redirect to the project page
            $newPid = $db->lastInsertId();

            // EITHER: redirect to dashboard
            header('Location: dashboard.php');
            exit;

            // OR: redirect to details page
            // header('Location: project.php?pid=' . urlencode($newPid));
            // exit;
        }
    }
}

// Sticky form helper
function old(string $key): string {
    return htmlspecialchars($_POST[$key] ?? '', ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Project | Project Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding-top: 70px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../include/navbar.php'; ?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <a href="dashboard.php" class="btn btn-link mb-3">&laquo; Back to dashboard</a>

            <h2 class="mb-4">Create New Project</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="create_project.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                <div class="mb-3">
                    <label class="form-label" for="title">Title *</label>
                    <input type="text"
                           id="title"
                           name="title"
                           class="form-control"
                           required
                           value="<?= old('title'); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="short_description">Short description *</label>
                    <input type="text"
                           id="short_description"
                           name="short_description"
                           class="form-control"
                           required
                           value="<?= old('short_description'); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Full description</label>
                    <textarea id="description"
                              name="description"
                              class="form-control"
                              rows="4"><?= old('description'); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="start_date">Start date *</label>
                        <input type="date"
                               id="start_date"
                               name="start_date"
                               class="form-control"
                               required
                               value="<?= old('start_date'); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="end_date">End date</label>
                        <input type="date"
                               id="end_date"
                               name="end_date"
                               class="form-control"
                               value="<?= old('end_date'); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="phase">Phase *</label>
                    <select id="phase"
                            name="phase"
                            class="form-select"
                            required>
                        <option value="">-- Select phase --</option>
                        <?php
                        foreach ($allowedPhases as $phase) {
                            $selected = (($_POST['phase'] ?? '') === $phase) ? 'selected' : '';
                            echo '<option value="' . htmlspecialchars($phase) . '" ' . $selected . '>' . ucfirst($phase) . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Create project
                </button>
            </form>

        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
