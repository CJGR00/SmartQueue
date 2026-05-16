<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost","root","","smartqueue");
date_default_timezone_set('Asia/Manila');

$userId     = $_SESSION['user_id'];
$department = $_POST['department'] ?? '';

if (!$department) {
    die("No department received");
}

/* START TRANSACTION - Prevents duplicate queue numbers */
$conn->begin_transaction();

try {
    /* 1️⃣ GET QUEUE ID (OFFICE) */
    $stmt = $conn->prepare("
        SELECT Id
        FROM queue_tbl
        WHERE Department = ?
          AND IsActive = 1
        LIMIT 1
    ");
    $stmt->bind_param("s", $department);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        throw new Exception("Office not found");
    }

    $queueId = $res->fetch_assoc()['Id'];

    /* 2️⃣ CHECK ACTIVE QUEUE */
    $check = $conn->prepare("
        SELECT Id
        FROM queue_dtls
        WHERE User_Id = ?
          AND Queue_Id = ?
          AND FinishedAt IS NULL
          AND CancelledAt IS NULL
        LIMIT 1
    ");
    $check->bind_param("ii", $userId, $queueId);
    $check->execute();
    $checkRes = $check->get_result();

    if ($checkRes->num_rows > 0) {
        throw new Exception("already_reserved");
    }

    /* 3️⃣ GENERATE QUEUE NUMBER WITH LOCK */
    $prefix = strtoupper(substr($department, 0, 1));
    $today  = date('mdY');

    // Use FOR UPDATE to lock the rows being counted
    $stmt2 = $conn->prepare("
        SELECT Queue_number
        FROM queue_dtls
        WHERE Queue_Id = ?
        AND DATE(CreatedAt) = CURDATE()
        AND CancelledAt IS NULL
        ORDER BY CreatedAt DESC
        LIMIT 1
        FOR UPDATE
    ");

    $stmt2->bind_param("i", $queueId);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    $sequence = 0;
    if ($row = $res2->fetch_assoc()) {
        $parts = explode('-', $row['Queue_number']);
        $sequence = (int) end($parts);
    }

    $sequence++; // Increment for next queue
    $queueNumber = "{$prefix}-{$today}-{$sequence}";

    /* 4️⃣ INSERT QUEUE */
    $now = date('Y-m-d H:i:s');

    $insert = $conn->prepare("
        INSERT INTO queue_dtls
        (User_Id, Queue_Id, Queue_number, CreatedAt, FinishedAt)
        VALUES (?, ?, ?, ?, NULL)
    ");
    $insert->bind_param("iiss", $userId, $queueId, $queueNumber, $now);
    $insert->execute();

    $insertedId = $conn->insert_id;

    /* 5️⃣ GET PEOPLE AHEAD (for display) */
    $stmt3 = $conn->prepare("
        SELECT COUNT(*) AS waiting
        FROM queue_dtls
        WHERE Queue_Id = ?
        AND FinishedAt IS NULL
        AND CancelledAt IS NULL
        AND ProgressAt IS NULL
        AND Id < ?
    ");
    $stmt3->bind_param("ii", $queueId, $insertedId);
    $stmt3->execute();
    $waiting = $stmt3->get_result()->fetch_assoc()['waiting'];

    $etaMinutes = max(0, $waiting) * 2;

    /* COMMIT TRANSACTION - All changes saved together */
    $conn->commit();

    /* 6️⃣ STORE SUCCESS DATA IN SESSION */
    $_SESSION['queue_success'] = [
        'number' => $queueNumber,
        'department' => $department,
        'people_ahead' => $waiting,
        'eta' => $etaMinutes
    ];

    /* 7️⃣ REDIRECT */
    header("Location: reserve-queue.php?success=1");
    exit;

} catch (Exception $e) {
    /* ROLLBACK if any error occurs */
    $conn->rollback();
    
    if ($e->getMessage() === "already_reserved") {
        header("Location: reserve-queue.php?error=already_reserved");
    } else {
        header("Location: reserve-queue.php?error=failed");
    }
    exit;
}