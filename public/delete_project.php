<?php
session_start();

require_once __DIR__ . '/../config/connectdb.php';
require_once __DIR__ . '/../config/security.php';

// Must be logged in
if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

// CSRF check
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    // Optional: you could set a flash message instead
    header('Location: dashboard.php');
    exit;
}

// Validate pid
$pid = filter_input(INPUT_POST, 'pid', FILTER_VALIDATE_INT);

if ($pid === false || $pid === null) {
    header('Location: dashboard.php');
    exit;
}

// Delete only if this project belongs to the logged-in user
$stmt = $db->prepare("
    DELETE FROM projects
    WHERE pid = :pid AND uid = :uid
");

$stmt->execute([
    ':pid' => $pid,
    ':uid' => $_SESSION['uid'],
]);


header('Location: dashboard.php');
exit;
