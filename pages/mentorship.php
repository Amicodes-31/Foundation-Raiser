
<?php
session_start();

$allowedRoles = ['admin', 'mentor', 'member'];

$userRole = $_SESSION['role'] ?? '';

$isLoggedIn = isset($_SESSION['user_id'])
    && in_array($userRole, $allowedRoles, true);

$dashboardLink = '';

if ($isLoggedIn) {
    if ($userRole === 'admin') {
        $dashboardLink = '../admin/dashboard.php';
    } elseif ($userRole === 'mentor') {
        $dashboardLink = '../mentor/dashboard.php';
    } elseif ($userRole === 'member') {
        $dashboardLink = '../members/dashboard.php';
    }
}

$joinLink = $isLoggedIn ? $dashboardLink : '../register.php';
$joinText = $isLoggedIn ? 'Go to Dashboard' : 'Join Us';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentorship | Foundation Raiser</title>

    <meta name="description"
          content="Discover how Foundation Raiser supports young people through Christian mentorship, continued learning and personal growth.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .mentorship-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            border-radius: 14px;
            display: block;
        }

        .journey-image {
            width: 100%;
            height: 320px;
            object-fit: cover;
            border-radius: 14px;
            display: block;
        }

        .steps-image {
            width: 100%;
            max-height: 380px;
            object-fit: cover;
            border-radius: 14px;
            margin-bottom: 35px;
        }

        @media (max-width: 767px) {
            .mentorship-image,
            .journey-image {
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
                    <a class="nav-link" href="programs.php">Programs</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="mentorship.php">Mentorship</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="resource-library.php">Resources</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="daily-reflections.php">Daily Reflection</a>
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


<!-- PAGE INTRODUCTION -->
<header class="hero-section">

    <div class="container hero-content">

        <p class="hero-label">
            GUIDANCE • ENCOURAGEMENT • GROWTH
        </p>

        <h1>Growing Together Through Mentorship</h1>

        <p class="hero-description">
            Every young person deserves encouragement,
            guidance and the opportunity to learn from
            people who genuinely care about their growth.
        </p>

    </div>

</header>


<!-- WHY MENTORSHIP MATTERS -->
<section class="intro-section">

    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <p class="section-label">
                    WHY MENTORSHIP MATTERS
                </p>

                <h2>Guidance Can Make a Difference.</h2>

                <p class="section-description">
                    Growing up comes with questions, decisions
                    and challenges. Through mentorship, young
                    people can receive encouragement, learn
                    valuable lessons and develop confidence
                    in their abilities.
                </p>

            </div>

            <div class="col-lg-6">

                <img
                    src="../assets/images/mentorship.JPEG"
                    alt="Mentorship and guidance"
                    class="mentorship-image"
                >

            </div>

            <div class="col-12">

                <div class="value-card">

                    <h3>Our Mentorship Approach</h3>

                    <p>
                        We believe mentorship should be intentional,
                        supportive and grounded in Christian values.
                        Our aim is to create a structured environment
                        where young people can learn, ask questions
                        and develop in a healthy way.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- HOW MENTORSHIP WORKS -->
<section class="values-section">

    <div class="container">

        <div class="text-center mb-5">

            <p class="section-label">
                HOW IT WORKS
            </p>

            <h2>A Guided Journey of Growth</h2>

            <img
                src="../assets/images/fellowship.JPEG"
                alt="Young people learning and growing together in fellowship"
                class="steps-image"
            >

        </div>

        <div class="row g-4">

            <div class="col-md-4">

                <div class="value-card">

                    <h3>01. Apply</h3>

                    <p>
                        Young people submit an application.
                        Participants under 18 must have the
                        required parent or guardian consent
                        before joining mentorship activities.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="value-card">

                    <h3>02. Get Connected</h3>

                    <p>
                        Eligible participants are placed into
                        suitable mentorship groups under mentors
                        who have completed screening and received
                        approval.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="value-card">

                    <h3>03. Grow</h3>

                    <p>
                        Participants engage in supervised
                        online sessions, discussions and
                        guided learning activities.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- THE CONTINUING JOURNEY -->
<section class="intro-section">

    <div class="container">

        <div class="text-center mb-5">

            <p class="section-label">
                A JOURNEY THAT CONTINUES
            </p>

            <h2>Growth Doesn't End After Mentorship.</h2>

            <p class="section-description">
                At Foundation Raiser, mentorship is one part
                of a bigger journey. Our goal is to build a
                community where young people can continue
                learning, growing and discovering their purpose.
            </p>

            <img
                src="../assets/images/community.JPEG"
                alt="Community, connection and personal growth"
                class="journey-image mt-4"
            >

        </div>

        <div class="row g-4">

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Our Initial Mentorship Pilot</h3>

                    <p>
                        Our proposed initial pilot is planned
                        to run for three months, with 10 young
                        participants aged 13–19, two approved
                        mentors and two mentorship groups
                        initially planned for five participants
                        each.
                    </p>

                    <p>
                        Weekly online sessions will focus on
                        faith, identity, friendship, character,
                        personal growth and purpose. The pilot
                        will proceed subject to safeguarding
                        readiness and mentor availability.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Life Beyond the Mentorship Cycle</h3>

                    <p>
                        Completing a mentorship cycle does not
                        mean leaving Foundation Raiser. Members
                        can remain part of the community and
                        continue accessing learning resources,
                        participating in activities and exploring
                        future development opportunities.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Continued Learning</h3>

                    <p>
                        Through our resources, learning
                        activities and future programmes,
                        members will have opportunities to
                        strengthen their faith, develop their
                        abilities and build positive habits.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Growing Into New Opportunities</h3>

                    <p>
                        As the community develops, we hope
                        to create opportunities for leadership
                        development, further mentorship cycles
                        and meaningful participation in the
                        Foundation Raiser community.
                    </p>

                </div>

            </div>

        </div>

        <div class="value-card mt-4">

            <h3>Room for Different Group Sizes</h3>

            <p>
                The initial pilot provides a starting structure,
                not a permanent group-size restriction. Future
                mentorship groups may have different numbers
                of participants depending on programme needs,
                mentor availability and safeguarding capacity.
            </p>

        </div>

    </div>

</section>


<!-- MENTOR SELECTION AND SAFEGUARDING -->
<section class="values-section">

    <div class="container">

        <div class="text-center mb-5">

            <p class="section-label">
                OUR COMMITMENT
            </p>

            <h2>Safety Comes First.</h2>

            <p class="section-description">
                The wellbeing of every young person matters.
                We are committed to responsible mentor selection,
                appropriate screening, parent or guardian consent
                and supervised communication.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Intentional Mentor Selection</h3>

                    <p>
                        Mentors are not selected randomly.
                        We prioritise people who are personally
                        known, trusted and considered suitable
                        to guide young people.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Mentor Eligibility</h3>

                    <p>
                        Prospective mentors must be at least
                        25 years old. They must complete the
                        required screening process and receive
                        approval before being assigned to
                        young participants.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Parent and Guardian Consent</h3>

                    <p>
                        Appropriate parent or guardian consent
                        is required for participants under
                        18 before they are assigned to
                        mentorship groups.
                    </p>

                </div>

            </div>

            <div class="col-md-6">

                <div class="value-card">

                    <h3>Responsible Communication</h3>

                    <p>
                        Mentorship activities are intended
                        to take place through supervised
                        online sessions, with clear conduct
                        expectations and appropriate
                        communication boundaries.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- CALL TO ACTION -->
<section class="join-section section-padding">

    <div class="container text-center">

        <span class="section-tag light-tag">
            YOUR JOURNEY MATTERS
        </span>

        <h2>There is room for you to grow.</h2>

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
