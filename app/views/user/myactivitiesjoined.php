<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

$userId = (int) ($_SESSION['user_id'] ?? 0);

// --------------------------------------------------
// HANDLE ACTIVITY COMPLETION SUBMISSION
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['task'] ?? '') === 'complete') {

    $activityId = (int) ($_POST['activity_id'] ?? 0);
    $completionContent = trim($_POST['completion_content'] ?? '');

    $imagePath = null;
    $uploadError = false;

    // Validate activity ID
    if ($activityId <= 0 || $userId <= 0) {
        $uploadError = true;
    }

    // Optional proof image upload
    if (
        !$uploadError && isset($_FILES['proof_image']) &&
        $_FILES['proof_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['proof_image'];

        // Maximum file size: 5MB
        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            $file['size'] > 5 * 1024 * 1024
        ) {

            $uploadError = true;
        } else {

            // Check actual image MIME type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {

                $uploadError = true;
            } else {

                // Upload directory
                $uploadDir = __DIR__ . '/../../../public/uploads/activity_completions/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

                if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {

                    $imagePath = 'uploads/activity_completions/' . $fileName;
                } else {

                    $uploadError = true;
                }
            }
        }
    }

    if ($uploadError) {

        $_SESSION['activity_msg'] = 'Invalid activity or proof image. Maximum image size is 5MB. Use JPG, PNG or WEBP.';
        $_SESSION['activity_msg_kind'] = 'bad';
    } else {

        // Update only the current member's existing activity record
        // Pending and Completed records cannot be submitted again.
        $completeQuery = "
            UPDATE activity_completion
            SET content = ?,
                image_path = COALESCE(?, image_path),
                date_completed = NOW(),
                status = 'Pending'
            WHERE user_id = ?
              AND activity_id = ?
              AND (
                    status IS NULL
                    OR status NOT IN ('Pending', 'Completed')
              )
        ";

        $stmt = mysqli_prepare($conn, $completeQuery);

        mysqli_stmt_bind_param(
            $stmt,
            "ssii",
            $completionContent,
            $imagePath,
            $userId,
            $activityId
        );

        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {

            $_SESSION['activity_msg'] = 'Your activity completion has been submitted for approval!';
            $_SESSION['activity_msg_kind'] = 'ok';
        } else {

            $_SESSION['activity_msg'] = 'Unable to submit. You may have already submitted this activity.';
            $_SESSION['activity_msg_kind'] = 'bad';
        }

        mysqli_stmt_close($stmt);
    }

    header("Location: /RWDD2507/public/?page=myactivitiesjoined");
    exit;
}


// --------------------------------------------------
// RETRIEVE MEMBER ACTIVITIES
// --------------------------------------------------

$query = "
    SELECT
        a.*,
        ac.content AS proof_content,
        ac.image_path,
        ac.date_joined,
        ac.date_completed,
        ac.status AS completion_status,

        (SELECT COUNT(*)
         FROM activity_completion c
         WHERE c.activity_id = a.activity_id) AS joined

    FROM activity_completion ac

    JOIN activities a
        ON a.activity_id = ac.activity_id

    WHERE ac.user_id = ?

    ORDER BY a.start_date DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$activityRows = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_stmt_close($stmt);


// --------------------------------------------------
// DETERMINE ACTIVITY STATUS
// --------------------------------------------------

$now = new DateTimeImmutable();

$totalActivities = count($activityRows);
$completedCount = 0;
$joinedCount = 0;
$missedCount = 0;

// Activity icons
$iconList = [
    'fa-seedling',
    'fa-leaf',
    'fa-recycle',
    'fa-bicycle'
];

foreach ($activityRows as &$row) {

    $completionStatus = strtolower($row['completion_status'] ?? '');

    $endDate = new DateTimeImmutable($row['end_date']);
    $endDate = $endDate->setTime(23, 59, 59);

    // Determine member's activity status
    if ($completionStatus === 'complete') {

        $row['my_status'] = 'Completed';
        $row['status_class'] = 'is-completed';
        $row['filter_status'] = 'completed';

        $completedCount++;
    } elseif ($completionStatus === 'pending') {

        $row['my_status'] = 'Pending';
        $row['status_class'] = 'is-pending';
        $row['filter_status'] = 'joined';

        $joinedCount++;
    } elseif ($endDate < $now) {

        $row['my_status'] = 'Missed';
        $row['status_class'] = 'is-missed';
        $row['filter_status'] = 'missed';

        $missedCount++;
    } else {

        $row['my_status'] = 'Joined';
        $row['status_class'] = 'is-joined';
        $row['filter_status'] = 'joined';

        $joinedCount++;
    }

    // Format activity dates
    $starts = new DateTimeImmutable($row['start_date']);
    $ends = new DateTimeImmutable($row['end_date']);

    $row['formatted_date'] = $starts->format('j M Y') === $ends->format('j M Y')
        ? $starts->format('j M Y')
        : $starts->format('j M Y') . ' - ' . $ends->format('j M Y');
}

