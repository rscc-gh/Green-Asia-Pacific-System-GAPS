
<?php

// =========================================
// CHECK AND UPDATE EXPIRED RECORDS
// =========================================

// Database connection
include_once __DIR__ . '/../config/conn.php';

try {

    // Start transaction
    $conn->begin_transaction();

    // =====================================
    // 1. EXPIRE ACTIVITIES
    // =====================================

    $sql = "
        UPDATE activities
        SET status = 'Inactive'
        WHERE status = 'Active'
        AND end_date IS NOT NULL
        AND end_date < CURDATE()
    ";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error);
    }


    // =====================================
    // 2. MARK JOINED ACTIVITIES AS MISSED
    // =====================================

    $sql = "
        UPDATE activity_completion AS ac

        INNER JOIN activities AS a
            ON ac.activity_id = a.activity_id

        SET ac.status = 'Missed'

        WHERE ac.status = 'Joined'
        AND a.status <> 'Active'
    ";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error);
    }


    // =====================================
    // 3. EXPIRE REWARDS
    // =====================================

    $sql = "
        UPDATE rewards
        SET status = 'Inactive'
        WHERE status = 'Active'
        AND expiry_date IS NOT NULL
        AND expiry_date < CURDATE()
    ";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error);
    }


    // =====================================
    // 4. DEACTIVATE CLAIMED REWARDS
    // =====================================

    $sql = "
        UPDATE claimed_rewards AS cr

        INNER JOIN points_ledger AS pl
            ON cr.ledger_id = pl.ledger_id

        INNER JOIN rewards AS r
            ON pl.reward_id = r.reward_id

        SET cr.status = 'Inactive'

        WHERE cr.status = 'Active'
        AND r.status <> 'Active'
    ";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error);
    }


    // All checks successful
    $conn->commit();
} catch (Throwable $e) {

    // Undo changes if any query fails
    $conn->rollback();

    error_log("Expiry check failed: " . $e->getMessage());
}

?>