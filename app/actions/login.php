<?php
    require_once __DIR__ . '/../config/conn.php';
    require_once __DIR__ . '/loginstreak.php';

    // only take real form posts. typing the url in directly just bounces u back
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /RWDD2507/public/?page=login');
        exit;
    }

    $login = trim($_POST['username'] ?? '');   // this can be the username OR the email
    $pw    = $_POST['password'] ?? '';

    function bail($msg) {
        $_SESSION['login_error'] = $msg;
        header('Location: /RWDD2507/public/?page=login');
        exit;
    }

    if ($login === '' || $pw === '') {
        bail('Enter your username or email and your password.');
    }

    // pull the user out of mysql, either column can match
    $q = mysqli_prepare($conn,
        "SELECT user_id, username, password, full_name, user_role, status
         FROM users WHERE username = ? OR email = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "ss", $login, $login);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);

    // works with hashed pw + the plain text test data we have rn.
    // once everyone switches to password_hash() the hash_equals part can go.
    $ok = $row && (
        password_verify($pw, $row['password']) ||
        hash_equals($row['password'], $pw)
    );

    if (!$ok) {
        bail('Username/email or password is incorrect.');
    }

    if ($row['status'] !== 'Active') {
        bail('This account is not active. Contact an admin.');
    }

    // count today for their streak then send them to the dashboard
    try {
        addLoginDay($conn, $row['user_id']);
    } catch (mysqli_sql_exception $e) {
        // if the streak fails the login still has to go through
        error_log('Login streak failed: ' . $e->getMessage());
    }

    // all good, new session id then remember who's logged in
    session_regenerate_id(true);
    $_SESSION['user_id']   = $row['user_id'];
    $_SESSION['username']  = $row['username'];
    $_SESSION['full_name'] = $row['full_name'];
    $_SESSION['user_role'] = $row['user_role'];

    header('Location: /RWDD2507/public/?page=dashboard');
    exit;