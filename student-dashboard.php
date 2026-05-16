<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>STUDENT DASHBOARD</title>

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

.table-scroll {
    max-height: 500px;      
    overflow-y: auto;
}

/* Make table rows clickable */
tbody tr {
    cursor: pointer;
    transition: background-color 0.2s;
}

tbody tr:hover {
    background-color: #e9ecef;
}

</style>
</head>

<body>

<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

// USE FULL NAME FROM SESSION 
$fullname = $_SESSION["fullname"];
$userId   = $_SESSION["user_id"];

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

// Fetch all queues for this student
$sql = "
SELECT qd.Queue_number,
       q.Department,
       qd.CreatedAt,
       qd.FinishedAt,
       qd.CancelledAt
FROM queue_dtls qd
JOIN queue_tbl q ON qd.Queue_Id = q.Id
WHERE qd.User_Id = ?
ORDER BY qd.CreatedAt DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// PH timezone
date_default_timezone_set('Asia/Manila');
$nowTime = date('H:i');
?>

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 d-md-block bg-success min-vh-100 sidebar p-0">
  <div class="d-flex align-items-center gap-2 p-3 border-bottom fw-bold text-white">
        <i class="material-icons" style="font-size: 50px;">lightbulb_circle</i> SMARTQUEUE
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
<h4 class="fw-bold mb-4">My Queues</h4>
<p>View all the queues you have reserved.</p>

<div class="table-responsive table-scroll">
<table class="table table-bordered table-striped align-middle">
    <thead class="table-success">
        <tr>
            <th>Queue Number</th>
            <th>Office</th>
            <th>Status</th>
            <th>Created At</th>
            <th>Finished At</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()):
            if ($row['CancelledAt']) {
                $status = 'Cancelled';
            } elseif ($row['FinishedAt']) {
                $status = 'Completed';
            } else {
                $status = 'In Progress';
            }
    ?>
        <tr class="queue-row" 
            data-queue="<?= htmlspecialchars($row['Queue_number']) ?>"
            data-department="<?= htmlspecialchars($row['Department']) ?>"
            data-status="<?= htmlspecialchars($status) ?>"
            data-created="<?= date('M d, Y H:i', strtotime($row['CreatedAt'])) ?>"
            data-finished="<?= $row['FinishedAt'] ? date('M d, Y H:i', strtotime($row['FinishedAt'])) : '-' ?>">
            <td><?= htmlspecialchars($row['Queue_number']) ?></td>
            <td><?= htmlspecialchars($row['Department']) ?></td>
            <td>
                <span class="status-badge
    <?= $status=='In Progress' ? 'bg-warning text-dark' :
       ($status=='Completed' ? 'bg-success text-white' :
       'bg-danger text-white') ?>">

                    <?= $status ?>
                </span>
            </td>
            <td><?= date('M d, Y H:i', strtotime($row['CreatedAt'])) ?></td>
            <td><?= $row['FinishedAt'] ? date('M d, Y H:i', strtotime($row['FinishedAt'])) : '-' ?></td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<script src="https://cdn.botpress.cloud/webchat/v3.5/inject.js"></script>
<script src="https://files.bpcontent.cloud/2025/12/20/14/20251220145904-LDQ968AI.js" defer></script>
</div>

<?php if ($result->num_rows === 0): ?>
<p class="text-muted mt-3">You have not reserved any queues yet.</p>
<?php endif; ?>

</main>
</div>
</div>

<!-- QUEUE DETAILS MODAL -->
<div class="modal fade" id="queueDetailsModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content border-success">

<div class="modal-header bg-success text-white">
    <h5 class="modal-title">
        <i class="material-icons" style="vertical-align: middle;">event_note</i>
        Queue Ticket
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body text-center py-4">
    <div class="mb-3">
        <i class="material-icons text-success" style="font-size: 64px;">receipt_long</i>
    </div>
    
    <h3 class="text-success mb-3">Your Queue Number</h3>
    <div class="display-4 fw-bold text-success mb-4" id="detailQueueNumber"></div>
    
    <hr class="my-4">
    
    <div class="row text-start">
        <div class="col-6">
            <p class="mb-2"><strong>Office:</strong></p>
            <p class="mb-2"><strong>Status:</strong></p>
            <p class="mb-2"><strong>Created At:</strong></p>
            <p class="mb-0"><strong>Finished At:</strong></p>
        </div>
        <div class="col-6">
            <p class="mb-2" id="detailDepartment"></p>
            <p class="mb-2"><span id="detailStatus" class="status-badge"></span></p>
            <p class="mb-2" id="detailCreated"></p>
            <p class="mb-0" id="detailFinished"></p>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Make table rows clickable
document.querySelectorAll('.queue-row').forEach(row => {
    row.addEventListener('click', function() {
        const queueNumber = this.dataset.queue;
        const department = this.dataset.department;
        const status = this.dataset.status;
        const created = this.dataset.created;
        const finished = this.dataset.finished;
        
        // Populate modal
        document.getElementById('detailQueueNumber').textContent = queueNumber;
        document.getElementById('detailDepartment').textContent = department;
        document.getElementById('detailCreated').textContent = created;
        document.getElementById('detailFinished').textContent = finished;
        
        // Set status badge
        const statusBadge = document.getElementById('detailStatus');
        statusBadge.textContent = status;
        statusBadge.className = 'status-badge';
        
        if (status === 'Waiting') {
            statusBadge.classList.add('bg-warning', 'text-dark');
        } else if (status === 'Completed') {
            statusBadge.classList.add('bg-success', 'text-white');
        } else if (status === 'Cancelled') {
            statusBadge.classList.add('bg-danger', 'text-white');
        }
        
        // Show modal
        new bootstrap.Modal(document.getElementById('queueDetailsModal')).show();
    });
});
</script>

</body>
</html>