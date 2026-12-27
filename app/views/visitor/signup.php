<?php
// alr logged in? skip the signup page
if (isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// err msg + what they typed last time, both set by actions/signup.php and only used once
$err = $_SESSION['signup_error'] ?? '';
unset($_SESSION['signup_error']);

$prev = $_SESSION['signup_old'] ?? [];
unset($_SESSION['signup_old']);

// tiny helper so i dont have to type htmlspecialchars() on every input
$keep = function (string $key) use ($prev): string {
    return htmlspecialchars($prev[$key] ?? '', ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/visitor-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/signup.css">
</head>

<body>

    <!--Header-->
    <?php
    include __DIR__ . '/../../layouts/visitor-header.php';
    ?>

    <!--Main Body-->
    <main class="signup-page">

        <!--soft glow blobs, they sit behind the card-->
        <span class="signup-glow signup-glow-one" aria-hidden="true"></span>
        <span class="signup-glow signup-glow-two" aria-hidden="true"></span>

        <div class="signup-stage">

            <!--1 floating white card. no more left picture box-->
            <div class="signup-card">

                <span class="signup-medallion" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 4 13C4 8 8 4 20 4c0 12-4 16-9 16Z" />
                        <path d="M4 20c3-4 6-6 11-8" />
                    </svg>
                </span>

                <div class="signup-card-top">
                    <span class="signup-tag">New member</span>
                    <ol class="signup-progress" aria-hidden="true">
                        <li class="is-on"><span>1</span>Details</li>
                        <li class="is-on"><span>2</span>Security</li>
                        <li><span>3</span>Ready</li>
                    </ol>
                </div>

                <h1>Create your account</h1>
                <p class="signup-lead">A minute now, and every green action you take will start counting.</p>

                <?php if ($err !== ''): ?>
                    <p class="signup-error" role="alert"><?= htmlspecialchars($err) ?></p>
                <?php endif; ?>

                <form class="signup-form" action="/RWDD2507/public/?page=signupprocess" method="post">

                    <section class="signup-section">
                        <h2 class="signup-section-title">Your details</h2>

                        <div class="signup-grid">

                            <div class="signup-field signup-field-full">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" maxlength="64" placeholder="Your full name"
                                    value="<?= $keep('full_name') ?>" autocomplete="name" required autofocus>
                            </div>

                            <div class="signup-field">
                                <label for="username">Username</label>
                                <input type="text" id="username" name="username" maxlength="32" placeholder="3 to 32 characters"
                                    value="<?= $keep('username') ?>" autocomplete="username" required>
                            </div>

                            <div class="signup-field">
                                <label for="mob_num">Mobile Number <span class="signup-optional">optional</span></label>
                                <input type="tel" id="mob_num" name="mob_num" maxlength="16" placeholder="e.g. 91234567"
                                    value="<?= $keep('mob_num') ?>" autocomplete="tel">
                            </div>

                            <div class="signup-field signup-field-full">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" maxlength="32" placeholder="you@example.com"
                                    value="<?= $keep('email') ?>" autocomplete="email" required>
                            </div>

                        </div>
                    </section>

                    <section class="signup-section">
                        <h2 class="signup-section-title">Secure your account</h2>

                        <div class="signup-grid">

                            <div class="signup-field">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" minlength="6" maxlength="32"
                                    pattern="[^\s]{6,32}" title="6-32 characters, with no spaces"
                                    placeholder="At least 6 characters" autocomplete="new-password" required>
                            </div>

                            <div class="signup-field">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" minlength="6" maxlength="32"
                                    pattern="[^\s]{6,32}" title="6-32 characters, with no spaces"
                                    placeholder="Repeat your password" autocomplete="new-password" required>
                            </div>

                        </div>

                        <p class="signup-hint">6-32 characters. No spaces or blank characters.</p>
                    </section>

                    <button type="submit" class="signup-submit">
                        Create account <span class="signup-submit-arrow" aria-hidden="true">&rarr;</span>
                    </button>

                </form>

                <p class="signup-switch">Already a member? <a href="/RWDD2507/public/?page=login">Login</a></p>

            </div>

            <ul class="signup-notes">
                <li>Track your green points</li>
                <li>Join partner activities</li>
                <li>Claim rewards</li>
            </ul>

        </div>

    </main>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>