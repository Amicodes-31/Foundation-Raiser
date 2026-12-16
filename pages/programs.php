
<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$dashboardLink = '';

if ($isLoggedIn) {
    $role = $_SESSION['role'] ?? '';

    if ($role === 'admin') {
        $dashboardLink = '../admin/dashboard.php';
    } elseif ($role === 'mentor') {
        $dashboardLink = '../mentor/dashboard.php';
    } elseif ($role === 'member') {
        $dashboardLink = '../members/dashboard.php';
    } else {
        $isLoggedIn = false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Programs | Foundation Raiser</title>

    <meta name="description" content="Explore the faith, mentorship, personal development and leadership programmes offered by Foundation Raiser.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .program-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            border-radius: 14px;
            display: block;
        }

        .faith-growth-image {
            width: 100%;
            max-height: 380px;
            object-fit: cover;
            border-radius: 14px;
            display: block;
        }

        @media (max-width: 767px) {
            .program-image {
                height: 260px;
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
                 style="width:58px; height:58px; object-fit:contain;">

            <span>Foundation Raiser</span>
        </a>

        <button class="navbar-toggler"
                type="button"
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
                    <a class="nav-link" href="about.php">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="programs.php">Programs</a>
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
                        <a class="btn btn-brand ms-lg-2"
                           href="../register.php">
                            Join Us
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<header class="inner-page-hero programs-hero">
    <div class="container">

        <p class="page-hero-note">LEARN. GROW. BECOME.</p>

        <h1>Growing Into All <br>
            <span>You Were Created to Be.</span>
        </h1>

        <p>
            Our programmes create opportunities for young people
            to strengthen their faith, develop their character,
            build meaningful relationships and discover purpose.
        </p>

    </div>
</header>


<!-- INTRODUCTION -->
<section class="program-intro py-5">
    <div class="container py-4">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <p class="program-label">OUR APPROACH</p>

                <h2>Growth That Goes Beyond Information</h2>

                <p>
                    At Foundation Raiser, we believe young people
                    need more than advice. They need encouragement,
                    positive relationships, practical guidance and
                    an environment where they can grow.
                </p>

                <p>
                    Our programmes are designed to support the
                    spiritual, personal and social development
                    of young people aged 13–19.
                </p>
            </div>

            <div class="col-lg-6">

                <img
                    src="../assets/images/programs.JPEG"
                    alt="Foundation Raiser programmes and activities"
                    class="program-image"
                >

                <div class="program-highlight mt-4">
                    <span class="program-symbol">✦</span>

                    <h3>A Place to Belong and Become</h3>

                    <p>
                        Every young person has value, potential
                        and a future worth investing in. We want
                        to help them recognise that and grow
                        with confidence and purpose.
                    </p>
                </div>

            </div>

        </div>
    </div>
</section>


<!-- PROGRAM AREAS -->
<section class="program-areas py-5">
    <div class="container py-4">

        <div class="text-center mb-5">
            <p class="program-label">WHAT WE FOCUS ON</p>
            <h2>Four Areas of Growth</h2>

            <p class="program-section-description">
                Our approach brings together four important
                areas that contribute to meaningful development.
            </p>

            <img
                src="../assets/images/faith-growth.JPEG"
                alt="Faith development and personal growth"
                class="faith-growth-image mt-4"
            >
        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-3">
                <div class="program-card">
                    <span class="program-number">01</span>
                    <h3>Faith Development</h3>

                    <p>
                        Encouraging young people to build a
                        personal relationship with God through
                        Bible study, prayer, Christian teaching
                        and reflection.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="program-card">
                    <span class="program-number">02</span>
                    <h3>Mentorship</h3>

                    <p>
                        Providing guidance and encouragement
                        through carefully selected mentors
                        who can support young people in
                        their journey.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="program-card">
                    <span class="program-number">03</span>
                    <h3>Personal Development</h3>

                    <p>
                        Building confidence, character,
                        communication skills, positive habits
                        and a better understanding of
                        personal strengths.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="program-card">
                    <span class="program-number">04</span>
                    <h3>Purpose and Leadership</h3>

                    <p>
                        Helping young people recognise their
                        gifts, take responsibility and discover
                        meaningful ways to contribute to
                        their communities.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- THREE-MONTH PILOT -->
<section class="pilot-section py-5">
    <div class="container py-4">

        <div class="text-center mb-5">
            <p class="program-label">OUR PROPOSED INITIAL PILOT</p>

            <h2>Three Months of Intentional Growth</h2>

            <p class="program-section-description">
                Our proposed pilot is designed to create a
                supportive and structured mentorship experience.
            </p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="pilot-card">
                    <p class="program-label">MONTH ONE</p>

                    <h3>Faith and Identity</h3>

                    <p>
                        Exploring identity in Christ, self-worth,
                        faith and developing a personal
                        relationship with God.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="pilot-card">
                    <p class="program-label">MONTH TWO</p>

                    <h3>Friendship and Growth</h3>

                    <p>
                        Learning about healthy relationships,
                        positive character, confidence,
                        communication and personal habits.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="pilot-card">
                    <p class="program-label">MONTH THREE</p>

                    <h3>Purpose and Leadership</h3>

                    <p>
                        Recognising personal gifts, exploring
                        purpose, developing responsibility
                        and growing in leadership.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- PILOT STRUCTURE -->
<section class="pilot-structure py-5">
    <div class="container py-4">

        <div class="text-center mb-5">
            <p class="program-label">STARTING WITH INTENTION</p>
            <h2>Our Initial Pilot Structure</h2>

            <p class="program-section-description">
                We intend to begin with a manageable group
                size that allows for meaningful guidance
                and responsible oversight.
            </p>
        </div>

        <div class="row g-4 text-center">

            <div class="col-6 col-lg-3">
                <div class="structure-card">
                    <h3>10</h3>
                    <p>Young Participants</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="structure-card">
                    <h3>2</h3>
                    <p>Approved Mentors</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="structure-card">
                    <h3>2</h3>
                    <p>Mentorship Groups</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="structure-card">
                    <h3>3</h3>
                    <p>Months</p>
                </div>
            </div>

        </div>

        <p class="pilot-disclaimer text-center mt-4">
            The initial pilot is planned for 10 young participants
            across two mentorship groups, with five participants
            per group. This is a starting arrangement, not a
            permanent group-size limit. Future group sizes may
            vary according to programme needs, mentor availability
            and safeguarding capacity. Implementation is subject
            to safeguarding readiness and mentor availability.
        </p>

    </div>
</section>


<!-- CALL TO ACTION -->
<section class="program-cta py-5">
    <div class="container text-center py-4">

        <p class="program-label">YOUR JOURNEY MATTERS</p>

        <h2>There Is Room for You to Grow.</h2>

        <p>
            Whether you are seeking guidance, meaningful
            friendships or a stronger sense of purpose,
            your journey matters to us.
        </p>

        <a href="../register.php" class="btn btn-brand mt-3">
            Become a Member
        </a>

    </div>
</section>


<!-- FOOTER -->
<footer class="site-footer">
    <div class="container text-center">

        <img src="../assets/images/logo.png"
             alt="Foundation Raiser logo"
             class="footer-logo mb-3">

        <h3>Foundation Raiser</h3>

        <p>Faith. Friendship. Growth. Purpose.</p>

        <p>
            &copy; <?php echo date('Y'); ?>
            Foundation Raiser. All rights reserved.
        </p>

    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
