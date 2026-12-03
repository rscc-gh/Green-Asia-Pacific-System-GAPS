<?php

include __DIR__ . '/../config/conn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}

$userID = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'mark_one') {

    $notifID = filter_input(INPUT_POST, 'notifId', FILTER_VALIDATE_INT);

    if (!$notifID) {
        http_response_code(400);
        echo json_encode(['success' => false]);
        exit;
    }

    $query = "INSERT IGNORE INTO notification_reads (notification_id, user_id)
              SELECT notification_id, ?
              FROM notifications
              WHERE notification_id = ?";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $userID, $notifID);
} elseif ($action === 'mark_all') {

    $query = "INSERT IGNORE INTO notification_reads (notification_id, user_id)
              SELECT notification_id, ?
              FROM notifications";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $userID);
} else {

    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$success = mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

echo json_encode(['success' => $success]);

?>