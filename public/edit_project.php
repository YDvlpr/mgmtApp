<?php
session_start();

require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/app.php';      // getPhaseColour / phases config if needed
require_once __DIR__ . '/../config/security.php'; // csrf_token, csrf_verify

// Require login
if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$errors  = [];
$success = null;
$project = null;

// Allowed phases – must match DB enum
$allowedPhases = ['design', 'development', 'testing', 'deployment', 'complete'];

// Get pid from query string: edit_project.php?pid=123
$pid = filter_input(INPUT_GET, 'pid', FILTER_VALIDATE_INT);

if ($pid === null || $pid === false) {
    $errors[] = 'Invalid project ID.';
} else {
    // Load the project belonging to this user
    $stmt = $db->prepare("
        SELECT pid, uid, title, short_description, description, start_date, end_date, phase
        FROM projects
        WHERE pid = :pid AND uid = :uid
        LIMIT 1
    ");
    $stmt->execute([
        ':pid' => $pid,
        ':uid' => $_SESSION['uid'],
    ]);

    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        $errors[] = 'Project not found or you are not authorised to edit it.';
    }
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $project) {

    // CSRF check
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {

        // Grab new values from the form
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
            $errors[] = 'Invalid phase.';
        }

        if (empty($errors)) {
            // Update query
            $update = $db->prepare("
                UPDATE projects
                SET title             = :title,
                    short_description = :short_description,
                    description       = :description,
                    start_date        = :start_date,
                    end_date          = :end_date,
                    phase             = :phase
                WHERE pid = :pid AND uid = :uid
            ");

            $update->execute([
                ':title'             => $title,
                ':short_description' => $short_description,
                ':description'       => $description,
                ':start_date'        => $start_date,
                ':end_date'          => $end_date ?: null,
                ':phase'             => $phase,
                ':pid'               => $project['pid'],
                ':uid'               => $_SESSION['uid'],
            ]);

            // Option A: redirect to project details
            header('Location: project.php?pid=' . urlencode($project['pid']));
            exit;

            // Option B (if you want to show success message instead of redirect):
            // $success = 'Project updated successfully.';
            // $project['title']             = $title;
            // $project['short_description'] = $short_description;
            // $project['description']       = $description;
            // $project['start_date']        = $start_date;
            // $project['end_date']          = $end_date;
            // $project['phase']             = $phase;
        }
    }
}

// Sticky helper if you want to use it (optional)
function field_value(array $project, string $key): string {
    // Prefer POST (after validation error), fallback to DB value
    if (isset($_POST[$key])) {
        return htmlspecialchars($_POST[$key], ENT_QUOTES);
    }
    return htmlspecialchars($project[$key] ?? '', ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Project | Project Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { padding-top: 70px; } </style>
</head>
<body>

<?php include __DIR__ . '/../include/navbar.php'; ?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <a href="dashboard.php" class="btn btn-link mb-3">&laquo; Back to dashboard</a>

            <h2 class="mb-4">Edit Project</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($project): ?>
                <form action="edit_project.php?pid=<?= urlencode($project['pid']); ?>" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                    <div class="mb-3">
                        <label class="form-label" for="title">Title *</label>
                        <input type="text"
                               id="title"
                               name="title"
                               class="form-control"
                               required
                               value="<?= field_value($project, 'title'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="short_description">Short description *</label>
                        <input type="text"
                               id="short_description"
                               name="short_description"
                               class="form-control"
                               required
                               value="<?= field_value($project, 'short_description'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Full description</label>
                        <textarea id="description"
                                  name="description"
                                  class="form-control"
                                  rows="4"><?= field_value($project, 'description'); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="start_date">Start date *</label>
                            <input type="date"
                                   id="start_date"
                                   name="start_date"
                                   class="form-control"
                                   required
                                   value="<?= field_value($project, 'start_date'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="end_date">End date</label>
                            <input type="date"
                                   id="end_date"
                                   name="end_date"
                                   class="form-control"
                                   value="<?= field_value($project, 'end_date'); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="phase">Phase *</label>
                        <select id="phase" name="phase" class="form-select" required>
                            <?php
                            $currentPhase = $_POST['phase'] ?? $project['phase'] ?? '';
                            foreach ($allowedPhases as $ph) {
                                $selected = ($currentPhase === $ph) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($ph) . '" ' . $selected . '>' . ucfirst($ph) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Save changes
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
