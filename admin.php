<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "smartqueue");
if ($conn->connect_error) die("DB Connection Error");

date_default_timezone_set('Asia/Manila');

$today = date('Y-m-d');

/* NAME */
$fullname = $_SESSION['fullname'] ?? $_SESSION['username'];

/* ======================
   STATISTICS
====================== */

// Total Queues Today
$stmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM queue_dtls
    WHERE DATE(CreatedAt) = ?
    AND CancelledAt IS NULL

");
$stmt->bind_param("s", $today);
$stmt->execute();
$totalQueues = $stmt->get_result()->fetch_assoc()['total'];

// Completed Today
$stmt = $conn->prepare("
    SELECT COUNT(*) as completed
    FROM queue_dtls
    WHERE DATE(CreatedAt) = ?
      AND FinishedAt IS NOT NULL
      AND CancelledAt IS NULL
");
$stmt->bind_param("s", $today);
$stmt->execute();
$completed = $stmt->get_result()->fetch_assoc()['completed'];

// Average Waiting Time
// Average Waiting Time (with seconds)
$stmt = $conn->prepare("
    SELECT AVG(TIMESTAMPDIFF(SECOND, CreatedAt, ProgressAt)) as avg_wait_seconds
    FROM queue_dtls
    WHERE DATE(CreatedAt) = ?
      AND ProgressAt IS NOT NULL
      AND CancelledAt IS NULL
");
$stmt->bind_param("s", $today);
$stmt->execute();

$avgSeconds = round($stmt->get_result()->fetch_assoc()['avg_wait_seconds'] ?? 0);

$avgMin = floor($avgSeconds / 60);
$avgSec = $avgSeconds % 60;
$avgWaitingFormatted = sprintf("%d:%02d", $avgMin, $avgSec);


// Office Breakdown
$offices = ['Cashier', 'Registrar'];
$officeStats = [];

foreach ($offices as $off) {

    $stmt = $conn->prepare("
        SELECT COUNT(*) as served
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
          AND DATE(qd.CreatedAt) = ?
          AND qd.FinishedAt IS NOT NULL
          AND qd.CancelledAt IS NULL
    ");
    $stmt->bind_param("ss", $off, $today);
    $stmt->execute();
    $served = $stmt->get_result()->fetch_assoc()['served'];

    $stmt = $conn->prepare("
        SELECT AVG(TIMESTAMPDIFF(SECOND, CreatedAt, ProgressAt)) as avg_wait_seconds
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
        AND DATE(CreatedAt) = ?
        AND ProgressAt IS NOT NULL
        AND qd.CancelledAt IS NULL
    ");
    $stmt->bind_param("ss", $off, $today);
    $stmt->execute();

    $avgSeconds = round($stmt->get_result()->fetch_assoc()['avg_wait_seconds'] ?? 0);

    $avgMin = floor($avgSeconds / 60);
    $avgSec = $avgSeconds % 60;
    $avgWaitFormatted = sprintf("%d:%02d", $avgMin, $avgSec);

    $stmt = $conn->prepare("
        SELECT COUNT(*) as waiting
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
            AND ProgressAt IS NULL
            AND FinishedAt IS NULL
            AND CancelledAt IS NULL

    ");
    $stmt->bind_param("s", $off);
    $stmt->execute();
    $waiting = $stmt->get_result()->fetch_assoc()['waiting'];

    $officeStats[$off] = [
        'served' => $served,
        'avgWait' => $avgWaitFormatted,
        'waiting' => $waiting
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ADMIN DASHBOARD</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

<style>
.sidebar-link,
.nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    font-weight: 500;
}
.nav-link .material-icons {
    font-size: 20px;
}
</style>
</head>

<body class="bg-light">

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 bg-success text-white min-vh-100 p-0">
    <div class="p-3 border-bottom fw-bold d-flex align-items-center gap-2">
        <i class="material-icons" style="font-size: 50px;">lightbulb_circle</i> SMARTQUEUE
    </div>

    <ul class="nav flex-column mt-3">
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="admin.php"><i class="material-icons">home</i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="admin-users.php"><i class="material-icons">people</i> Users</a></li>
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="admin-reports.php"><i class="material-icons">bar_chart</i> Reports</a></li>
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="tv-dashboard.php"><i class="material-icons">tv</i> TV Display</a></li>
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="logout.php" onclick="return confirm('Are you sure you want to logout?');"><i class="material-icons">logout</i> Logout</a></li>
    </ul>
</nav>

<!-- MAIN -->
<main class="col-md-9 col-lg-10 px-4 py-4">

<div class="mb-3 border-bottom pb-2">
    <div class="d-flex align-items-center gap-2 fw-bold fs-5">
        <i class="material-icons">person</i>
        <?= htmlspecialchars($fullname) ?>
    </div>
</div>

<h4 class="fw-bold mb-4">Dashboard</h4>

<!-- CARDS -->
<div class="row g-3">
    <div class="col-md-4">
        <div class="card shadow-sm border-success">
            <div class="card-body">
                <h6 class="text-muted">Total Queues Today</h6>
                <h2 class="fw-bold text-success"><?= $totalQueues ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-success">
            <div class="card-body">
                <h6 class="text-muted">Completed Today</h6>
                <h2 class="fw-bold text-success"><?= $completed ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-success">
            <div class="card-body">
                <h6 class="text-muted">Average Waiting Time</h6>
                <h2 class="fw-bold text-success"><?= $avgWaitingFormatted ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- OFFICE BREAKDOWN -->
<div class="card mt-4 shadow-sm">
<div class="card-body">
<h5 class="fw-bold mb-3">Office Breakdown (Today)</h5>

<table class="table table-striped align-middle">
<thead class="table-success">
<tr>
    <th>Office</th>
    <th>Served</th>
    <th>Average Waiting Time</th>
    <th>Waiting Now</th>
</tr>
</thead>
<tbody>
<?php foreach ($officeStats as $off => $stats): ?>
<tr>
    <td class="fw-bold"><?= htmlspecialchars($off) ?></td>
    <td><?= $stats['served'] ?></td>
    <td><?= $stats['avgWait'] ?></td>
    <td><?= $stats['waiting'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
