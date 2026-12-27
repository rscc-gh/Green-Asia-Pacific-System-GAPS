<?php
/*
create reward form, sent by the popup on the My Rewards Created page

admin    -> status Active, the reward shows on the Rewards page right away
business -> status Pending, a moderator checks it on the Pending Rewards page
only admins and business partners can create rewards, the check runs again
here because the button in the page can be bypassed
*/

require_once __DIR__ . '/../config/conn.php';

// puts a message in the session then goes back to my rewards created
function backToMyRewards($text, $kind = 'ok')
{
    $_SESSION['reward_msg'] = $text;
    $_SESSION['reward_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=myrewardscreated');
    exit;
}

// only works from the form, typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=myrewardscreated');
    exit;
}

$myId = (int) ($_SESSION['user_id'] ?? 0);
$role = $_SESSION['user_role'] ?? '';

if ($myId <= 0) {
    backToMyRewards('Log in first before using this page.', 'bad');
}

if ($role !== 'admin' && $role !== 'business') {
    backToMyRewards('You are not allowed to create rewards.', 'bad');
}

// the values typed in the popup
$title     = trim($_POST['title'] ?? '');
$discount  = (int) ($_POST['discount'] ?? 0);
$rebate    = (int) ($_POST['rebate'] ?? 0);
$pointCost = (int) ($_POST['point_cost'] ?? 0);
$quantity  = (int) ($_POST['quantity'] ?? 0);
$terms     = trim($_POST['terms'] ?? '');
$expiry    = trim($_POST['expiry_date'] ?? '');

if ($title === '') {
    backToMyRewards('Title cannot be empty.', 'bad');
}
if (mb_strlen($title) > 32) {
    backToMyRewards('Title can only be 32 characters.', 'bad');
}
if ($discount < 0 || $discount > 100) {
    backToMyRewards('Discount must be between 0 and 100.', 'bad');
}
if ($rebate < 0 || $rebate > 9999) {
    backToMyRewards('Rebate must be between 0 and 9999.', 'bad');
}
if ($pointCost < 1) {
    backToMyRewards('Points cost must be at least 1.', 'bad');
}
if ($quantity < 1) {
    backToMyRewards('Quantity must be at least 1.', 'bad');
}
if (mb_strlen($terms) > 255) {
    backToMyRewards('Terms can only be 255 characters.', 'bad');
}

// an empty expiry date means the reward never expires
$expiryValue = null;

if ($expiry !== '') {
    $parsed = DateTime::createFromFormat('Y-m-d', $expiry);

    if (!$parsed || $parsed->format('Y-m-d') !== $expiry) {
        backToMyRewards('Check the expiry date.', 'bad');
    }
    if ($expiry < date('Y-m-d')) {
        backToMyRewards('The expiry date cannot be in the past.', 'bad');
    }

    $expiryValue = $expiry;
}

// the picture is optional. with no picture the reward uses a default one.
// a chosen picture has the same rules as a community post, plus WebP
// this file sits in app/actions, so two levels up reach the project folder, then public
$folder = __DIR__ . '/../../public/uploads/vouchers/';
$imagePath = 'uploads/vouchers/no_image.svg';
$newFile = null;
$upload = $_FILES['image'] ?? null;

if ($upload && $upload['name'] !== '' && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        backToMyRewards('The picture did not upload. Please try again.', 'bad');
    }
    if ($upload['size'] > 2 * 1024 * 1024) {
        backToMyRewards('The picture must be 2MB or smaller.', 'bad');
    }

    $info = @getimagesize($upload['tmp_name']);
    $mime = $info['mime'] ?? '';
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($types[$mime])) {
        backToMyRewards('Only JPEG, PNG or WebP pictures are allowed.', 'bad');
    }

    $fileName = uniqid('reward_') . '.' . $types[$mime];

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    if (!move_uploaded_file($upload['tmp_name'], $folder . $fileName)) {
        backToMyRewards('The picture could not be saved on the server.', 'bad');
    }

    // the rewards page puts this straight into an <img src>, so the path is
    // relative to the public folder, like the other rewards in the table
    $imagePath = 'uploads/vouchers/' . $fileName;
    $newFile = $folder . $fileName;
}

// admin rewards go live at once, business ones wait for a moderator
$status = ($role === 'admin') ? 'Active' : 'Pending';
$termsValue = ($terms === '') ? null : $terms;

try {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO rewards
            (user_id, title, discount, rebate, terms, expiry_date, image_path, point_cost, quantity, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isiisssiis",
        $myId, $title, $discount, $rebate, $termsValue, $expiryValue, $imagePath, $pointCost, $quantity, $status);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    // the row was not saved, so remove the picture that was just moved in
    if ($newFile !== null) {
        @unlink($newFile);
    }
    error_log('Create reward failed: ' . $e->getMessage());
    backToMyRewards('Something went wrong, try again.', 'bad');
}

if ($status === 'Pending') {
    backToMyRewards('Reward sent in, a moderator will check it before it goes up.');
}

backToMyRewards('Reward created, it is on the Rewards page now.');
