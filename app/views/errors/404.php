<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Page Not Found</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/404.css">
</head>

<body>

    <?php
    include __DIR__ . '/../../layouts/visitor-header.php';
    ?>

    <main class="error-page">

        <div class="error-card">

            <div class="error-icon">!</div>

            <h1>404</h1>

            <h2>Page Not Found</h2>

            <p>
                Sorry, we couldn't find the page you're looking for.
                It may have been moved or no longer exists.
            </p>

            <a href="/RWDD2507/public/index.php" class="home-button">
                Back to Home
            </a>

        </div>

    </main>

    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>