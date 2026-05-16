<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

date_default_timezone_set('Asia/Manila');
$now = date('Y-m-d H:i:s');

$fullname = $_SESSION["fullname"] ?? $_SESSION["username"];
$office   = $_SESSION["office"]; // Cashier / Registrar

/* =========================
   HELPER FUNCTION: AUTO-SERVE NEXT
========================= */
function autoServeNext($conn, $office, $now) {
    $stmt = $conn->prepare("
        SELECT qd.Id
        FROM queue_dtls qd
        JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
        WHERE qt.Department = ?
          AND qd.ProgressAt IS NULL
          AND qd.FinishedAt IS NULL
          AND qd.CancelledAt IS NULL
        ORDER BY qd.CreatedAt ASC
        LIMIT 1
    ");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $nextPerson = $stmt->get_result()->fetch_assoc();

    if ($nextPerson) {
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET ProgressAt = ?
            WHERE Id = ?
        ");
        $stmt->bind_param("si", $now, $nextPerson['Id']);
        $stmt->execute();
    }
}

/* =========================
   AJAX ACTION HANDLER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $action = $_POST['action'];
    $id     = intval($_POST['id']);

    // Get Queue_Id of this office
    $stmt = $conn->prepare("SELECT Id FROM queue_tbl WHERE Department=? LIMIT 1");
    $stmt->bind_param("s", $office);
    $stmt->execute();
    $queueId = $stmt->get_result()->fetch_assoc()['Id'];

    if ($action === 'serve') {
        // Clear any existing serving in this office
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET ProgressAt = NULL
            WHERE Queue_Id = ? AND FinishedAt IS NULL AND CancelledAt IS NULL
        ");
        $stmt->bind_param("i", $queueId);
        $stmt->execute();

        // Set new serving
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET ProgressAt = ?
            WHERE Id = ?
        ");
        $stmt->bind_param("si", $now, $id);
        $stmt->execute();
    }

    if ($action === 'complete') {
        // Mark as finished
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET FinishedAt = ?
            WHERE Id = ?
        ");
        $stmt->bind_param("si", $now, $id);
        $stmt->execute();

        // ✅ AUTO-SERVE NEXT PERSON
        autoServeNext($conn, $office, $now);
    }

    if ($action === 'skip') {
        // Send to back of queue by updating CreatedAt to NOW
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET ProgressAt = NULL,
                CreatedAt = NOW()
            WHERE Id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // ✅ AUTO-SERVE NEXT PERSON
        autoServeNext($conn, $office, $now);
    }

    if ($action === 'cancel') {
        // Mark as cancelled
        $stmt = $conn->prepare("
            UPDATE queue_dtls 
            SET CancelledAt = ?
            WHERE Id = ?
        ");
        $stmt->bind_param("si", $now, $id);
        $stmt->execute();
        
        // ✅ AUTO-SERVE NEXT PERSON
        autoServeNext($conn, $office, $now);
    }

    echo json_encode(['success'=>true]);
    exit;
}

/* =========================
   FETCH DATA
========================= */

// Waiting list
$stmt = $conn->prepare("
    SELECT qd.Id, qd.Queue_number, qd.CreatedAt, u.fullname
    FROM queue_dtls qd
    JOIN users u ON qd.User_Id = u.Id
    JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
    WHERE qt.Department = ?
    AND qd.ProgressAt IS NULL
    AND qd.FinishedAt IS NULL
    AND qd.CancelledAt IS NULL
    ORDER BY qd.CreatedAt ASC
");
$stmt->bind_param("s", $office);
$stmt->execute();
$waitingList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Now serving
$stmt = $conn->prepare("
    SELECT qd.Id, qd.Queue_number, u.fullname
    FROM queue_dtls qd
    JOIN users u ON qd.User_Id = u.Id
    JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
    WHERE qt.Department = ?
    AND qd.ProgressAt IS NOT NULL
    AND qd.FinishedAt IS NULL
    AND qd.CancelledAt IS NULL
    LIMIT 1
");
$stmt->bind_param("s", $office);
$stmt->execute();
$nowServing = $stmt->get_result()->fetch_assoc();

// Next queue
$stmt = $conn->prepare("
    SELECT Queue_number
    FROM queue_dtls qd
    JOIN queue_tbl qt ON qd.Queue_Id = qt.Id
    WHERE qt.Department = ?
    AND qd.ProgressAt IS NULL
    AND qd.FinishedAt IS NULL
    AND qd.CancelledAt IS NULL
    ORDER BY qd.CreatedAt ASC
    LIMIT 1
");
$stmt->bind_param("s", $office);
$stmt->execute();
$nextQueue = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>STAFF DASHBOARD</title>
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
    line-height: 1;
}

nav .material-icons {
    vertical-align: middle;
}

</style>
</head>

<body>
<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 d-md-block bg-success min-vh-100 sidebar p-0">
  <div class="d-flex align-items-center gap-2 p-3 border-bottom fw-bold text-white">
    <i class="material-icons" style="font-size: 50px;">lightbulb_circle</i> SMARTQUEUE
  </div>

  <ul class="nav flex-column mt-3">
    <li class="nav-item">
      <a class="nav-link sidebar-link text-white" href="staff-dashboard.php">
        <i class="material-icons">home</i> Dashboard
      </a>
    </li>

    <li class="nav-item">
      <a class="nav-link sidebar-link text-white" href="manage-queue.php">
        <i class="material-icons">manage_accounts</i> Manage Queue
      </a>
    </li>

    <li class="nav-item">
      <a class="nav-link sidebar-link text-white" href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
        <i class="material-icons">logout</i> Logout
      </a>
    </li>
  </ul>
</nav>

<!-- MAIN -->
<main class="col-md-9 col-lg-10 p-4">

<div class="mb-4 border-bottom pb-2">
<div class="d-flex align-items-center gap-2 fw-bold fs-5">
    <i class="material-icons">person</i>
    <span class="fw-bold fs-5"><?= htmlspecialchars($fullname) ?></span>
</div>
<div class="text-muted"><?= htmlspecialchars($office) ?></div>
</div>

<div class="row g-4">

<!-- WAITING LIST -->
<div class="col-lg-4">
<div class="card border-success">
<div class="card-body">
<h5 class="fw-bold text-center mb-3">Waiting List</h5>

<?php if ($waitingList): foreach ($waitingList as $q): ?>
<div class="d-flex justify-content-between align-items-center border-bottom py-2">
  <div>
    <div class="fw-bold"><?= $q['Queue_number'] ?></div>
    <small><?= htmlspecialchars($q['fullname']) ?></small>
  </div>
  <button class="btn btn-success btn-sm action"
          data-action="serve"
          data-id="<?= $q['Id'] ?>">Serve</button>
</div>
<?php endforeach; else: ?>
<div class="text-muted text-center">No waiting queue</div>
<?php endif; ?>

</div>
</div>
</div>

<!-- NOW SERVING -->
<div class="col-lg-8">
<div class="card border-success text-center p-5">
<h4 class="fw-bold">Now Serving</h4>

<div class="display-1 fw-bold">
<?= $nowServing['Queue_number'] ?? '---' ?>
</div>

<div class="fs-4 mb-3">
<?= htmlspecialchars($nowServing['fullname'] ?? '---') ?>
</div>

<div class="text-muted mb-4">
Next: <?= $nextQueue['Queue_number'] ?? '---' ?>
</div>

<div class="d-flex justify-content-center gap-3 flex-wrap">
<button class="btn btn-success btn-lg"
        data-bs-toggle="modal"
        data-bs-target="#completeModal"
        data-id="<?= $nowServing['Id'] ?? '' ?>"
        data-queue="<?= $nowServing['Queue_number'] ?? '' ?>"
        data-name="<?= htmlspecialchars($nowServing['fullname'] ?? '') ?>"
        <?= !$nowServing ? 'disabled' : '' ?>>
<i class="material-icons" style="vertical-align: middle;">check_circle</i>
Complete
</button>

<button class="btn btn-warning btn-lg"
        data-bs-toggle="modal"
        data-bs-target="#skipModal"
        data-id="<?= $nowServing['Id'] ?? '' ?>"
        data-queue="<?= $nowServing['Queue_number'] ?? '' ?>"
        data-name="<?= htmlspecialchars($nowServing['fullname'] ?? '') ?>"
        <?= !$nowServing ? 'disabled' : '' ?>>
<i class="material-icons" style="vertical-align: middle;">skip_next</i>
Skip
</button>

<button class="btn btn-danger btn-lg"
        data-bs-toggle="modal"
        data-bs-target="#cancelModal"
        data-id="<?= $nowServing['Id'] ?? '' ?>"
        data-queue="<?= $nowServing['Queue_number'] ?? '' ?>"
        data-name="<?= htmlspecialchars($nowServing['fullname'] ?? '') ?>"
        <?= !$nowServing ? 'disabled' : '' ?>>
<i class="material-icons" style="vertical-align: middle;">cancel</i>
Cancel (No Show)
</button>
</div>

</div>
</div>

</div>
</main>
</div>
</div>

<!-- COMPLETE CONFIRMATION MODAL -->
<div class="modal fade" id="completeModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header bg-success text-white">
    <h5 class="modal-title">
        <i class="material-icons" style="vertical-align: middle;">check_circle</i>
        Complete Queue
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
    <p class="mb-3">Mark this queue as completed?</p>
    
    <div class="alert alert-success">
        <strong>Queue Number:</strong> <span id="completeQueueNumber"></span><br>
        <strong>Customer:</strong> <span id="completeCustomerName"></span>
    </div>
    
    <p class="text-muted small mb-0">
        <i class="material-icons" style="font-size: 16px; vertical-align: middle;">info</i>
        This will mark the service as finished and automatically serve the next person in line.
    </p>
    
    <input type="hidden" id="completeQueueId">
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        No, Go Back
    </button>
    <button type="button" class="btn btn-success" id="confirmCompleteBtn">
        <i class="material-icons" style="vertical-align: middle; font-size: 18px;">check_circle</i>
        Yes, Complete Queue
    </button>
</div>

</div>
</div>
</div>

<!-- SKIP CONFIRMATION MODAL -->
<div class="modal fade" id="skipModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header bg-warning text-dark">
    <h5 class="modal-title">
        <i class="material-icons" style="vertical-align: middle;">skip_next</i>
        Skip Queue
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
    <p class="mb-3">Skip this customer and move them to the back of the queue?</p>
    
    <div class="alert alert-warning">
        <strong>Queue Number:</strong> <span id="skipQueueNumber"></span><br>
        <strong>Customer:</strong> <span id="skipCustomerName"></span>
    </div>
    
    <p class="text-muted small mb-0">
        <i class="material-icons" style="font-size: 16px; vertical-align: middle;">info</i>
        This will send the customer to the back of the queue and automatically serve the next person.
    </p>
    
    <input type="hidden" id="skipQueueId">
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        No, Go Back
    </button>
    <button type="button" class="btn btn-warning" id="confirmSkipBtn">
        <i class="material-icons" style="vertical-align: middle; font-size: 18px;">skip_next</i>
        Yes, Skip Queue
    </button>
</div>

</div>
</div>
</div>

<!-- CANCEL CONFIRMATION MODAL -->
<div class="modal fade" id="cancelModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header bg-danger text-white">
    <h5 class="modal-title">
        <i class="material-icons" style="vertical-align: middle;">warning</i>
        Cancel Queue - No Show
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
    <p class="mb-3">Are you sure you want to cancel this queue due to no-show?</p>
    
    <div class="alert alert-warning">
        <strong>Queue Number:</strong> <span id="modalQueueNumber"></span><br>
        <strong>Customer:</strong> <span id="modalCustomerName"></span>
    </div>
    
    <p class="text-muted small mb-0">
        <i class="material-icons" style="font-size: 16px; vertical-align: middle;">info</i>
        This action will mark the queue as cancelled and automatically serve the next person in line.
    </p>
    
    <input type="hidden" id="modalQueueId">
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        No, Go Back
    </button>
    <button type="button" class="btn btn-danger" id="confirmCancelBtn">
        <i class="material-icons" style="vertical-align: middle; font-size: 18px;">cancel</i>
        Yes, Cancel Queue
    </button>
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Handle regular action buttons (Serve from waiting list)
document.querySelectorAll('.action').forEach(btn => {
    btn.onclick = () => {
        if (!btn.dataset.id) return;

        fetch('', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: `action=${btn.dataset.action}&id=${btn.dataset.id}`
        })
        .then(() => location.reload());
    };
});

// Handle complete modal
const completeModal = document.getElementById('completeModal');
completeModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const queueId = button.getAttribute('data-id');
    const queueNumber = button.getAttribute('data-queue');
    const customerName = button.getAttribute('data-name');
    
    document.getElementById('completeQueueId').value = queueId;
    document.getElementById('completeQueueNumber').textContent = queueNumber;
    document.getElementById('completeCustomerName').textContent = customerName;
});

