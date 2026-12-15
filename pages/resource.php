
<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$dashboardLink = '';

if ($isLoggedIn) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        $dashboardLink = '../admin/dashboard.php';
    } elseif (($_SESSION['role'] ?? '') === 'mentor') {
        $dashboardLink = '../mentors/dashboard.php';
    } else {
        $dashboardLink = '../members/dashboard.php';
    }
}

function escapeResourcePage($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$learningResources = [
    [
        'id' => 'identity-in-christ',
        'title' => 'Understanding Your Identity in Christ',
        'category' => 'Bible Study and Faith',
        'description' => 'Discover what the Bible says about your identity, your worth and your place in God\'s love. This guide encourages you to build a healthy understanding of who you are in Christ.',
        'pdf' => 'understanding-your-identity-in-christ.pdf',
        'anchor' => 'faith-resources'
    ],
    [
        'id' => 'building-confidence',
        'title' => 'Building Healthy Self-Confidence',
        'category' => 'Personal Development',
        'description' => 'A learning guide about recognising your strengths, developing a healthy view of yourself and growing in confidence without comparing yourself with others.',
        'pdf' => 'building-confidence.pdf',
        'anchor' => 'personal-development-resources'
    ],
    [
        'id' => 'healthy-friendships',
        'title' => 'Building Healthy Friendships',
        'category' => 'Healthy Relationships',
        'description' => 'Learn how to build meaningful friendships through honesty, respect, good communication, kindness and healthy boundaries.',
        'pdf' => 'healthy-friendships.pdf',
        'anchor' => 'relationship-resources'
    ],
    [
        'id' => 'discovering-purpose',
        'title' => 'Discovering Your Gifts and Purpose',
        'category' => 'Purpose and Leadership',
        'description' => 'Explore your gifts, recognise opportunities to serve others and develop the character and responsibility needed for purposeful leadership.',
        'pdf' => 'discovering-purpose.pdf',
        'anchor' => 'purpose-resources'
    ]
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Resources | Foundation Raiser</title>

    <meta name="description" content="Explore faith-based learning, personal development, healthy relationships and purpose resources at Foundation Raiser.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .resource-feature-image {
            display: block;
            width: 100%;
            height: 320px;
            object-fit: cover;
            border-radius: 18px;
            margin-top: 35px;
        }

        .library-feature-image {
            width: 100%;
            max-width: 720px;
            height: 300px;
            object-fit: cover;
            border-radius: 18px;
            margin: 30px auto;
            display: block;
        }

        .resource-status {
            display: inline-block;
            background: #203A31;
            color: #fff;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 10px;
            transition: background 0.2s ease;
        }

        .resource-status:hover {
            background: #2e5144;
            color: #fff;
        }

        .available-resource {
            max-width: 850px;
            margin: 25px auto;
            padding: 30px;
            background: #F5F3ED;
            border: 1px solid #D7C69B;
            border-radius: 18px;
            text-align: left;
            scroll-margin-top: 30px;
        }

        .available-resource h3 {
            color: #203A31;
            margin-bottom: 12px;
        }

        .available-resource p {
            line-height: 1.7;
        }

        .resource-pdf-tag {
            display: inline-block;
            background: #203A31;
            color: #fff;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .resource-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .resource-read-btn,
        .resource-download-btn {
            display: inline-block;
            padding: 11px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        .resource-read-btn {
            background: #203A31;
            color: #fff;
        }

        .resource-read-btn:hover {
            background: #2e5144;
            color: #fff;
        }

        .resource-download-btn {
            background: #D7C69B;
            color: #203A31;
        }

        .resource-download-btn:hover {
            background: #c9b583;
            color: #203A31;
        }

        @media (max-width: 767px) {
            .resource-feature-image {
                height: 230px;
            }

            .library-feature-image {
                height: 220px;
            }

            .available-resource {
                padding: 22px;
            }

            .resource-actions {
                flex-direction: column;
            }

            .resource-actions a {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg bg-white px-3 px-lg-5 py-3">
    <div class="container">

        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="../index.php">
            <img src="../assets/images/logo.png" alt="Foundation Raiser logo" class="site-logo">
            <span>Foundation Raiser</span>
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
                    <a class="nav-link" href="about.php">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="programs.php">Programs</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="resource-library.php">Resources</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="mentorship.php">Mentorship</a>
                </li>

                <?php if ($isLoggedIn): ?>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2"
                           href="<?php echo escapeResourcePage($dashboardLink); ?>">
                            My Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2" href="../register.php">Join Us</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="../login.php">Login</a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- HERO -->
<header class="inner-page-hero resources-hero">
    <div class="container">

        <p class="page-hero-note">LEARN SOMETHING. GROW EVERY DAY.</p>

        <h1>Knowledge for Your Journey. <br>
            <span>Wisdom for Your Future.</span>
        </h1>

        <p>
            Explore learning materials designed to strengthen
            your faith, develop your character, build healthy
            relationships and inspire purposeful living.
        </p>

    </div>
</header>


<!-- INTRODUCTION -->
<section class="resource-intro py-5">
    <div class="container py-4">

        <div class="text-center">
            <p class="resource-label">EXPLORE AND DISCOVER</p>

            <h2>Resources for Every Stage of Growth</h2>

            <p class="resource-description">
                Growth is a journey. We want to provide helpful
                learning opportunities that encourage you to
                become wiser, stronger and more purposeful.
            </p>

            <img src="../assets/images/faith-growth.JPEG"
                 alt="Faith and personal growth"
                 class="resource-feature-image">
        </div>

    </div>
</section>


<!-- RESOURCE CATEGORIES -->
<section class="resource-categories pb-5">
    <div class="container pb-4">

        <div class="row g-4">

            <div class="col-md-6">
                <div class="resource-card">
                    <span class="resource-number">01</span>
                    <p class="resource-category-tag">FAITH DEVELOPMENT</p>
                    <h3>Bible Study and Faith</h3>

                    <p>
                        Explore Bible study guides, devotionals,
                        prayer materials and Christian teachings
                        that encourage a deeper relationship
                        with God.
                    </p>

                    <a href="#faith-resources" class="resource-status">
                        Explore Faith Resources
                    </a>
                </div>
            </div>

            <div class="col-md-6">
                <div class="resource-card">
                    <span class="resource-number">02</span>
                    <p class="resource-category-tag">PERSONAL GROWTH</p>
                    <h3>Personal Development</h3>

                    <p>
                        Discover lessons on confidence,
                        discipline, self-awareness, positive
                        habits and developing your abilities.
                    </p>

                    <a href="#personal-development-resources" class="resource-status">
                        Explore Personal Development
                    </a>
                </div>
            </div>

            <div class="col-md-6">
                <div class="resource-card">
                    <span class="resource-number">03</span>
                    <p class="resource-category-tag">FRIENDSHIP AND CHARACTER</p>
                    <h3>Healthy Relationships</h3>

                    <p>
                        Learn about friendship, communication,
                        respect, healthy boundaries and building
                        positive relationships with others.
                    </p>

                    <a href="#relationship-resources" class="resource-status">
                        Explore Relationship Resources
                    </a>
                </div>
            </div>

            <div class="col-md-6">
                <div class="resource-card">
                    <span class="resource-number">04</span>
                    <p class="resource-category-tag">PURPOSE DISCOVERY</p>
                    <h3>Purpose and Leadership</h3>

                    <p>
                        Explore your gifts, develop leadership
                        qualities, take responsibility and
                        discover meaningful ways to contribute.
                    </p>

                    <a href="#purpose-resources" class="resource-status">
                        Explore Purpose Resources
                    </a>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- LEARNING LIBRARY -->
<section class="resource-library py-5">
    <div class="container py-4">

        <div class="resource-library-content text-center">

            <span class="library-symbol">✦</span>

            <p class="resource-label">OUR LEARNING LIBRARY</p>

            <h2>Learn. Reflect. Grow.</h2>

            <p>
                Explore practical learning materials created
                to support your faith, personal development
                and journey towards purposeful living.
            </p>

            <img src="../assets/images/fellowship.JPEG"
                 alt="Young people learning and growing together"
                 class="library-feature-image">

        </div>

        <?php foreach ($learningResources as $item): ?>

            <?php
                $pdfPath = __DIR__ . '/../assets/resources/pdfs/' . $item['pdf'];
                $pdfUrl = '../assets/resources/pdfs/' . rawurlencode($item['pdf']);
                $pdfExists = is_file($pdfPath);

                $readUrl = 'read-resources.php?id=' . rawurlencode($item['id']);
            ?>

            <div class="available-resource"
                 id="<?php echo escapeResourcePage($item['anchor']); ?>">

                <span class="resource-pdf-tag">
                    <?php echo escapeResourcePage($item['category']); ?>
                </span>

                <h3><?php echo escapeResourcePage($item['title']); ?></h3>

                <p><?php echo escapeResourcePage($item['description']); ?></p>

                <div class="resource-actions">

                    <a href="<?php echo escapeResourcePage($readUrl); ?>"
                       class="resource-read-btn">
                        Read Online
                    </a>

                    <?php if ($pdfExists): ?>

                        <a href="<?php echo escapeResourcePage($pdfUrl); ?>"
                           download
                           class="resource-download-btn">
                            Download PDF
                        </a>

                    <?php else: ?>

                        <span class="resource-coming-soon">
                            PDF currently unavailable.
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>
</section>


<!-- ENCOURAGEMENT -->
<section class="resource-encouragement py-5">
    <div class="container text-center py-4">

        <p class="resource-label">KEEP GROWING</p>

        <h2>Small Steps. Meaningful Growth.</h2>

        <p>
            You do not have to know everything today.
            Stay curious, keep learning and allow yourself
            room to grow.
        </p>

        <a href="../register.php" class="btn btn-brand mt-3">
            Join Our Community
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
