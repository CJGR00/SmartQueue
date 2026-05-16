<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "smartqueue");
if ($conn->connect_error) die("DB Connection Error");

/* FULL NAME FOR HEADER */
$fullnameHeader = $_SESSION['fullname'] ?? $_SESSION['username'];

/* ADD USER */
if (isset($_POST["add"])) {
    $fullname = $_POST["fullname"];
    $username = $_POST["username"];
    $password = $_POST["password"];
    $role = $_POST["role"];
    $office = ($role === "staff") ? $_POST["office"] : "none";

    $stmt = $conn->prepare(
        "INSERT INTO users (fullname, username, password, role, office)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("sssss", $fullname, $username, $password, $role, $office);
    $stmt->execute();
    header("Location: admin-users.php");
    exit;
}

/* UPDATE USER */
if (isset($_POST["edit"])) {
    $id = $_POST["id"];
    $fullname = $_POST["fullname"];
    $username = $_POST["username"];
    $role = $_POST["role"];
    $office = ($role === "staff") ? $_POST["office"] : "none";

    if (!empty($_POST["password"])) {
        $password = $_POST["password"];
        $stmt = $conn->prepare(
            "UPDATE users SET fullname=?, username=?, password=?, role=?, office=? WHERE id=?"
        );
        $stmt->bind_param("sssssi", $fullname, $username, $password, $role, $office, $id);
    } else {
        $stmt = $conn->prepare(
            "UPDATE users SET fullname=?, username=?, role=?, office=? WHERE id=?"
        );
        $stmt->bind_param("ssssi", $fullname, $username, $role, $office, $id);
    }
    $stmt->execute();
    header("Location: admin-users.php");
    exit;
}

/* DELETE USER */
if (isset($_POST["delete"])) {
    $id = $_POST["id"];
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: admin-users.php");
    exit;
}

/* FETCH USERS */
$users = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ADMIN USERS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

<style>
.form-control,.form-select{padding:6px 8px;font-size:14px}
.table td,.table th{padding:6px 8px;vertical-align:middle}
.sidebar-link,.nav-link{
    display:flex;align-items:center;gap:10px;
    padding:10px 16px;font-weight:500
}
.nav-link .material-icons{font-size:20px}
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
<main class="col-md-9 col-lg-10 p-4">

<!-- UPPER LEFT FULL NAME -->
<div class="mb-3 pb-2 border-bottom">
  <div class="d-flex align-items-center gap-2 fw-bold fs-5">
    <i class="material-icons">person</i>
    <?= htmlspecialchars($fullnameHeader) ?>
  </div>
</div>

<!-- TITLE INSIDE CONTENT -->
<h4 class="fw-bold mb-3">Users Management</h4>

<!-- ADD USER -->
<form method="post" class="mb-4">
<div class="row g-2 align-items-end">

<div class="col-md-4">
    <label class="form-label small fw-semibold">Full Name</label>
    <input class="form-control" placeholder="fullname" name="fullname" required>
</div>

<div class="col-md-3">
    <label class="form-label small fw-semibold">Username</label>
    <input class="form-control" placeholder="username" name="username" required>
</div>

<div class="col-md-3">
    <label class="form-label small fw-semibold">Password</label>
    <input class="form-control" placeholder="password" type="password" name="password" required>
</div>

<div class="col-md-1">
    <label class="form-label small fw-semibold">Role</label>
    <select class="form-select" name="role">
        <option value="student">student</option>
        <option value="staff">staff</option>
        <option value="admin">admin</option>
    </select>
</div>

<div class="col-md-1">
    <label class="form-label small fw-semibold">Office</label>
    <select class="form-select" name="office"></select>
</div>

<div class="col-md-12 text-end mt-3">
    <button class="btn btn-success btn-sm px-3" name="add">Add User</button>
</div>

</div>
</form>

<!-- USERS TABLE -->
<table class="table table-bordered table-sm">
<thead class="table-success">
<tr>
<th>ID</th><th>Fullname</th><th>Username</th><th>Role</th><th>Office</th><th>Action</th>
</tr>
</thead>
<tbody>

<?php while($u = $users->fetch_assoc()): ?>
<tr>
<td><?= $u['id'] ?></td>
<td><?= htmlspecialchars($u['fullname']) ?></td>
<td><?= htmlspecialchars($u['username']) ?></td>
<td><?= $u['role'] ?></td>
<td><?= $u['office'] ?></td>
<td>
<button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $u['id'] ?>">edit</button>
<button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#del<?= $u['id'] ?>">delete</button>
</td>
</tr>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="edit<?= $u['id'] ?>" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<form method="post">
<input type="hidden" name="id" value="<?= $u['id'] ?>">

<div class="modal-body">

<label class="form-label small fw-semibold">Full Name</label>
<input class="form-control mb-2" name="fullname"
       value="<?= htmlspecialchars($u['fullname']) ?>" required>

<label class="form-label small fw-semibold">Username</label>
<input class="form-control mb-2" name="username"
       value="<?= htmlspecialchars($u['username']) ?>" required>

<label class="form-label small fw-semibold">Password (optional)</label>
<input class="form-control mb-2" type="password" name="password"
       placeholder="New password">

<label class="form-label small fw-semibold">Role</label>
<select class="form-select mb-2" name="role">
    <option value="student" <?= $u['role']=='student'?'selected':'' ?>>student</option>
    <option value="staff" <?= $u['role']=='staff'?'selected':'' ?>>staff</option>
    <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>admin</option>
</select>

<label class="form-label small fw-semibold">Office</label>
<select class="form-select" name="office"
        data-current="<?= $u['office'] ?>"></select>

</div>

<div class="modal-footer bg-light">
<button class="btn btn-success btn-sm" name="edit">Save Changes</button>
</div>

</form>
</div>
</div>
</div>



<!-- DELETE MODAL -->
<div class="modal fade" id="del<?= $u['id'] ?>">
<div class="modal-dialog">
<div class="modal-content">

<form method="post">
<input type="hidden" name="id" value="<?= $u['id'] ?>">

<div class="modal-body">
delete <?= htmlspecialchars($u['fullname']) ?>?
</div>

<div class="modal-footer">
<button class="btn btn-danger btn-sm" name="delete">delete</button>
</div>

</form>
</div>
</div>
</div>


<?php endwhile; ?>

</tbody>
</table>

</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function buildOffice(role, office, current="none") {
    office.innerHTML = "";
    if (role.value === "staff") {
        ["registrar","cashier"].forEach(v=>{
            let o=document.createElement("option");
            o.value=v; o.text=v;
            if(v===current) o.selected=true;
            office.appendChild(o);
        });
    } else {
        let o=document.createElement("option");
        o.value="none"; o.text="none"; o.selected=true;
        office.appendChild(o);
    }
}

/* ADD USER */
const addForm=document.querySelector("form");
const addRole=addForm.querySelector("select[name='role']");
const addOffice=addForm.querySelector("select[name='office']");
buildOffice(addRole,addOffice);
addRole.addEventListener("change",()=>buildOffice(addRole,addOffice));

/* EDIT MODALS */
document.querySelectorAll(".modal").forEach(modal=>{
    modal.addEventListener("shown.bs.modal",()=>{
        const role=modal.querySelector("select[name='role']");
        const office=modal.querySelector("select[name='office']");
        if(!role||!office) return;
        buildOffice(role,office,office.dataset.current);
        role.addEventListener("change",()=>buildOffice(role,office));
    });
});
</script>

</body>
</html>
