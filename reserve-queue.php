<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

date_default_timezone_set('Asia/Manila');

$fullname = $_SESSION["fullname"] ?? $_SESSION["username"];
$userId   = $_SESSION["user_id"];

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

/* Get success data if available */
$successData = $_SESSION['queue_success'] ?? null;
unset($_SESSION['queue_success']);

/* Get departments */
$queues = $conn->query("SELECT * FROM queue_tbl ORDER BY Department ASC");

$nowTime = date('H:i');
$nowDay  = date('D');

/* Get active queues of student */
$activeQueues = [];
$activeSql = "
    SELECT q.Department
    FROM queue_dtls qd
    JOIN queue_tbl q ON qd.Queue_Id = q.Id
    WHERE qd.User_Id = ?
      AND qd.FinishedAt IS NULL
      AND qd.CancelledAt IS NULL
";
$activeStmt = $conn->prepare($activeSql);
$activeStmt->bind_param("i", $userId);
$activeStmt->execute();
$activeRes = $activeStmt->get_result();
while ($row = $activeRes->fetch_assoc()) {
    $activeQueues[] = $row['Department'];
}

/* Queue info function */
function getQueueInfo($conn, $department) {
    $prefix = strtoupper(substr($department, 0, 1));
    $today  = date('mdY');

    $stmt0 = $conn->prepare("
        SELECT Id
        FROM queue_tbl
        WHERE Department = ?
        LIMIT 1
    ");
    $stmt0->bind_param("s", $department);
    $stmt0->execute();
    $queueRow = $stmt0->get_result()->fetch_assoc();
    $queueId  = $queueRow['Id'];

    $stmt1 = $conn->prepare("
        SELECT COUNT(*) AS waiting
        FROM queue_dtls
        WHERE Queue_Id = ?
        AND FinishedAt IS NULL
        AND CancelledAt IS NULL
        AND ProgressAt IS NULL
    ");

    $stmt1->bind_param("i", $queueId);
    $stmt1->execute();
    $waiting = $stmt1->get_result()->fetch_assoc()['waiting'];

    $stmt2 = $conn->prepare("
        SELECT Queue_number
        FROM queue_dtls
        WHERE Queue_Id = ?
        AND DATE(CreatedAt) = CURDATE()
        AND CancelledAt IS NULL
        ORDER BY CreatedAt DESC
        LIMIT 1
    ");

    $stmt2->bind_param("i", $queueId);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    $seq = 0;
    if ($row = $res2->fetch_assoc()) {
        $parts = explode('-', $row['Queue_number']);
        $seq = (int) end($parts);
    }

    $nextQueue = "{$prefix}-{$today}-" . ($seq + 1);
    $etaMinutes = max(0, $waiting) * 2;

    return [
        'nextQueue'   => $nextQueue,
        'peopleAhead' => $waiting,
        'etaMinutes'  => $etaMinutes
    ];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RESERVE QUEUE</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

<style>
.status-badge {
    font-weight: 600;
    padding: 0.25rem 0.6rem;
    border-radius: 12px;
    font-size: 0.9rem;
}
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
.office-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
</style>
</head>

<body>
<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 d-md-block bg-success min-vh-100 sidebar p-0">
  <div class="d-flex align-items-center gap-2 p-3 border-bottom fw-bold text-white">
        <i class="material-icons" style="font-size: 50px;">lightbulb_circle</i>SMARTQUEUE
    </div>
    <ul class="nav flex-column mt-3">
        <li class="nav-item">
            <a class="nav-link sidebar-link text-white" href="student-dashboard.php">
                <i class="material-icons">home</i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link sidebar-link text-white" href="reserve-queue.php">
                <i class="material-icons">bookmark</i> Reserve Queue
            </a>
        </li>
        <li class="nav-item"><a class="nav-link sidebar-link text-white" href="queue-status.php"><i class="material-icons">tv</i> Queue Status</a></li>
        <li class="nav-item">
            <a class="nav-link sidebar-link text-white" href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
                <i class="material-icons">logout</i> Logout
            </a>
        </li>
    </ul>
</nav>

<!-- MAIN -->
<main class="col-md-9 col-lg-10 p-4">

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
    <div class="d-flex align-items-center gap-2">
        <i class="material-icons">person</i>
        <span class="fw-bold fs-5"><?= htmlspecialchars($fullname) ?></span>
    </div>
</div>

<h4 class="fw-bold mb-4">Reserve Queue</h4>
<p>Select an office to join the queue.</p>

<div class="row g-4">
<?php while ($row = $queues->fetch_assoc()):
    $openDays = explode(',', $row['OpenIn']);
    $isOpen = in_array($nowDay, $openDays)
              && $row['IsActive']
              && $nowTime >= $row['OpenStart']
              && $nowTime <= $row['OpenEnd'];

    $queueInfo = getQueueInfo($conn,$row['Department']);
?>
<div class="col-md-6 col-lg-4">
<div class="card office-card border-success p-3 h-100">

<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="fw-bold mb-0"><?= htmlspecialchars($row['Department']) ?></h5>
    <span class="status-badge <?= $isOpen?'bg-success':'bg-danger' ?> text-white">
        <?= $isOpen?'Open':'Closed' ?>
    </span>
</div>

<p><b>Hours:</b> <?= $row['OpenStart'] ?> – <?= $row['OpenEnd'] ?></p>
<p><b>Open Days:</b> <?= implode(', ',$openDays) ?></p>

<?php if (in_array($row['Department'],$activeQueues)): ?>

<button class="btn btn-danger w-100 cancel-btn"
        data-department="<?= $row['Department'] ?>">
    Cancel Queue
</button>


<?php elseif ($isOpen): ?>

<button class="btn btn-success w-100 join-btn"
    data-department="<?= $row['Department'] ?>"
    data-queue="<?= $queueInfo['nextQueue'] ?>"
    data-people="<?= $queueInfo['peopleAhead'] ?>"
    data-eta="<?= $queueInfo['etaMinutes'] ?>">
    Join Queue
</button>

<?php else: ?>

<button class="btn btn-secondary w-100" disabled>Closed</button>

<?php endif; ?>

</div>
</div>
<?php endwhile; ?>
</div>
<script src="https://cdn.botpress.cloud/webchat/v3.5/inject.js"></script>
<script src="https://files.bpcontent.cloud/2025/12/20/14/20251220145904-LDQ968AI.js" defer></script>
</main>
</div>
</div>

<!-- CONFIRM MODAL -->
<div class="modal fade" id="confirmModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<form method="POST" action="reserve-queue-submit.php">

<div class="modal-header">
    <h5 class="modal-title">Confirm Queue Reservation</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
    <p><b>Office:</b> <span id="mDepartment"></span></p>
    <p><b>Estimated Queue:</b> <span id="mQueue"></span></p>
    <p><b>People Ahead:</b> <span id="mPeople"></span></p>
    <p><b>Estimated Time:</b> <span id="mETA"></span> minutes</p>
    <p class="text-muted small"><i>Note: Your actual queue number will be assigned after confirmation.</i></p>
    <input type="hidden" name="department" id="iDepartment">
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-success">Confirm</button>
</div>

</form>

</div>
</div>
</div>

<!-- CANCEL MODAL -->
<div class="modal fade" id="cancelModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<form method="POST" action="cancel-queue.php">

<div class="modal-header">
    <h5 class="modal-title text-danger">Cancel Queue</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
    <p>Are you sure you want to cancel your queue for:</p>
    <p class="fw-bold" id="cDepartment"></p>
    <input type="hidden" name="department" id="cDepartmentInput">
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        No
    </button>
    <button type="submit" class="btn btn-danger">
        Yes, Cancel Queue
    </button>
</div>

</form>

</div>
</div>
</div>

<!-- SUCCESS MODAL -->
<div class="modal fade" id="successModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content border-success">

<div class="modal-header bg-success text-white">
    <h5 class="modal-title">
        <i class="material-icons" style="vertical-align: middle;">check_circle</i>
        Queue Reserved Successfully!
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body text-center py-4">
    <div class="mb-3">
        <i class="material-icons text-success" style="font-size: 64px;">receipt_long</i>
    </div>
    
    <h3 class="text-success mb-3">Your Queue Number</h3>
    <div class="display-4 fw-bold text-success mb-4" id="successQueueNumber"></div>
    
    <hr class="my-4">
    
    <div class="row text-start">
        <div class="col-6">
            <p class="mb-2"><strong>Office:</strong></p>
            <p class="mb-2"><strong>People Ahead:</strong></p>
            <p class="mb-0"><strong>Estimated Time:</strong></p>
        </div>
        <div class="col-6">
            <p class="mb-2" id="successDepartment"></p>
            <p class="mb-2" id="successPeople"></p>
            <p class="mb-0" id="successETA"></p>
        </div>
    </div>
    
    <div class="alert alert-info mt-4 mb-0">
        <small>
            <i class="material-icons" style="font-size: 16px; vertical-align: middle;">info</i>
            Please wait for your number to be called. You can check the queue status anytime.
        </small>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    <a href="queue-status.php" class="btn btn-success">View Queue Status</a>
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Show success modal if queue was just reserved
<?php if ($successData): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('successQueueNumber').textContent = '<?= $successData['number'] ?>';
    document.getElementById('successDepartment').textContent = '<?= htmlspecialchars($successData['department']) ?>';
    document.getElementById('successPeople').textContent = '<?= $successData['people_ahead'] ?>';
    document.getElementById('successETA').textContent = '<?= $successData['eta'] ?> minutes';
    
    new bootstrap.Modal(document.getElementById('successModal')).show();
});
<?php endif; ?>

// Join queue modal
document.querySelectorAll('.join-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('mDepartment').textContent = btn.dataset.department;
        document.getElementById('mQueue').textContent = btn.dataset.queue;
        document.getElementById('mPeople').textContent = btn.dataset.people;
        document.getElementById('mETA').textContent = btn.dataset.eta;
        document.getElementById('iDepartment').value = btn.dataset.department;
        new bootstrap.Modal(document.getElementById('confirmModal')).show();
    });
});

// Cancel queue modal
document.querySelectorAll('.cancel-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('cDepartment').textContent = btn.dataset.department;
        document.getElementById('cDepartmentInput').value = btn.dataset.department;
        new bootstrap.Modal(document.getElementById('cancelModal')).show();
    });
});
</script>

</body>
</html>