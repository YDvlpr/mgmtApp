<?php
session_start();
require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/app.php';

$username = $_SESSION['uid'];

$sql = "
    SELECT p.pid,
           p.title,
           p.short_description,
           p.start_date,
           p.phase,
           u.username
    FROM projects p
    JOIN users u ON p.uid = u.uid
    WHERE u.uid = ?
    ORDER BY p.start_date DESC
";


$stmt = $db->prepare($sql);
$stmt->execute([$_SESSION['uid']]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/index.css">
</head>
<body>

    <?php include __DIR__ . '/../include/navbar.php'; ?>

    <style>
        .card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
        }
    </style>

    <main class="bg-light min-vh-100">
        <div class="container py-5">

            <!-- Header row: title + create button -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="m-0">Your Projects</h1>
                <a href="create_project.php" class="btn btn-dark px-4 py-2 rounded">
                    + Create New Project
                </a>
            </div>

            <!-- Card grid -->
            <div class="row g-4 justify-content-center">
                <?php foreach ($projects as $project): ?>
                    <?php
                        $phase  = $project['phase'] ?? 'unknown';
                        $colour = getPhaseColour($phase);
                    ?>


                    <div class="col-sm-6 col-md-4 col-lg-3">
                        <div class="card h-100 border border-<?= $colour ?>">

                            <!-- Header -->
                            <div class="card-header text-center rounded-top bg-<?= $colour ?> text-white">
                                <h5 class="mb-0"><?= htmlspecialchars($project['title']); ?></h5>
                            </div>

                            <!-- Body -->
                            <div class="card-body">
                                <p class="card-text mb-3">
                                    <?= htmlspecialchars($project['short_description']); ?>
                                </p>
                                <a href="project.php?pid=<?= urlencode($project['pid']); ?>" class="stretched-link"></a>

                            </div>

                            <!-- Footer -->
                            <div class="card-footer d-flex justify-content-between rounded-bottom bg-<?= $colour ?> text-white">
                                <span><?= htmlspecialchars($project['username'] ?? ''); ?></span>
                                <span><?= htmlspecialchars($project['phase']); ?></span>
                            </div>

                        </div>
                    </div>

                <?php endforeach; ?>
            </div>

        </div>
    </main>


    <?php include __DIR__ . '/../include/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>