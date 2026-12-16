
<?php
session_start();

require_once __DIR__ . "/config/database.php";

$allowedRoles = ['admin', 'mentor', 'member'];

$userRole = $_SESSION['role'] ?? '';

$isLoggedIn = isset($_SESSION['user_id'])
    && in_array($userRole, $allowedRoles, true);

$dashboardLink = 'members/dashboard.php';

if ($isLoggedIn) {
    if ($userRole === 'admin') {
        $dashboardLink = 'admin/dashboard.php';
    } elseif ($userRole === 'mentor') {
        $dashboardLink = 'mentor/dashboard.php';
    }
}

$joinLink = $isLoggedIn ? $dashboardLink : 'register.php';
$joinText = $isLoggedIn ? 'Go to Dashboard' : 'Join Our Community';

/*
|--------------------------------------------------------------------------
| FETCH LATEST PUBLISHED DAILY REFLECTION
|--------------------------------------------------------------------------
| Only reflections with published status are displayed.
| Draft and scheduled reflections remain hidden.
*/

$dailyReflection = null;

try {
    $reflectionQuery = "
        SELECT
            id,
            title,
            bible_reference,
            bible_verse,
            reflection_text,
            reflection_question,
            daily_action,
            prayer,
            published_at
        FROM daily_reflections
        WHERE status = 'published'
        ORDER BY published_at DESC, created_at DESC
        LIMIT 1
    ";

    $reflectionResult = $conn->query($reflectionQuery);

    if ($reflectionResult && $reflectionResult->num_rows > 0) {
        $dailyReflection = $reflectionResult->fetch_assoc();
    }

} catch (Throwable $e) {
    // Keep the home page available if reflections cannot be retrieved.
    error_log("Daily reflection loading error: " . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| FORMAT DAILY REFLECTION PREVIEW
|--------------------------------------------------------------------------
*/

$reflectionPreview = '';

if ($dailyReflection) {
    $reflectionPreview = trim(strip_tags(
        $dailyReflection['reflection_text'] ?? ''
    ));

    if (function_exists('mb_strimwidth')) {
        $reflectionPreview = mb_strimwidth(
            $reflectionPreview,
            0,
            260,
            '...',
            'UTF-8'
        );
    } else {
        $reflectionPreview = substr($reflectionPreview, 0, 260);

        if (strlen($dailyReflection['reflection_text'] ?? '') > 260) {
            $reflectionPreview .= '...';
        }
    }
}

function escapeHome($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Foundation Raiser | Faith, Friendship, Growth & Purpose</title>

    <meta name="description"
          content="Foundation Raiser is a Christian youth community helping young people aged 13–19 discover purpose, build meaningful friendships and grow in faith.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="assets/css/home.css">

    <style>
        .home-community-image {
            display: block;
            width: 100%;
            max-width: 760px;
            height: 340px;
            object-fit: cover;
            border-radius: 18px;
            margin: 35px auto 0;
        }

        /* DAILY REFLECTION SECTION */

        .daily-reflection-section {
            background: #F5F3ED;
            padding: 85px 0;
        }

        .daily-reflection-card {
            background: #ffffff;
            border: 1px solid #e8e3d7;
            border-radius: 20px;
            padding: 38px;
            max-width: 900px;
            margin: 0 auto;
            box-shadow: 0 8px 28px rgba(32, 58, 49, 0.06);
        }

        .reflection-label {
            display: inline-block;
            background: #203A31;
            color: #ffffff;
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .reflection-title {
            color: #203A31;
            font-size: clamp(25px, 4vw, 36px);
            font-weight: 700;
            margin-bottom: 12px;
        }

        .reflection-reference {
            color: #927543;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .reflection-verse {
            background: #F5F3ED;
            border-left: 4px solid #D7C69B;
            border-radius: 8px;
            padding: 20px;
            color: #203A31;
            font-size: 17px;
            line-height: 1.8;
            margin-bottom: 22px;
        }

        .reflection-preview {
            color: #555b56;
            font-size: 16px;
            line-height: 1.9;
            margin-bottom: 25px;
            white-space: pre-line;
        }

        .reflection-date {
            color: #777;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .reflection-empty {
            text-align: center;
            padding: 30px 15px;
        }

        .reflection-empty h3 {
            color: #203A31;
            margin-bottom: 12px;
        }

        .reflection-empty p {
            color: #666;
            line-height: 1.8;
        }

        .reflection-link {
            display: inline-block;
            background: #203A31;
            color: #ffffff;
            padding: 13px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s ease;
        }

        .reflection-link:hover {
            background: #315849;
            color: #ffffff;
        }

        @media (max-width: 767px) {
            .home-community-image {
                height: 230px;
                margin-top: 25px;
            }

            .daily-reflection-section {
                padding: 60px 0;
            }

            .daily-reflection-card {
                padding: 25px 20px;
            }

            .reflection-verse {
                font-size: 15px;
            }
        }
    </style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg site-navbar sticky-top">
    <div class="container">

        <a class="navbar-brand brand-name d-flex align-items-center gap-2"
           href="index.php">

            <img src="assets/images/logo.png"
                 alt="Foundation Raiser logo"
                 style="width:58px; height:58px; object-fit:contain;">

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
                    <a class="nav-link active" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pages/about.php">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pages/programs.php">Programs</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pages/mentorship.php">Mentorship</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pages/resource-library.php">Resources</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pages/daily-reflections.php">
                        Daily Reflection
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2"
                           href="<?php echo escapeHome($dashboardLink); ?>">
                            My Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2" href="register.php">
                            Join Us
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<header class="hero-section">
    <div class="container">
        <div class="row align-items-center">

            <div class="col-lg-8 hero-content">

                <span class="eyebrow">
                    FAITH. FRIENDSHIP. GROWTH. PURPOSE.
                </span>

                <h1>
                    You belong here.<br>
                    <span>Your story matters.</span>
                </h1>

                <p class="hero-description">
                    Every young person deserves a place to belong, people
                    who believe in them and opportunities to grow.
                    At Foundation Raiser, we are building a community
                    where young people can strengthen their faith,
                    discover their gifts and become all God created
                    them to be.
                </p>

                <div class="hero-actions">
                    <a href="<?php echo escapeHome($joinLink); ?>"
                       class="btn btn-brand btn-lg">
                        <?php echo escapeHome($joinText); ?>
                    </a>

                    <a href="pages/about.php"
                       class="btn btn-outline-brand btn-lg">
                        Discover Our Story
                    </a>
                </div>

                <div class="hero-note">
                    <span class="note-star">✦</span>
                    A community for young people aged 13–19.
                </div>

            </div>

            <div class="col-lg-4 hero-art-column">
                <div class="hero-art">

                    <div class="art-circle circle-one"></div>
                    <div class="art-circle circle-two"></div>

                    <div class="hero-message">
                        <span class="message-symbol">✦</span>
                        <p>There is room for you to grow.</p>
                        <small>Faith • Friendship • Purpose</small>
                    </div>

                    <div class="floating-label label-top">
                        <span>01</span> BELIEVE
                    </div>

                    <div class="floating-label label-bottom">
                        <span>02</span> BECOME
                    </div>

                </div>
            </div>

        </div>
    </div>
</header>


<!-- INTRODUCTION -->
<section class="section-padding introduction-section">
    <div class="container">

        <div class="row justify-content-center text-center">
            <div class="col-lg-9">

                <span class="section-tag">WELCOME TO FOUNDATION RAISER</span>

                <h2 class="section-heading">
                    A place to belong, <span>believe and become.</span>
                </h2>

                <p class="section-text">
                    Growing up comes with questions, challenges and
                    possibilities. No young person should have to navigate
                    that journey alone. We are creating a supportive
                    Christian community where young people can find
                    encouragement, build healthy friendships, develop
                    their potential and grow in their relationship with God.
                </p>

                <img src="assets/images/community.JPEG"
                     alt="Young people coming together in community"
                     class="home-community-image">

            </div>
        </div>

    </div>
</section>


<!-- DAILY REFLECTION CENTRE -->
<section class="daily-reflection-section">
    <div class="container">

        <div class="text-center mb-4">
            <span class="section-tag">GROW IN THE WORD</span>

            <h2 class="section-heading">
                A moment with God, <span>every day.</span>
            </h2>

            <p class="section-text">
                Take a moment to reflect on God's Word and discover
                encouragement for your journey.
            </p>
        </div>

        <div class="daily-reflection-card">

            <?php if ($dailyReflection): ?>

                <div class="text-center">

                    <span class="reflection-label">
                        TODAY'S DAILY REFLECTION
                    </span>

                    <h3 class="reflection-title">
                        <?php echo escapeHome($dailyReflection['title']); ?>
                    </h3>

                    <?php if (!empty($dailyReflection['bible_reference'])): ?>
                        <p class="reflection-reference">
                            <?php echo escapeHome($dailyReflection['bible_reference']); ?>
                        </p>
                    <?php endif; ?>

                </div>

                <?php if (!empty($dailyReflection['bible_verse'])): ?>
                    <div class="reflection-verse">
                        <?php echo nl2br(escapeHome($dailyReflection['bible_verse'])); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($reflectionPreview)): ?>
                    <p class="reflection-preview">
                        <?php echo escapeHome($reflectionPreview); ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($dailyReflection['published_at'])): ?>
                    <p class="reflection-date">
                        Published:
                        <?php
                        try {
                            echo escapeHome(
                                date(
                                    'j F Y',
                                    strtotime($dailyReflection['published_at'])
                                )
                            );
                        } catch (Throwable $e) {
                            echo 'Daily Reflection';
                        }
                        ?>
                    </p>
                <?php endif; ?>

                <div class="text-center">
                    <a href="pages/daily-reflections.php"
                       class="reflection-link">
                        Read Today's Full Reflection →
                    </a>
                </div>

            <?php else: ?>

                <div class="reflection-empty">

                    <span class="reflection-label">
                        DAILY REFLECTION CENTRE
                    </span>

                    <h3>Something meaningful is coming.</h3>

                    <p>
                        Our daily reflections are being prepared
                        to encourage you through God's Word.
                        Please check back soon.
                    </p>

                    <a href="pages/daily-reflections.php"
                       class="reflection-link">
                        Visit the Reflection Centre →
                    </a>

                </div>

            <?php endif; ?>

        </div>
    </div>
</section>


<!-- MISSION AND VISION -->
<section class="mission-section section-padding">
    <div class="container">

        <div class="row g-4">

            <div class="col-md-6">
                <div class="mission-card">
                    <div class="card-icon">✦</div>
                    <span class="section-tag">OUR MISSION</span>

                    <h3>Creating room for growth.</h3>

                    <p>
                        To provide young people with a supportive,
                        Christ-centred community where they can grow
                        in faith, develop meaningful relationships,
                        discover their abilities and pursue their purpose.
                    </p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="vision-card">
                    <div class="card-icon">✧</div>
                    <span class="section-tag">OUR VISION</span>

                    <h3>Raising a generation of purpose.</h3>

                    <p>
                        To see young people equipped with faith,
                        confidence, character and opportunities to
                        become all they were created to be and make
                        a positive difference in their world.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- CORE VALUES -->
<section class="values-section section-padding">
    <div class="container">

        <div class="section-heading-wrap text-center">
            <span class="section-tag">WHAT GUIDES US</span>
            <h2 class="section-heading">The values at our foundation.</h2>

            <p class="section-text">
                Everything we build is guided by four values that
                shape the community we want to create.
            </p>
        </div>

        <div class="row g-4 mt-3">

            <div class="col-sm-6 col-lg-3">
                <div class="value-card">
                    <span class="value-number">01</span>
                    <div class="value-symbol">✦</div>
                    <h3>Faith</h3>
                    <p>
                        Growing in our relationship with God and
                        learning to live by His Word.
                    </p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="value-card">
                    <span class="value-number">02</span>
                    <div class="value-symbol">♡</div>
                    <h3>Friendship</h3>
                    <p>
                        Building genuine connections and a community
                        where everyone feels they belong.
                    </p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="value-card">
                    <span class="value-number">03</span>
                    <div class="value-symbol">↗️</div>
                    <h3>Growth</h3>
                    <p>
                        Encouraging learning, personal development
                        and positive character.
                    </p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="value-card">
                    <span class="value-number">04</span>
                    <div class="value-symbol">◎</div>
                    <h3>Purpose</h3>
                    <p>
                        Helping young people recognise their gifts
                        and explore their God-given potential.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- PROGRAMMES -->
<section class="programmes-section section-padding">
    <div class="container">

        <div class="row align-items-end mb-5">

            <div class="col-lg-8">
                <span class="section-tag">GROW WITH US</span>

                <h2 class="section-heading">
                    More than a community.<br>
                    <span>A journey of becoming.</span>
                </h2>

                <p class="section-text">
                    We want every young person to have opportunities
                    to learn, connect and develop. Our community is
                    built around experiences that encourage growth
                    in different areas of life.
                </p>
            </div>

            <div class="col-lg-4 text-lg-end">
                <a href="pages/programs.php" class="text-link">
                    Explore our programmes →
                </a>
            </div>

        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-4">
                <div class="programme-card">
                    <div class="programme-icon">✦</div>
                    <h3>Faith and Spiritual Growth</h3>
                    <p>
                        Encouraging young people to build their faith,
                        understand biblical values and develop a
                        meaningful walk with God.
                    </p>
                    <a href="pages/programs.php">Learn more →</a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="programme-card">
                    <div class="programme-icon">♡</div>
                    <h3>Mentorship and Guidance</h3>
                    <p>
                        Creating opportunities for young people to
                        receive guidance, encouragement and support
                        through intentional mentorship.
                    </p>
                    <a href="pages/mentorship.php">Learn more →</a>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="programme-card">
                    <div class="programme-icon">↗️</div>
                    <h3>Personal Development</h3>
                    <p>
                        Supporting young people as they discover
                        their strengths, build confidence and develop
                        useful life skills.
                    </p>
                    <a href="pages/resource-library.php">Explore resources →</a>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- HOW IT WORKS -->
<section class="journey-section section-padding">
    <div class="container">

        <div class="text-center section-heading-wrap">
            <span class="section-tag">YOUR JOURNEY STARTS HERE</span>
            <h2 class="section-heading">How it works.</h2>

            <p class="section-text">
                Taking the first step is simple. There is room for you here.
            </p>
        </div>

        <div class="row g-4 mt-4">

            <div class="col-md-4">
                <div class="journey-card">
                    <span class="journey-number">01</span>
                    <h3>Join the community</h3>
                    <p>
                        Register and take your first step towards
                        becoming part of Foundation Raiser.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="journey-card">
                    <span class="journey-number">02</span>
                    <h3>Connect and belong</h3>
                    <p>
                        Get connected with the community and discover
                        opportunities to learn and grow.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="journey-card">
                    <span class="journey-number">03</span>
                    <h3>Grow with purpose</h3>
                    <p>
                        Participate in the community and, where
                        appropriate, benefit from mentorship and
                        development opportunities.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- RESOURCES -->
<section class="resources-section section-padding">
    <div class="container">

        <div class="row align-items-center g-4">

            <div class="col-lg-7">
                <span class="section-tag">KEEP LEARNING</span>

                <h2 class="section-heading">
                    Your growth is worth investing in.
                </h2>

                <p class="section-text">
                    Discover helpful resources and encouragement
                    to support your journey of faith, personal
                    development and purpose.
                </p>
            </div>

            <div class="col-lg-5 text-lg-end">
                <a href="pages/resource-library.php" class="btn btn-outline-brand btn-lg">
                    Explore Our Resources
                </a>
            </div>

        </div>
    </div>
</section>


<!-- FINAL INVITATION -->
<section class="join-section section-padding">
    <div class="container text-center">

        <span class="section-tag light-tag">YOU HAVE A PLACE HERE</span>

        <h2>There is room for you to grow.</h2>

        <p>
            Your story matters. Your life has meaning.
            You don't have to face life alone.
            Let's grow together.
        </p>

        <a href="<?php echo escapeHome($joinLink); ?>"
           class="btn btn-light btn-lg">
            <?php echo escapeHome($joinText); ?>
        </a>

    </div>
</section>


<!-- FOOTER -->
<footer class="site-footer">
    <div class="container">

        <div class="row g-4">

            <div class="col-lg-5">

                <a href="index.php"
                   class="footer-brand d-flex align-items-center gap-2">

                    <img src="assets/images/logo.png"
                         alt="Foundation Raiser logo"
                         style="width:55px; height:55px; object-fit:contain;">

                    <span>Foundation Raiser</span>
                </a>

                <p class="footer-description">
                    A Christian youth community creating room
                    for faith, friendship, growth and purpose.
                </p>
            </div>

            <div class="col-6 col-lg-2">
                <h4>Explore</h4>
                <a href="index.php">Home</a>
                <a href="pages/about.php">About Us</a>
                <a href="pages/programs.php">Programs</a>
            </div>

            <div class="col-6 col-lg-2">
                <h4>Community</h4>
                <a href="pages/mentorship.php">Mentorship</a>
                <a href="pages/resource-library.php">Resources</a>
                <a href="pages/daily-reflections.php">Daily Reflection</a>
                <a href="register.php">Join Us</a>
            </div>

            <div class="col-lg-3">
                <h4>Your Account</h4>
                <a href="login.php">Login</a>
                <a href="mentor-register.php">Apply as a Mentor</a>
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
