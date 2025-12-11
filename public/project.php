<?php
session_start();
require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/app.php';      // getPhaseColour()
require_once __DIR__ . '/../config/security.php'; // or ../config/security.php depending on where you put it


$errors  = [];
$project = null;   // <-- important: define it so it's always set

// Get pid from query string: project.php?pid=123
$pid = filter_input(INPUT_GET, 'pid', FILTER_VALIDATE_INT);

if ($pid === null || $pid === false) {
    $errors[] = 'Invalid project ID.';
} else {
    // Fetch project + owner info
    $sql = "
        SELECT p.pid,
            p.uid,                          
            p.title,
            p.short_description,
            p.description,
            p.start_date,
            p.end_date,
            p.phase,
            u.username,
            u.email
        FROM projects p
        JOIN users u ON p.uid = u.uid
        WHERE p.pid = :pid
        LIMIT 1
    ";


    $stmt = $db->prepare($sql);
    $stmt->execute([':pid' => $pid]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    $isOwner = false;
    if ($project && isset($_SESSION['uid'])) {
        $isOwner = ((int)$project['uid'] === (int)$_SESSION['uid']);
    }


    if (!$project) {
        $errors[] = 'Project not found.';
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Project Details | Project Management</title>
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

            <!-- Back link -->
            <a href="index.php" class="btn btn-link mb-3">&laquo; Back to all projects</a>

            <!-- Errors -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($project): ?>
                <?php
                    $phase  = $project['phase'] ?? 'unknown';
                    $colour = getPhaseColour($phase); // from config/app.php
                ?>

                <div class="card shadow-sm">
                    <div class="card-header bg-<?= $colour ?> text-white d-flex justify-content-between align-items-center">
                        <h3 class="mb-0"><?= htmlspecialchars($project['title']); ?></h3>
                        <span class="badge bg-light text-dark text-uppercase">
                            <?= htmlspecialchars($phase); ?>
                        </span>
                    </div>

                    <div class="card-body">
                        <?php if (!empty($project['short_description'])): ?>
                            <p class="text-muted mb-3">
                                <?= htmlspecialchars($project['short_description']); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($project['description'])): ?>
                            <h5>Description</h5>
                            <p><?= nl2br(htmlspecialchars($project['description'])); ?></p>
                        <?php endif; ?>

                        <hr>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted mb-1">Start date</h6>
                                <p class="mb-0">
                                    <?= htmlspecialchars($project['start_date'] ?? 'N/A'); ?>
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted mb-1">End date</h6>
                                <p class="mb-0">
                                    <?= htmlspecialchars($project['end_date'] ?? 'N/A'); ?>
                                </p>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted mb-1">Owner</h6>
                                <p class="mb-0">
                                    <?= htmlspecialchars($project['username']); ?>
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted mb-1">Owner email</h6>
                                <p class="mb-0">
                                    <?= htmlspecialchars($project['email']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isOwner): ?>
                    <hr>
                    <div class="d-flex gap-2 mt-3">
                        <a href="edit_project.php?pid=<?= urlencode($project['pid']); ?>"
                        class="btn btn-primary">
                            Edit project
                        </a>

                        <form action="delete_project.php"
                            method="post"
                            class="m-0 p-0 d-inline"
                            onsubmit="return confirm('Are you sure you want to delete this project?');">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                            <input type="hidden" name="pid" value="<?= (int)$project['pid']; ?>">
                            <button type="submit" class="btn btn-danger">
                                Delete project
                            </button>
                        </form>
                    </div>
                <?php endif; ?>


            <?php endif; ?>

        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
