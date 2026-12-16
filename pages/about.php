
<?php
session_start();

// Check the user's login status and role.
$allowedRoles = ['admin', 'mentor', 'member'];

$userRole = $_SESSION['role'] ?? '';

$isLoggedIn = isset($_SESSION['user_id'])
    && in_array($userRole, $allowedRoles, true);

$dashboardLink = '../members/dashboard.php';

if ($isLoggedIn) {
    if ($userRole === 'admin') {
        $dashboardLink = '../admin/dashboard.php';
    } elseif ($userRole === 'mentor') {
        $dashboardLink = '../mentor/dashboard.php';
    }
}

$joinLink = $isLoggedIn ? $dashboardLink : '../register.php';
$joinText = $isLoggedIn ? 'Go to Dashboard' : 'Join Our Community';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>About Us | Foundation Raiser</title>

    <meta name="description"
          content="Discover the heart, mission and vision of Foundation Raiser, a Christian youth community.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .about-content-image {
            width: 100%;
            height: 380px;
            object-fit: cover;
            border-radius: 16px;
            display: block;
        }

        .community-image {
            width: 100%;
            max-height: 380px;
            object-fit: cover;
            border-radius: 16px;
            display: block;
        }

        @media (max-width: 767px) {
            .about-content-image {
                height: 270px;
            }
        }
    </style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg site-navbar sticky-top">
    <div class="container">

        <a class="navbar-brand brand-name d-flex align-items-center gap-2"
           href="../index.php">

            <img src="../assets/images/logo.png"
                 alt="Foundation Raiser logo"
                 style="width: 58px; height: 58px; object-fit: contain;">

            <span>Foundation <span class="brand-light">Raiser</span></span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <li class="nav-item">
                    <a class="nav-link" href="../index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="about.php">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="programs.php">Programs</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="mentorship.php">Mentorship</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="resource-library.php">Resources</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="daily-reflections.php">
                        Daily Reflection
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2"
                           href="<?php echo htmlspecialchars($dashboardLink, ENT_QUOTES, 'UTF-8'); ?>">
                            My Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link" href="../login.php">Login</a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2" href="../register.php">
                            Join Us
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- PAGE HERO -->
<header class="inner-page-hero about-hero">
    <div class="container">

        <span class="eyebrow">GET TO KNOW US</span>

        <h1>
            Our story.<br>
            <span>Our heart. Our purpose.</span>
        </h1>

        <p>
            A community built on faith, meaningful relationships,
            personal growth and the discovery of purpose.
        </p>

        <div class="page-hero-note">
            FAITH. FRIENDSHIP. GROWTH. PURPOSE.
        </div>

    </div>
</header>


<!-- WHO WE ARE -->
<section class="section-padding about-introduction">
    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-7">

                <span class="section-tag">WHO WE ARE</span>

                <h2 class="section-heading">
                    Every young person deserves
                    <span>a place to grow.</span>
                </h2>

                <p class="section-text">
                    Foundation Raiser is a Christian youth community
                    committed to helping young people build strong
                    foundations for life through faith, friendship,
                    learning, mentorship and personal development.
                </p>

                <p class="section-text mt-3">
                    We believe that young people need more than
                    information. They need encouragement, positive
                    relationships, guidance and a safe environment
                    where they can discover their potential.
                </p>

            </div>

            <div class="col-lg-5">

                <img
                    src="../assets/images/faith-growth.JPEG"
                    alt="Faith, learning and personal growth"
                    class="about-content-image"
                >

                <div class="about-highlight-card mt-4">

                    <span class="highlight-symbol">✦</span>

                    <span class="section-tag">A PLACE TO BELONG</span>

                    <h3>You belong here.</h3>

                    <p>
                        Your life has meaning. Your voice matters.
                        Your journey matters. You do not have to
                        figure everything out alone.
                    </p>

                    <p class="mb-0">
                        There is room for you to learn, grow and become.
                    </p>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- MISSION AND VISION -->
