<?php
session_start();
$conn = new mysqli("localhost", "root", "", "smartqueue");

if ($conn->connect_error) {
    die("Connection failed");
}

// Get flash message once
$status = $_SESSION['status'] ?? "";
unset($_SESSION['status']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = $_POST['username'];
    $password = $_POST['password'];

    // ✅ ADD fullname to SELECT
    $stmt = $conn->prepare("
        SELECT id, username, password, fullname, office, role 
        FROM users 
        WHERE BINARY username = ?
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // PLAINTEXT PASSWORD CHECK (school project)
        if ($password === $user['password']) {

            // ✅ STORE ALL NEEDED SESSION VALUES
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname']; // ⭐ FIX
            $_SESSION['office']   = $user['office'];
            $_SESSION['role']     = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header("Location: admin.php");
            } elseif ($user['role'] === 'student') {
                header("Location: student-dashboard.php");
            } elseif ($user['role'] === 'staff') {
                header("Location: staff-dashboard.php");
            } else {
                header("Location: admin.php");
            }
            exit();

        } else {
            $_SESSION['status'] = "wrong";
            header("Location: index.php");
            exit();
        }

    } else {
        $_SESSION['status'] = "notfound";
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>LOGIN</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center vh-100">

<div class="card shadow-lg border-0" style="max-width: 450px; width: 100%;">
  <div class="card-body p-4">

    <h3 class="text-center fw-bold text-success mb-1">SMARTQUEUE</h3>
    <p class="text-center text-muted mb-4">
      Cavite State University - Imus Campus
    </p>

    <!-- MESSAGE (SHOWS ONCE ONLY) -->
    <?php if ($status === "wrong") { ?>
        <p class="text-danger text-center">Incorrect password.</p>
    <?php } ?>

    <?php if ($status === "notfound") { ?>
        <p class="text-warning text-center">User not found.</p>
    <?php } ?>

    <form method="post" autocomplete="off">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Enter Username" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter Password" required>
      </div>

      <button type="submit" class="btn btn-success w-100">
        Log In
      </button>
    </form>

  </div>
</div>

</body>
</html>
