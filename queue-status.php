<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

date_default_timezone_set('Asia/Manila');

// Get selected department from query parameter or default to 'All'
$selectedDept = isset($_GET['dept']) ? $_GET['dept'] : 'All';

// Fetch all departments
$departments = [];
$res = $conn->query("SELECT DISTINCT Department FROM queue_tbl WHERE IsActive = 1");
while ($r = $res->fetch_assoc()) {
    $departments[] = $r['Department'];
}

// Fetch current serving and next in queue for each department
$deptData = [];

foreach ($departments as $dept) {
    // Get currently serving
    $stmt = $conn->prepare("
        SELECT qd.Queue_number, u.fullname
        FROM queue_dtls qd
        JOIN users u ON qd.User_Id = u.Id
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
        AND qd.ProgressAt IS NOT NULL
        AND qd.FinishedAt IS NULL
        AND qd.CancelledAt IS NULL
        LIMIT 1
    ");
    $stmt->bind_param("s", $dept);
    $stmt->execute();
    $serving = $stmt->get_result()->fetch_assoc();
    
    // Get next 3 in queue
    $stmt = $conn->prepare("
        SELECT qd.Queue_number
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
        AND qd.ProgressAt IS NULL
        AND qd.FinishedAt IS NULL
        AND qd.CancelledAt IS NULL
        ORDER BY qd.CreatedAt ASC
        LIMIT 3
    ");
    $stmt->bind_param("s", $dept);
    $stmt->execute();
    $nextInQueue = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $deptData[$dept] = [
        'serving' => $serving,
        'next' => $nextInQueue
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QUEUE STATUS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<style>
body {
    background-color: #f8f9fa;
}

.header-bar {
    background-color: #198754;
    color: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.queue-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #dee2e6;
    height: 100%;
}

.dept-badge {
    background-color: #28a745;
    color: white;
    padding: 8px 24px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 1.1rem;
    display: inline-block;
    margin-bottom: 20px;
}

.queue-number {
    font-size: 4rem;
    font-weight: 700;
    color: #28a745;
    line-height: 1;
    word-wrap: break-word;
}

.serving-label {
    font-size: 1.1rem;
    color: #6c757d;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

.customer-name {
    font-size: 1.4rem;
    color: #212529;
    font-weight: 600;
    margin-top: 10px;
    word-wrap: break-word;
}

.next-queue {
    background-color: #e9ecef;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.next-label {
    font-size: 0.95rem;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 8px;
}

.next-numbers {
    font-size: 1.4rem;
    font-weight: 600;
    color: #28a745;
    word-wrap: break-word;
}

.btn-fullscreen {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background-color: #28a745;
    border: none;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-back {
    position: fixed;
    bottom: 30px;
    left: 30px;
    padding: 12px 24px;
    border-radius: 8px;
    background-color: #6c757d;
    border: none;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1000;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
}

.btn-back:hover {
    background-color: #5a6268;
    transform: translateY(-2px);
}

.time-display {
    font-size: 1rem;
    font-weight: 500;
}

/* Hide buttons in fullscreen */
:fullscreen .btn-back,
:-webkit-full-screen .btn-back,
:-moz-full-screen .btn-back {
    display: none;
}

.waiting-indicator {
    font-size: 2rem;
    color: #adb5bd;
    font-style: italic;
}
</style>
</head>

<body>

<!-- Header -->
<div class="header-bar py-3 mb-4">
    <div class="container-fluid px-4">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="fw-bold mb-0">
                    <i class="material-icons" style="font-size: 50px; vertical-align: middle;">lightbulb_circle</i>
                    SMARTQUEUE 
                </h2>
                <p class="mb-0" style="opacity: 0.9;">Cavite State University - Imus Campus</p>
            </div>
            <div class="col-auto text-end">
                <div class="time-display" id="currentTime"></div>
            </div>
        </div>
    </div>
</div>

<!-- Queue Display -->
<div class="container-fluid px-4" id="displayArea">
    <div class="row g-4">

        <?php foreach ($departments as $dept): ?>
            <div class="col-12 col-md-6">
                <div class="queue-card p-5 text-center">
                    
                    <!-- Department Badge -->
                    <div class="dept-badge">
                        <?= htmlspecialchars($dept) ?>
                    </div>

                    <!-- Now Serving Label (Always Shown) -->
                    <div class="serving-label">Now Serving</div>

                    <?php if ($deptData[$dept]['serving']): ?>
                        <!-- Queue Number -->
                        <div class="queue-number my-3">
                            <?= htmlspecialchars($deptData[$dept]['serving']['Queue_number']) ?>
                        </div>

                        <!-- Customer Name -->
                        <div class="customer-name">
                            <?= htmlspecialchars($deptData[$dept]['serving']['fullname']) ?>
                        </div>
                    <?php else: ?>
                        <!-- Waiting State -->
                        <div class="queue-number my-3">
                            ---
                        </div>
                        <div class="waiting-indicator">
                            Waiting for next customer
                        </div>
                    <?php endif; ?>

                    <!-- Next in Queue (Always Shown) -->
                    <?php if (!empty($deptData[$dept]['next'])): ?>
                    <div class="next-queue">
                        <div class="next-label">Next in Queue</div>
                        <div class="next-numbers">
                            <?php 
                            $nextNumbers = array_column($deptData[$dept]['next'], 'Queue_number');
                            echo htmlspecialchars(implode(' • ', $nextNumbers));
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        <?php endforeach; ?>

    </div>
</div>

<!-- Back Button -->
<button class="btn-back" onclick="window.location.href='student-dashboard.php'">
    <i class="material-icons">arrow_back</i>
    Back to Dashboard
</button>

<!-- Fullscreen Button 
<button class="btn-fullscreen" id="fullscreenBtn">
    <i class="material-icons">fullscreen</i>
</button> -->

<script>
let refreshInterval;

// Auto-refresh function (only when NOT in fullscreen)
function startAutoRefresh() {
    refreshInterval = setInterval(() => {
        if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.mozFullScreenElement) {
            location.reload();
        }
    }, 3000);
}

// Stop auto-refresh
function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
}

// Start auto-refresh on page load
startAutoRefresh();

// Update time display
function updateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    };
    document.getElementById('currentTime').textContent = now.toLocaleDateString('en-US', options);
}

updateTime();
setInterval(updateTime, 1000);

// Fullscreen toggle
document.getElementById('fullscreenBtn').addEventListener('click', function() {
    if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.mozFullScreenElement) {
        const elem = document.documentElement;
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        } else if (elem.mozRequestFullScreen) {
            elem.mozRequestFullScreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
        }
    }
});

// Update button icon and refresh behavior on fullscreen change
document.addEventListener('fullscreenchange', handleFullscreenChange);
document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
document.addEventListener('mozfullscreenchange', handleFullscreenChange);

function handleFullscreenChange() {
    const btn = document.getElementById('fullscreenBtn');
    const inFullscreen = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement;
    
    if (inFullscreen) {
        btn.innerHTML = '<i class="material-icons">fullscreen_exit</i>';
        stopAutoRefresh();
    } else {
        btn.innerHTML = '<i class="material-icons">fullscreen</i>';
        startAutoRefresh();
    }
}
</script>

</body>
</html>