<section class="about-purpose-section section-padding">
    <div class="container">

        <div class="text-center section-heading-wrap">

            <span class="section-tag">OUR DIRECTION</span>

            <h2 class="section-heading">
                What drives <span>our work.</span>
            </h2>

        </div>

        <div class="row g-4 mt-3">

            <div class="col-md-6">

                <div class="purpose-card">

                    <span class="purpose-number">01</span>

                    <span class="section-tag">OUR MISSION</span>

                    <h3>Why we exist.</h3>

                    <p>
                        Helping young people discover purpose and
                        become all they were created to be.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="purpose-card vision-purpose-card">

                    <span class="purpose-number">02</span>

                    <span class="section-tag">OUR VISION</span>

                    <h3>Where we are going.</h3>

                    <p>
                        To build a global community of young people
                        who find hope, belonging and the support
                        they need to grow into purposeful lives.
                    </p>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- BIBLICAL FOUNDATION -->
<section class="biblical-foundation-section section-padding">
    <div class="container">

        <div class="row justify-content-center text-center">

            <div class="col-lg-9">

                <span class="section-tag">OUR FOUNDATION</span>

                <h2 class="section-heading">
                    Rooted in <span>God's Word.</span>
                </h2>

                <p class="section-text">
                    Our inspiration comes from the story of David
                    and the people who gathered around him in the
                    cave of Adullam. What began as a gathering of
                    people in need became a story of growth,
                    transformation and purpose.
                </p>

                <p class="section-text mt-3">
                    Through 1 Samuel 22:1–2 and 2 Samuel 23,
                    we are reminded that people can grow, develop
                    and become instruments of meaningful change.
                </p>

                <div class="scripture-reference">
                    <span>OUR INSPIRATION</span>
                    <h3>1 Samuel 22:1–2</h3>
                    <p>From a place of gathering to a journey of becoming.</p>
                </div>

            </div>

        </div>
    </div>
</section>


<!-- OUR COMMUNITY -->
<section class="community-section section-padding">
    <div class="container">

        <div class="row justify-content-center text-center">

            <div class="col-lg-9">

                <span class="section-tag">OUR COMMUNITY</span>

                <h2 class="section-heading">
                    Growing together, <span>with purpose.</span>
                </h2>

                <p class="section-text">
                    We serve young people aged 13–19, creating
                    opportunities for them to develop their faith,
                    build healthy friendships, strengthen their
                    character and discover their gifts.
                </p>

                <img
                    src="../assets/images/community.JPEG"
                    alt="A community built on connection and growth"
                    class="community-image my-4"
                >

                <div class="community-age">
                    <span>13–19</span>
                    <small>YEARS OF AGE</small>
                </div>

            </div>

        </div>
    </div>
</section>


<!-- CALL TO ACTION -->
<section class="join-section section-padding">
    <div class="container text-center">

        <span class="section-tag light-tag">YOU HAVE A PLACE HERE</span>

        <h2>There is a place for you here.</h2>

        <p>
            Be part of a community where faith, friendship,
            growth and purpose matter.
        </p>

        <a href="<?php echo htmlspecialchars($joinLink, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-light btn-lg">
            <?php echo htmlspecialchars($joinText, ENT_QUOTES, 'UTF-8'); ?>
        </a>

    </div>
</section>


<!-- FOOTER -->
<footer class="site-footer">
    <div class="container">

        <div class="row g-4">

            <div class="col-lg-5">

                <a href="../index.php"
                   class="footer-brand d-flex align-items-center gap-2">

                    <img src="../assets/images/logo.png"
                         alt="Foundation Raiser logo"
                         class="footer-logo">

                    <span>Foundation Raiser</span>

                </a>

                <p class="footer-description">
                    A Christian youth community creating room
                    for faith, friendship, growth and purpose.
                </p>

            </div>

            <div class="col-6 col-lg-2">

                <h4>Explore</h4>

                <a href="../index.php">Home</a>
                <a href="about.php">About Us</a>
                <a href="programs.php">Programs</a>

            </div>

            <div class="col-6 col-lg-2">

                <h4>Community</h4>

                <a href="mentorship.php">Mentorship</a>
                <a href="resource-library.php">Resources</a>
                <a href="daily-reflections.php">Daily Reflection</a>
                <a href="../register.php">Join Us</a>

            </div>

            <div class="col-lg-3">

                <h4>Your Account</h4>

                <a href="../login.php">Login</a>
                <a href="../mentor-register.php">Apply as a Mentor</a>

            </div>

        </div>

        <div class="footer-bottom">

            <p>
                &copy; <?php echo date('Y'); ?> Foundation Raiser.
                All rights reserved.
            </p>

            <p>Faith. Friendship. Growth. Purpose.</p>

        </div>

    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
