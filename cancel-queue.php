<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$userId = $_SESSION['user_id'];

$conn = new mysqli("localhost","root","","smartqueue");
if ($conn->connect_error) die("DB Connection Error");

/*
 CANCEL the student's ACTIVE queue
 (waiting OR currently serving)
*/
$stmt = $conn->prepare("
    UPDATE queue_dtls
    SET CancelledAt = NOW()
    WHERE User_Id = ?
      AND FinishedAt IS NULL
      AND CancelledAt IS NULL
    ORDER BY CreatedAt DESC
    LIMIT 1
");

$stmt->bind_param("i", $userId);
$stmt->execute();

/* DEBUG SAFETY CHECK */
if ($stmt->affected_rows === 0) {
    // Nothing cancelled – likely no active queue
    // You can log this if needed
}

header("Location: reserve-queue.php");
exit;
