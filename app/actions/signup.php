<?php
    // handles the signup form + creating the account
    require_once __DIR__ . '/../config/conn.php';
    require_once __DIR__ . '/loginstreak.php';

    // only real form posts pls, else back to the form
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /RWDD2507/public/?page=signup');
        exit;
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $uname    = trim($_POST['username'] ?? '');
    $phone    = trim($_POST['mob_num'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pw       = $_POST['password'] ?? '';
    $pw2      = $_POST['confirm_password'] ?? '';

    function bail($msg, array $prev) {
        $_SESSION['signup_error'] = $msg;
        $_SESSION['signup_old']   = $prev;
        header('Location: /RWDD2507/public/?page=signup');
        exit;
    }

    // keep what they typed so the form isnt wiped every time something's wrong
    $prev = [
        'full_name' => $fullName,
        'username'  => $uname,
        'mob_num'   => $phone,
        'email'     => $email,
    ];

    if ($fullName === '' || $uname === '' || $email === '' || $pw === '' || $pw2 === '') {
        bail('Please fill in every required field.', $prev);
    }

    // users table is pretty small, so check the real column sizes here too
    if (strlen($fullName) > 64) {
        bail('Full name cannot be longer than 64 characters.', $prev);
    }

    if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $uname)) {
        bail('Username must be 3-32 characters, using letters, numbers or underscore only.', $prev);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 32) {
        bail('Enter a valid email address (32 characters max).', $prev);
    }

    if ($phone !== '' && !preg_match('/^[0-9]{8,16}$/', $phone)) {
        bail('Mobile number must be 8-16 digits.', $prev);
    }

    if (strlen($pw) < 6 || strlen($pw) > 32) {
        bail('Password must be 6-32 characters.', $prev);
    }

    // 6 spaces is not a password lol. also blocks spaces inside the pw
    // \p{Z} catches the weird unicode / no-break spaces too
    if (preg_match('/[\s\p{Z}]/u', $pw)) {
        bail('Password cannot contain spaces or blank characters.', $prev);
    }

    if ($pw !== $pw2) {
        bail('Password and confirm password do not match.', $prev);
    }

    // username and email both need to be unused
    $q = mysqli_prepare($conn,
        "SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "ss", $uname, $email);
    mysqli_stmt_execute($q);
    $dupe = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);

    if ($dupe) {
        bail('That username or email is already registered.', $prev);
    }

    // whoever signs up is a normal member and can start straight away
    $role    = 'member';
    $status  = 'Active';
    $phoneDb = ($phone === '') ? null : $phone;   // empty phone should be NULL not ""

    // NOTE: users.password is varchar(32), so a password_hash() value wont fit yet.
    // kept as plain text like the rest of the test data until someone widens the column.
    $q = mysqli_prepare($conn,
        "INSERT INTO users (username, password, full_name, email, mob_num, user_role, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($q, "sssssss", $uname, $pw, $fullName, $email, $phoneDb, $role, $status);

    if (!mysqli_stmt_execute($q)) {
        mysqli_stmt_close($q);
        bail('Could not create the account. Please try again.', $prev);
    }

    $newId = mysqli_insert_id($conn);
    mysqli_stmt_close($q);

    // they get logged in right away so today is already day 1 for them
    try {
        createLoginStreak($conn, $newId, true);
    } catch (mysqli_sql_exception $e) {
        // account is already saved so dont block signup if the streak fails
        error_log('Login streak failed: ' . $e->getMessage());
    }

    // log them in right away with a fresh session
    session_regenerate_id(true);
    $_SESSION['user_id']   = $newId;
    $_SESSION['username']  = $uname;
    $_SESSION['full_name'] = $fullName;
    $_SESSION['user_role'] = $role;

    header('Location: /RWDD2507/public/?page=dashboard');
    exit;