document.getElementById('confirmCompleteBtn').onclick = () => {
    const queueId = document.getElementById('completeQueueId').value;
    
    if (!queueId) return;
    
    fetch('', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `action=complete&id=${queueId}`
    })
    .then(() => location.reload());
};

// Handle skip modal
const skipModal = document.getElementById('skipModal');
skipModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const queueId = button.getAttribute('data-id');
    const queueNumber = button.getAttribute('data-queue');
    const customerName = button.getAttribute('data-name');
    
    document.getElementById('skipQueueId').value = queueId;
    document.getElementById('skipQueueNumber').textContent = queueNumber;
    document.getElementById('skipCustomerName').textContent = customerName;
});

document.getElementById('confirmSkipBtn').onclick = () => {
    const queueId = document.getElementById('skipQueueId').value;
    
    if (!queueId) return;
    
    fetch('', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `action=skip&id=${queueId}`
    })
    .then(() => location.reload());
};

// Handle cancel modal - populate data when opened
const cancelModal = document.getElementById('cancelModal');
cancelModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const queueId = button.getAttribute('data-id');
    const queueNumber = button.getAttribute('data-queue');
    const customerName = button.getAttribute('data-name');
    
    document.getElementById('modalQueueId').value = queueId;
    document.getElementById('modalQueueNumber').textContent = queueNumber;
    document.getElementById('modalCustomerName').textContent = customerName;
});

// Handle cancel confirmation
document.getElementById('confirmCancelBtn').onclick = () => {
    const queueId = document.getElementById('modalQueueId').value;
    
    if (!queueId) return;
    
    fetch('', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `action=cancel&id=${queueId}`
    })
    .then(() => location.reload());
};

// Auto-refresh every 3 seconds (but not when modal is open)
let refreshInterval = setInterval(() => {
    // Check if any modal is currently open
    const isModalOpen = document.querySelector('.modal.show');
    
    if (!isModalOpen) {
        location.reload();
    }
}, 3000);
</script>

</body>
</html>