<?php
include __DIR__ . '/../../config/conn.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// moderators check posts, they do not create them
if ($userRole !== 'member' && $userRole !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$error = '';
$caption = '';

// the form sends the photo and the caption
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $caption = trim($_POST['content'] ?? '');
    $upload = $_FILES['post_image'] ?? null;

    if (!$upload || $upload['name'] === '' || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Choose a photo for your post.';
    } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
        $error = 'The photo did not upload. Please try again.';
    } elseif ($upload['size'] > 2 * 1024 * 1024) {
        $error = 'The photo must be 2MB or smaller.';
    } else {
        // jpeg and png only
        $info = @getimagesize($upload['tmp_name']);
        $mime = $info['mime'] ?? '';
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

        if (!isset($types[$mime])) {
            $error = 'Only JPEG or PNG photos are allowed.';
        } elseif (strlen($caption) > 255) {
            $error = 'Your caption is too long, keep it under 255 characters.';
        } else {
            $fileName = uniqid('post_') . '.' . $types[$mime];
            $folder = __DIR__ . '/../../../public/uploads/posts/';

            // make the folder if it isnt there yet
            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }

            if (move_uploaded_file($upload['tmp_name'], $folder . $fileName)) {
                $insert = mysqli_prepare($conn,
                    "INSERT INTO posts (user_id, image_path, content, date_created, status)
                     VALUES (?, ?, ?, NOW(), 'Pending')");
                mysqli_stmt_bind_param($insert, "iss", $userId, $fileName, $caption);

                if (mysqli_stmt_execute($insert)) {
                    mysqli_stmt_close($insert);
                    header('Location: /RWDD2507/public/?page=myposts&created=1');
                    exit;
                }

                mysqli_stmt_close($insert);
                $error = 'Your post could not be saved. Please try again.';
            } else {
                $error = 'The photo could not be saved on the server.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/createpost.css">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="createpost-page">

            <div class="createpost-head">

                <div>
                    <h1>Create Post</h1>
                    <p class="createpost-sub">Share a photo with the community. A moderator checks it first.</p>
                </div>

                <a href="/RWDD2507/public/?page=myposts" class="createpost-back">Back to my posts</a>

            </div>

            <?php if ($error !== ''): ?>
                <p class="createpost-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div class="createpost-layout">

                <!-- Form -->
                <form class="createpost-form" method="POST"
                    action="/RWDD2507/public/?page=createpost"
                    enctype="multipart/form-data">

                    <label class="createpost-label" for="post_image">Photo (JPEG or PNG, up to 2MB)</label>
                    <input type="file" name="post_image" id="post_image"
                        accept="image/jpeg,image/png" required>

                    <label class="createpost-label" for="content">Caption</label>
                    <textarea name="content" id="content" rows="6" maxlength="255"
                        placeholder="Say something about your photo..."><?= htmlspecialchars($caption) ?></textarea>

                    <p class="createpost-hint">The caption is optional. A moderator checks your photo before it shows for everyone.</p>

                    <button type="submit" class="createpost-save">Send for approval</button>

                </form>

            </div>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
