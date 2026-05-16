<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "smartqueue");
if ($conn->connect_error) die("DB Connection Error");

date_default_timezone_set('Asia/Manila');

// Get filter parameters
$dateType = isset($_GET['type']) ? $_GET['type'] : 'day';
$filterValue = isset($_GET['value']) ? $_GET['value'] : date('Y-m-d');

// Build date filter condition
$dateCondition = "";
if ($dateType === 'day') {
    $dateCondition = "DATE(qd.CreatedAt) = '$filterValue'";
} elseif ($dateType === 'month') {
    $dateCondition = "DATE_FORMAT(qd.CreatedAt, '%Y-%m') = '$filterValue'";
} elseif ($dateType === 'year') {
    $dateCondition = "YEAR(qd.CreatedAt) = '$filterValue'";
}

// Total Queues
$stmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM queue_dtls qd
    WHERE $dateCondition
      AND qd.CancelledAt IS NULL

");
$stmt->execute();
$totalQueues = $stmt->get_result()->fetch_assoc()['total'];

// Completed Queues
$stmt = $conn->prepare("
    SELECT COUNT(*) as completed
    FROM queue_dtls qd
    WHERE $dateCondition
      AND qd.FinishedAt IS NOT NULL
      AND qd.CancelledAt IS NULL

");
$stmt->execute();
$completed = $stmt->get_result()->fetch_assoc()['completed'];

// Average Waiting Time (with seconds)
$stmt = $conn->prepare("
    SELECT AVG(TIMESTAMPDIFF(SECOND, qd.CreatedAt, qd.ProgressAt)) as avg_wait_seconds
    FROM queue_dtls qd
    WHERE $dateCondition
      AND qd.ProgressAt IS NOT NULL
      AND qd.CancelledAt IS NULL
");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

$avgSeconds = $result['avg_wait_seconds'] ? round($result['avg_wait_seconds']) : 0;
$avgMin = floor($avgSeconds / 60);
$avgSec = $avgSeconds % 60;
$avgWaitingFormatted = sprintf("%d:%02d", $avgMin, $avgSec);

// Average Service Time (time from ProgressAt to FinishedAt)
$stmt = $conn->prepare("
    SELECT AVG(TIMESTAMPDIFF(MINUTE, qd.ProgressAt, qd.FinishedAt)) as avg_service
    FROM queue_dtls qd
    WHERE $dateCondition 
      AND qd.ProgressAt IS NOT NULL 
      AND qd.FinishedAt IS NOT NULL
      AND qd.CancelledAt IS NULL

");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$avgService = $result['avg_service'] ? round($result['avg_service']) : 0;

// Busiest Time Chart Data (by hour)
$chartLabels = [];
$chartData = [];

if ($dateType === 'day') {
    // Hourly breakdown for a specific day
    for ($hour = 8; $hour <= 17; $hour++) {
        $chartLabels[] = date('g A', strtotime("$hour:00"));
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM queue_dtls qd
            WHERE DATE(qd.CreatedAt) = ? 
              AND HOUR(qd.CreatedAt) = ?
              AND qd.CancelledAt IS NULL

        ");
        $stmt->bind_param("si", $filterValue, $hour);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['count'];
        $chartData[] = $count;
    }
} elseif ($dateType === 'month') {
    // Daily breakdown for a specific month
    $year = substr($filterValue, 0, 4);
    $month = substr($filterValue, 5, 2);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $chartLabels[] = "Day $day";
        $dateStr = sprintf("%s-%02d", $filterValue, $day);
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM queue_dtls qd
            WHERE DATE(qd.CreatedAt) = ?
              AND qd.CancelledAt IS NULL

        ");
        $stmt->bind_param("s", $dateStr);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['count'];
        $chartData[] = $count;
    }
} elseif ($dateType === 'year') {
    // Monthly breakdown for a specific year
    for ($month = 1; $month <= 12; $month++) {
        $chartLabels[] = date('F', mktime(0, 0, 0, $month, 1));
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM queue_dtls qd
            WHERE YEAR(qd.CreatedAt) = ? 
              AND MONTH(qd.CreatedAt) = ?
              AND qd.CancelledAt IS NULL

        ");
        $stmt->bind_param("ii", $filterValue, $month);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['count'];
        $chartData[] = $count;
    }
}

// Office Breakdown
$offices = ['Cashier', 'Registrar'];
$officeStats = [];

foreach ($offices as $office) {
    // Served count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as served
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ? 
          AND $dateCondition
          AND qd.FinishedAt IS NOT NULL
          AND qd.CancelledAt IS NULL

    ");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $served = $stmt->get_result()->fetch_assoc()['served'];
    
    // Avg Waiting Time (with seconds)
    $stmt = $conn->prepare("
        SELECT AVG(TIMESTAMPDIFF(SECOND, qd.CreatedAt, qd.ProgressAt)) as avg_wait_seconds
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ? 
          AND $dateCondition
          AND qd.ProgressAt IS NOT NULL
          AND qd.CancelledAt IS NULL
    ");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    $avgSeconds = $result['avg_wait_seconds'] ? round($result['avg_wait_seconds']) : 0;
    $avgMin = floor($avgSeconds / 60);
    $avgSec = $avgSeconds % 60;
    $avgWaitFormatted = sprintf("%d:%02d", $avgMin, $avgSec);

    
    // Avg Service Time
    $stmt = $conn->prepare("
        SELECT AVG(TIMESTAMPDIFF(MINUTE, qd.ProgressAt, qd.FinishedAt)) as avg_service
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ? 
          AND $dateCondition
          AND qd.ProgressAt IS NOT NULL 
          AND qd.FinishedAt IS NOT NULL
          AND qd.CancelledAt IS NULL

    ");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $avgServ = $result['avg_service'] ? round($result['avg_service']) : 0;
    
    // Waiting Now
    $stmt = $conn->prepare("
        SELECT COUNT(*) as waiting
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ? 
          AND qd.ProgressAt IS NULL
          AND qd.FinishedAt IS NULL
          AND qd.CancelledAt IS NULL

    ");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $waiting = $stmt->get_result()->fetch_assoc()['waiting'];
    
    $officeStats[$office] = [
        'served' => $served,
        'avgWait' => $avgWaitFormatted,
        'avgService' => $avgServ,
        'waiting' => $waiting
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ADMIN REPORTS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    line-height: 1;
}

nav .material-icons {
    vertical-align: middle;
}
</style>
</head>
<body class="bg-light">

<div class="container-fluid">
  <div class="row">

    <!-- SIDEBAR -->
    <nav class="col-md-3 col-lg-2 d-md-block bg-success text-white min-vh-100 p-0">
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

    <!-- MAIN CONTENT -->
    <main class="col-md-9 col-lg-10 px-md-4 py-4">

      <!-- TOPBAR -->
<div class="mb-3 pb-2 border-bottom">
    <div class="d-flex align-items-center gap-2 fw-bold fs-5">
        <i class="material-icons">person</i>
        <?= htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']) ?>
    </div>
</div>
<h4 class="fw-bold mb-4">Reports</h4>



      <!-- FILTER -->
      <div class="card mb-4 border border-success">
        <div class="card-body">
          <form method="GET" id="filterForm">
            <div class="row g-2 align-items-center">
              <div class="col-auto fw-bold">Select Date:</div>
              <div class="col-auto">
                <select name="type" id="dateType" class="form-select">
                  <option value="day" <?= $dateType === 'day' ? 'selected' : '' ?>>Day</option>
                  <option value="month" <?= $dateType === 'month' ? 'selected' : '' ?>>Month</option>
                  <option value="year" <?= $dateType === 'year' ? 'selected' : '' ?>>Year</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="date" name="value" class="form-control" id="dayInput" 
                       value="<?= $dateType === 'day' ? $filterValue : date('Y-m-d') ?>"
                       style="<?= $dateType === 'day' ? '' : 'display:none;' ?>">
                <input type="month" name="value" class="form-control" id="monthInput" 
                       value="<?= $dateType === 'month' ? $filterValue : date('Y-m') ?>"
                       style="<?= $dateType === 'month' ? '' : 'display:none;' ?>">
                <input type="number" name="value" class="form-control" id="yearInput" 
                       placeholder="2025" min="2000" max="2100" 
                       value="<?= $dateType === 'year' ? $filterValue : date('Y') ?>"
                       style="<?= $dateType === 'year' ? '' : 'display:none;' ?> width:120px;">
              </div>
              <div class="col-auto">
                <button type="submit" class="btn btn-success">
                  <i class="material-icons" style="vertical-align: middle; font-size: 18px;">search</i>
                  Filter
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- STAT CARDS -->
      <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4">
        <div class="col">
          <div class="card border-success text-center p-3">
            <div class="fw-bold text-muted">Total Queues</div>
            <div class="fs-2 fw-bold text-success"><?= $totalQueues ?></div>
          </div>
        </div>
        <div class="col">
          <div class="card border-success text-center p-3">
            <div class="fw-bold text-muted">Completed</div>
            <div class="fs-2 fw-bold text-success"><?= $completed ?></div>
          </div>
        </div>
        <div class="col">
          <div class="card border-success text-center p-3">
            <div class="fw-bold text-muted">Average Waiting Time</div>
            <div class="fs-2 fw-bold text-success"><?= $avgWaitingFormatted ?></div>
          </div>
        </div>
      </div>

      <!-- CHART -->
      <div class="card border-success p-4 mb-4">
        <h5 class="fw-bold mb-3">
          <?php
          if ($dateType === 'day') echo 'Busiest Time of the Day';
          elseif ($dateType === 'month') echo 'Daily Breakdown';
          else echo 'Monthly Breakdown';
          ?>
        </h5>
        <canvas id="busiestChart"></canvas>
      </div>

      <!-- OFFICE BREAKDOWN TABLE -->
      <div class="card border-success p-4 mb-4">
        <h5 class="fw-bold mb-3">Office Breakdown</h5>
        <div class="table-responsive">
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
              <?php foreach ($officeStats as $office => $stats): ?>
              <tr>
                <td class="fw-bold"><?= $office ?></td>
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
<script>

const dateType = document.getElementById("dateType");
const dayInput = document.getElementById("dayInput");
const monthInput = document.getElementById("monthInput");
const yearInput = document.getElementById("yearInput");

function syncDateInput() {
  dayInput.removeAttribute('name');
  monthInput.removeAttribute('name');
  yearInput.removeAttribute('name');

  if (dateType.value === "day") {
    dayInput.setAttribute('name', 'value');
  } 
  else if (dateType.value === "month") {
    monthInput.setAttribute('name', 'value');
  } 
  else if (dateType.value === "year") {
    yearInput.setAttribute('name', 'value');
  }
}

// 🔥 IMPORTANT: run on page load
syncDateInput();

dateType.addEventListener("change", () => {
  dayInput.style.display = "none";
  monthInput.style.display = "none";
  yearInput.style.display = "none";

  if (dateType.value === "day") {
    dayInput.style.display = "block";
  }
  if (dateType.value === "month") {
    monthInput.style.display = "block";
  }
  if (dateType.value === "year") {
    yearInput.style.display = "block";
  }

  // keep inputs in sync
  syncDateInput();
});

// Chart
const ctx = document.getElementById('busiestChart');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{
      label: 'Queues Created',
      data: <?= json_encode($chartData) ?>,
      backgroundColor: '#28a745',
      borderColor: '#28a745',
      borderWidth: 1
    }]
  },
  options: { 
    responsive: true, 
    scales: { 
      y: { 
        beginAtZero: true,
        ticks: {
          stepSize: 1
        }
      } 
    },
    plugins: {
      legend: {
        display: true
      }
    }
  }
});
</script>

</body>
</html>