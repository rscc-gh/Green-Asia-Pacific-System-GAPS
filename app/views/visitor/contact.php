<?php

$loggedIn = isset($_SESSION['user_id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">

    <?php if ($loggedIn): ?>
        <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
        <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">
        <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>
    <?php else: ?>
        <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/visitor-header.css') ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/contact.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

</head>

<body>

    <!-- Header -->
    <?php
    if ($loggedIn) {
        include __DIR__ . '/../../layouts/user-header.php';
    } else {
        include __DIR__ . '/../../layouts/visitor-header.php';
    }
    ?>

    <!-- Main Layout + Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        if ($loggedIn) {
            include __DIR__ . '/../../layouts/sidebar.php';
        }
        ?>

        <!-- Main Body -->

        <main class="contact-page">

            <!-- Page Heading -->
            <div class="contact-heading">
                <h1>Contact Us</h1>
                <p>Have questions or need assistance? We'd love to hear from you.</p>
            </div>

            <!-- Contact Information + Map -->
            <section class="contact-container">

                <!-- Contact Details -->
                <div class="contact-card">

                    <h2>Get in Touch</h2>
                    <p class="contact-intro">
                        Feel free to reach out to us through any of the following channels.
                    </p>

                    <div class="contact-detail">
                        <div class="contact-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <h3>Our Location</h3>
                            <p>APU Bukit Jalil</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <div class="contact-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <h3>Email Address</h3>
                            <p>gaps@apumail.com</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <div class="contact-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <h3>Phone Number</h3>
                            <p>+60 12-345 6789</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <div class="contact-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div>
                            <h3>Operating Hours</h3>
                            <p>Monday - Friday</p>
                            <p>8:00 AM - 5:00 PM</p>
                        </div>
                    </div>

                </div>

                <!-- Google Maps -->
                <div class="contact-map">
                    <iframe
                        src="https://maps.google.com/maps?width=600&amp;height=400&amp;hl=en&amp;q=APU&amp;t=&amp;z=15&amp;ie=UTF8&amp;iwloc=B&amp;output=embed"
                        width="100%"
                        height="100%"
                        style="border:0;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>

            </section>

            <!-- Contact Form -->
            <section class="contact-form-section">

                <div class="contact-form-heading">
                    <h2>Send Us a Message</h2>
                    <p>Fill in the form below and we'll get back to you as soon as possible.</p>
                </div>

                <form class="contact-form" action="#" method="POST">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name"
                                placeholder="Enter your name" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email"
                                placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject"
                            placeholder="What is your enquiry about?" required>
                    </div>

                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="5"
                            placeholder="Write your message here..." required></textarea>
                    </div>

                    <button type="submit" class="contact-submit">
                        Send Message
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>

                </form>

            </section>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>