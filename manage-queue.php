<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: index.php");
    exit;
}

$fullname = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Staff';
$office   = $_SESSION['office'] ?? '';

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

/* UPDATE QUEUE */
if(isset($_POST['update'])){
    $id = $_POST['Id'];
    $start = $_POST['OpenStart'];
    $end = $_POST['OpenEnd'];
    $openIn = isset($_POST['OpenIn']) ? implode(',', $_POST['OpenIn']) : '';
    $isActive = isset($_POST['IsActive']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE queue_tbl SET OpenStart=?, OpenEnd=?, OpenIn=?, IsActive=? WHERE Id=?");
    $stmt->bind_param("sssii",$start,$end,$openIn,$isActive,$id);
    $stmt->execute();

    if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'){
        echo json_encode(['status'=>'success']);
        exit;
    } else {
        header("Location: manage-queue.php");
        exit;
    }
}

/* FETCH QUEUES */
$stmt = $conn->prepare("SELECT * FROM queue_tbl WHERE Department = ? ORDER BY Department ASC");
$stmt->bind_param("s", $office);
$stmt->execute();
$queues = $stmt->get_result();

$days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MANAGE QUEUE</title>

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
</style>
</head>

<body>

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 bg-success min-vh-100 p-0">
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
      <a class="nav-link sidebar-link text-white" href="#">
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
<main class="col-md-9 col-lg-10 px-4 py-4">

<div class="mb-4 border-bottom pb-2">
  <div class="fw-bold fs-5 d-flex align-items-center gap-2">
    <i class="material-icons">person</i>
    <?= htmlspecialchars($fullname) ?>
  </div>
  <div class="text-muted"><?= htmlspecialchars($office) ?></div>
</div>

<h4 class="fw-bold mb-4">Manage Queue</h4>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-success">
<tr>
  <th>Department</th>
  <th>Open Start</th>
  <th>Open End</th>
  <th>Open In</th>
  <th class="text-center">Active</th>
  <th>Action</th>
</tr>
</thead>
<tbody>

<?php while($q = $queues->fetch_assoc()):
    $openDays = explode(',', $q['OpenIn']);
?>
<tr data-id="<?= $q['Id'] ?>">
  <td><?= htmlspecialchars($q['Department']) ?></td>
  <td><input type="time" class="form-control start-time" value="<?= $q['OpenStart'] ?>"></td>
  <td><input type="time" class="form-control end-time" value="<?= $q['OpenEnd'] ?>"></td>
  <td>
    <?php foreach($days as $day): ?>
    <div class="form-check form-check-inline">
      <input class="form-check-input open-day" type="checkbox" value="<?= $day ?>" <?= in_array($day,$openDays)?'checked':'' ?>>
      <label class="form-check-label"><?= $day ?></label>
    </div>
    <?php endforeach; ?>
  </td>
  <td class="text-center">
    <input type="checkbox" class="is-active" <?= $q['IsActive'] ? 'checked' : '' ?>>
  </td>
  <td>
    <button class="btn btn-success btn-sm save-btn">Save</button>
  </td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>

</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.querySelectorAll('.save-btn').forEach(btn => {
  btn.addEventListener('click', function () {

    const row = this.closest('tr');
    const id = row.dataset.id;
    const dept = row.children[0].textContent.trim();
    const start = row.querySelector('.start-time').value;
    const end = row.querySelector('.end-time').value;
    const days = Array.from(row.querySelectorAll('.open-day:checked')).map(c => c.value);
    const isActive = row.querySelector('.is-active').checked ? 1 : 0;

    if (!start || !end) {
      alert("Start and End times are required.");
      return;
    }

    if (days.length === 0) {
      alert("Please select at least one day.");
      return;
    }

    if (!confirm("Save changes for " + dept + "?")) {
      return;
    }

    const formData = new FormData();
    formData.append('update', 1);
    formData.append('Id', id);
    formData.append('OpenStart', start);
    formData.append('OpenEnd', end);
    days.forEach(d => formData.append('OpenIn[]', d));
    if (isActive) formData.append('IsActive', 1);

    fetch('', {
      method: 'POST',
      body: formData,
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        alert("Queue updated successfully.");
      } else {
        alert("Failed to save changes.");
      }
    })
    .catch(() => alert("Failed to save changes."));
  });
});
</script>

</body>
</html>
