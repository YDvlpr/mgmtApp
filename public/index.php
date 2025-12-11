<?php
session_start();
require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/app.php'; // getPhaseColour()

// 1) Read search filters
$searchTitle = trim($_GET['title'] ?? '');
$searchDate  = $_GET['start_date'] ?? '';

// 2) Pagination settings
$perPage = 12;
$page    = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $perPage;

// 3) Base query (used for both COUNT and data)
$baseSql = "
    FROM projects p
    JOIN users u ON p.uid = u.uid
    WHERE 1 = 1
";

$params = [];

// Filters
if ($searchTitle !== '') {
    $baseSql .= " AND p.title LIKE :title";
    $params[':title'] = '%' . $searchTitle . '%';
}

if ($searchDate !== '') {
    $baseSql .= " AND p.start_date = :start_date";
    $params[':start_date'] = $searchDate;
}

// 4) Count total matching rows
$countSql = "SELECT COUNT(*) AS total " . $baseSql;
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalRows / $perPage));

// 5) Fetch current page of results
$dataSql = "
    SELECT p.pid,
           p.title,
           p.short_description,
           p.start_date,
           p.phase,
           u.username
    " . $baseSql . "
    ORDER BY p.start_date DESC
    LIMIT :limit OFFSET :offset
";

$dataStmt = $db->prepare($dataSql);

// bind filter params
foreach ($params as $key => $value) {
    $dataStmt->bindValue($key, $value);
}
// bind pagination params as ints
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$dataStmt->execute();
$projects = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h1 class="mb-4 text-center">All Projects</h1>
            <form class="row g-3 mb-4" method="get" action="index.php">
            <div class="col-md-6">
                <label for="title" class="form-label">Search by title</label>
                <input type="text"
                       id="title"
                       name="title"
                       class="form-control"
                       value="<?= htmlspecialchars($searchTitle, ENT_QUOTES); ?>">
            </div>
            <div class="col-md-4">
                <label for="start_date" class="form-label">Filter by start date</label>
                <input type="date"
                       id="start_date"
                       name="start_date"
                       class="form-control"
                       value="<?= htmlspecialchars($searchDate, ENT_QUOTES); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Search</button>
            </div>
        </form>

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
                                <h5 class="mb-0">
                                    <?= htmlspecialchars($project['title']); ?>
                                </h5>
                            </div>

                            <!-- Body -->
                            <div class="card-body">
                                <p class="card-text mb-3">
                                    <?= htmlspecialchars($project['short_description']); ?>
                                    <a href="project.php?pid=<?= urlencode($project['pid']); ?>" class="stretched-link"></a>
                                </p>
                            </div>

                            <!-- Footer -->
                            <div class="card-footer d-flex justify-content-between rounded-bottom bg-<?= $colour ?> text-white">
                                <span>
                                    <?= htmlspecialchars($project['username'] ?? ''); ?>
                                </span>
                                <span>
                                    <?= htmlspecialchars($project['phase']); ?>
                                </span>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Project pagination">
                    <ul class="pagination justify-content-center mt-4">

                        <!-- Previous -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link"
                            href="<?= $page <= 1 ? '#' : '?page=' . ($page - 1) . '&title=' . urlencode($searchTitle) . '&start_date=' . urlencode($searchDate); ?>">
                                Previous
                            </a>
                        </li>

                        <!-- Page numbers -->
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link"
                                href="?page=<?= $p ?>&title=<?= urlencode($searchTitle) ?>&start_date=<?= urlencode($searchDate) ?>">
                                    <?= $p ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <!-- Next -->
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link"
                            href="<?= $page >= $totalPages ? '#' : '?page=' . ($page + 1) . '&title=' . urlencode($searchTitle) . '&start_date=' . urlencode($searchDate); ?>">
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </div>
    </main>


    <?php include __DIR__ . '/../include/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