unset($row);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Activities Joined</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/activities.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myactivitiesjoined.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myactivitiesjoined.js" defer></script>
</head>

<body>

    <!-- Header -->
    <?php include __DIR__ . '/../../layouts/user-header.php'; ?>

    <!-- Main Layout + Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php include __DIR__ . '/../../layouts/sidebar.php'; ?>

        <!-- Main Body -->
        <main class="page-main">

            <!-- Heading -->
            <div class="activities-head">

                <div>
                    <h2>My Activities</h2>
                    <p class="page-sub">Home &rsaquo; My Activities</p>
                </div>

            </div>


            <!-- Flash Message -->
            <?php if (isset($_SESSION['activity_msg'])): ?>

                <div class="activity-flash <?= ($_SESSION['activity_msg_kind'] ?? 'ok') === 'bad' ? 'is-bad' : 'is-ok' ?>">

                    <i class="fa-solid <?= ($_SESSION['activity_msg_kind'] ?? 'ok') === 'bad'
                                            ? 'fa-circle-exclamation'
                                            : 'fa-circle-check' ?>"></i>

                    <?= htmlspecialchars($_SESSION['activity_msg']) ?>

                </div>

                <?php unset($_SESSION['activity_msg'], $_SESSION['activity_msg_kind']); ?>

            <?php endif; ?>


            <!-- Green Introduction Strip -->
            <section class="activity-strip">

                <div class="strip-text">

                    <span class="strip-tag">Your journey</span>

                    <h3>Keep making a difference!</h3>

                    <p>
                        Track your joined activities, check your progress
                        and see how many points you've earned.
                    </p>

                </div>


                <div class="strip-stats">

                    <div class="strip-stat">
                        <strong><?= $totalActivities ?></strong>
                        <span>Total joined</span>
                    </div>

                    <div class="strip-stat">
                        <strong><?= $completedCount ?></strong>
                        <span>Completed</span>
                    </div>

                    <div class="strip-stat">
                        <strong><?= $joinedCount ?></strong>
                        <span>In progress</span>
                    </div>

                    <div class="strip-stat">
                        <strong><?= $missedCount ?></strong>
                        <span>Missed</span>
                    </div>

                </div>

            </section>


            <!-- Search, Status Filter and Sort -->
            <div class="filter-row">

                <div class="filter-search">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        id="activitySearch"
                        placeholder="Search my activities..">

                </div>


                <select id="activityStatus" aria-label="Filter by status">

                    <option value="all">All activities</option>
                    <option value="completed">Completed</option>
                    <option value="joined">Joined</option>
                    <option value="missed">Missed</option>

                </select>


                <select id="activitySort" aria-label="Sort by">

                    <option value="latest">Sort by : Latest</option>
                    <option value="soonest">Sort by : Soonest</option>
                    <option value="points">Sort by : Most points</option>
                    <option value="name">Sort by : Name</option>

                </select>

            </div>


            <!-- Activity List -->
            <div class="activity-list" id="activityList">

                <?php foreach ($activityRows as $index => $row): ?>

                    <article class="activity-card"

                        data-title="<?= htmlspecialchars(strtolower($row['title']), ENT_QUOTES) ?>"

                        data-text="<?= htmlspecialchars(strtolower($row['content']), ENT_QUOTES) ?>"

                        data-points="<?= (int) $row['points'] ?>"

                        data-start="<?= htmlspecialchars($row['start_date'], ENT_QUOTES) ?>"

                        data-end="<?= htmlspecialchars($row['end_date'], ENT_QUOTES) ?>"

                        data-status="<?= $row['filter_status'] ?>">


                        <!-- Activity Icon -->
                        <div class="activity-icon">

                            <i class="fa-solid <?= $iconList[$index % 4] ?>"></i>

                        </div>


                        <!-- Activity Information -->
                        <div class="activity-body">

                            <div class="activity-top">

                                <h3><?= htmlspecialchars($row['title']) ?></h3>

                                <span class="state <?= $row['status_class'] ?>">
                                    <?= $row['my_status'] ?>
                                </span>

                            </div>


                            <p class="activity-desc">
                                <?= htmlspecialchars($row['content']) ?>
                            </p>


                            <ul class="activity-meta">

                                <li>
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= htmlspecialchars($row['formatted_date']) ?>
                                </li>

                                <li>
                                    <i class="fa-solid fa-star"></i>
                                    <?= (int) $row['points'] ?> points
                                </li>

                                <li>
                                    <i class="fa-solid fa-user-group"></i>
                                    <?= (int) $row['joined'] ?> joined
                                </li>

                            </ul>

                        </div>


                        <!-- Activity Actions -->
                        <div class="activity-actions">


                            <!-- Details Button -->
                            <button type="button"
                                class="btn btn-ghost btn-sm js-details"

                                data-title="<?= htmlspecialchars($row['title'], ENT_QUOTES) ?>"

                                data-content="<?= htmlspecialchars($row['content'], ENT_QUOTES) ?>"

                                data-when="<?= htmlspecialchars($row['formatted_date'], ENT_QUOTES) ?>"

                                data-points="<?= (int) $row['points'] ?>"

                                data-joined="<?= (int) $row['joined'] ?>"

                                data-state="<?= htmlspecialchars($row['my_status'], ENT_QUOTES) ?>">

                                Details

                            </button>


                            <!-- Complete Activity Button -->
                            <?php if (!in_array(
                                strtolower($row['completion_status'] ?? ''),
                                ['pending', 'complete'],
                                true
                            )): ?>

                                <button type="button"
                                    class="btn btn-primary btn-sm js-complete"

                                    data-id="<?= (int) $row['activity_id'] ?>"

                                    data-title="<?= htmlspecialchars($row['title'], ENT_QUOTES) ?>">

                                    <i class="fa-solid fa-check"></i>
                                    Complete

                                </button>

                            <?php endif; ?>


                        </div>

                    </article>

                <?php endforeach; ?>

            </div>


            <!-- Empty Message -->
            <p class="activity-empty" id="activityEmpty"
                <?= $totalActivities > 0 ? 'hidden' : '' ?>>

                <i class="fa-regular fa-folder-open"></i>

                <?= $totalActivities > 0
                    ? 'No activities match your search.'
                    : "You haven't joined any activities yet." ?>

            </p>

        </main>

    </div>


    <!-- Footer -->
    <?php include __DIR__ . '/../../layouts/footer.php'; ?>


    <!-- Details Popup -->
    <div class="modal-overlay" id="detailsModal">

        <div class="modal activity-detail">

            <button type="button" class="modal-close" id="closeDetails">
                &times;
            </button>

            <span class="detail-tag" id="detailState"></span>

            <h3 id="detailTitle"></h3>

            <p class="detail-content" id="detailContent"></p>

            <ul class="detail-meta">

                <li>
                    <i class="fa-regular fa-calendar"></i>
                    <span id="detailWhen"></span>
                </li>

                <li>
                    <i class="fa-solid fa-star"></i>
                    <span id="detailPoints"></span> points
                </li>

                <li>
                    <i class="fa-solid fa-user-group"></i>
                    <span id="detailJoined"></span> joined
                </li>

            </ul>

        </div>

    </div>


    <!-- Complete Activity Popup -->
    <div class="modal-overlay" id="completeModal">

        <div class="modal activity-create">

            <button type="button" class="modal-close" id="closeComplete">
                &times;
            </button>

            <span class="detail-tag">Activity submission</span>

            <h3>Complete Activity</h3>

            <p class="create-hint">
                Submit your activity completion for review.
                You may optionally provide a message and proof image.
            </p>


            <form method="POST"
                action="/RWDD2507/public/?page=myactivitiesjoined"
                enctype="multipart/form-data"
                class="create-form">

                <input type="hidden" name="task" value="complete">

                <input type="hidden"
                    name="activity_id"
                    id="completeActivityId">


                <label for="completeActivityTitle">Activity</label>

                <input type="text"
                    id="completeActivityTitle"
                    readonly>


                <label for="completionContent">
                    Completion Message (Optional)
                </label>

                <textarea
                    name="completion_content"
                    id="completionContent"
                    rows="4"
                    placeholder="Describe what you did during this activity..."></textarea>


                <label for="proofImage">
                    Proof Image (Optional)
                </label>

                <input type="file"
                    name="proof_image"
                    id="proofImage"
                    accept="image/jpeg,image/png,image/webp">


                <p class="create-hint">
                    Maximum image size: 5MB.
                    Supported formats: JPG, PNG and WEBP.
                </p>


                <button type="submit" class="btn btn-primary btn-full">

                    <i class="fa-solid fa-paper-plane"></i>
                    Submit Completion

                </button>

            </form>

        </div>

    </div>


</body>

</html>