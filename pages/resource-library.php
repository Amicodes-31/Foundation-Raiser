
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

$resources = [
    [
        'id' => 'identity-in-christ',
        'category' => 'faith',
        'category_name' => 'Bible Study and Faith',
        'title' => 'Understanding Your Identity in Christ',
        'description' => 'Discover how God’s love, grace and purpose shape your identity in Christ.',
        'pdf' => 'understanding-your-identity-in-christ.pdf'
    ],
    [
        'id' => 'building-confidence',
        'category' => 'personal',
        'category_name' => 'Personal Development',
        'title' => 'Building Healthy Self-Confidence',
        'description' => 'Learn to recognise your strengths, grow through mistakes and develop confidence.',
        'pdf' => 'building-confidence.pdf'
    ],
    [
        'id' => 'healthy-friendships',
        'category' => 'relationships',
        'category_name' => 'Healthy Relationships',
        'title' => 'Building Healthy Friendships',
        'description' => 'Explore the importance of respect, honesty, encouragement and healthy boundaries.',
        'pdf' => 'healthy-friendships.pdf'
    ],
    [
        'id' => 'discovering-purpose',
        'category' => 'purpose',
        'category_name' => 'Purpose and Leadership',
        'title' => 'Discovering Your Gifts and Purpose',
        'description' => 'Discover your gifts, develop your abilities and use them to make a positive difference.',
        'pdf' => 'discovering-purpose.pdf'
    ]
];

function escapeLibrary($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$categories = [
    'faith' => 'Bible Study and Faith',
    'personal' => 'Personal Development',
    'relationships' => 'Healthy Relationships',
    'purpose' => 'Purpose and Leadership'
];

$sectionIds = [
    'faith' => 'faith-resources',
    'personal' => 'personal-resources',
    'relationships' => 'relationship-resources',
    'purpose' => 'purpose-resources'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Resource Library | Foundation Raiser</title>

    <meta name="description" content="Explore faith-based learning materials, personal development, healthy relationships and purpose at Foundation Raiser.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .resource-category-card {
            display: block;
            height: 100%;
            padding: 25px;
            border: 1px solid #D7C69B;
            border-radius: 12px;
            background: #fff;
            color: #203A31;
            text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .resource-category-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,.08);
            color: #203A31;
        }

        .resource-category-card h3 {
            color: #203A31;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .resource-category-card p {
            margin-bottom: 0;
            line-height: 1.6;
        }

        .learning-resource-card {
            height: 100%;
            padding: 25px;
            border: 1px solid #e4e0d6;
            border-radius: 12px;
            background: #fff;
            display: flex;
            flex-direction: column;
        }

        .learning-resource-card h3 {
            color: #203A31;
            font-size: 1.25rem;
        }

        .learning-resource-card p {
            line-height: 1.7;
        }

        .resource-category-label {
            color: #63776b;
            font-size: .85rem;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .resource-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: auto;
            padding-top: 20px;
        }

        .resource-actions a {
            flex: 1 1 130px;
            text-align: center;
        }

        .resource-section {
            scroll-margin-top: 30px;
        }

        @media(max-width: 575px) {
            .resource-actions {
                flex-direction: column;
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
                    <a class="nav-link" href="mentorship.php">Mentorship</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="resource-library.php">Resources</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="daily-reflections.php">
                        Daily Reflection
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>

                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2"
                           href="<?php echo escapeLibrary($dashboardLink); ?>">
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


<!-- HERO -->
<header class="inner-page-hero resources-hero">
    <div class="container">

        <p class="page-hero-note">LEARN. GROW. DISCOVER PURPOSE.</p>

        <h1>Learning Resource Library</h1>

        <p>
            Explore practical learning materials designed to help you
            grow in faith, develop your abilities, build healthy
            relationships and discover your purpose.
        </p>

    </div>
</header>


<!-- INTRODUCTION -->
<section class="py-5">
    <div class="container">

        <div class="row align-items-center g-4">

            <div class="col-lg-6">

                <h2 class="mb-3">A Place to Learn and Grow</h2>

                <p>
                    Growth is a journey. The right knowledge,
                    encouragement and guidance can help you make
                    meaningful progress.
                </p>

                <p>
                    Our learning resources are designed to support
                    young people as they develop their faith,
                    confidence, relationships and sense of purpose.
                </p>

            </div>

            <div class="col-lg-6">

                <img src="../assets/images/faith-growth.JPEG"
                     alt="Faith and personal growth"
                     class="img-fluid rounded-4">

            </div>

        </div>

    </div>
</section>


<!-- LEARNING CATEGORIES -->
<section class="py-5" style="background:#F5F3ED;">
    <div class="container">

        <div class="text-center mb-5">

            <h2>Explore Learning Categories</h2>

            <p>
                Choose an area you would like to explore.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-6 col-lg-3">
                <a href="#faith-resources" class="resource-category-card">

                    <h3>Bible Study and Faith</h3>

                    <p>
                        Grow in your understanding of God's Word
                        and your identity in Christ.
                    </p>

                    <span class="d-inline-block mt-3 fw-semibold">
                        Explore resources →
                    </span>

                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="#personal-resources" class="resource-category-card">

                    <h3>Personal Development</h3>

                    <p>
                        Develop confidence, recognise your strengths
                        and build positive habits.
                    </p>

                    <span class="d-inline-block mt-3 fw-semibold">
                        Explore resources →
                    </span>

                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="#relationship-resources" class="resource-category-card">

                    <h3>Healthy Relationships</h3>

                    <p>
                        Learn about friendship, respect, honesty
                        and healthy boundaries.
                    </p>

                    <span class="d-inline-block mt-3 fw-semibold">
                        Explore resources →
                    </span>

                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="#purpose-resources" class="resource-category-card">

                    <h3>Purpose and Leadership</h3>

                    <p>
                        Discover your gifts and develop your ability
                        to make a positive difference.
                    </p>

                    <span class="d-inline-block mt-3 fw-semibold">
                        Explore resources →
                    </span>

                </a>
            </div>

        </div>

    </div>
</section>


<!-- LEARNING RESOURCES -->
<section class="py-5">
    <div class="container">

        <div class="text-center mb-5">

            <h2>Our Learning Resources</h2>

            <p>
                Read online or download a PDF to study offline.
            </p>

        </div>

        <?php foreach ($categories as $categoryId => $categoryName): ?>

            <?php
                $categoryResources = array_filter(
                    $resources,
                    function ($item) use ($categoryId) {
                        return $item['category'] === $categoryId;
                    }
                );
            ?>

            <div class="resource-section mb-5"
                 id="<?php echo escapeLibrary($sectionIds[$categoryId]); ?>">

                <h2 class="mb-4">
                    <?php echo escapeLibrary($categoryName); ?>
                </h2>

                <div class="row g-4">

                    <?php foreach ($categoryResources as $item): ?>

                        <?php
                            $articleUrl = 'read-resources.php?id=' .
                                rawurlencode($item['id']);

                            $pdfUrl = '../assets/resources/pdfs/' .
                                rawurlencode($item['pdf']);

                            $pdfPath = __DIR__ .
                                '/../assets/resources/pdfs/' .
                                $item['pdf'];

                            $pdfExists = is_file($pdfPath);
                        ?>

                        <div class="col-lg-6">

                            <article class="learning-resource-card">

                                <div class="resource-category-label">
                                    <?php echo escapeLibrary($item['category_name']); ?>
                                </div>

                                <h3>
                                    <?php echo escapeLibrary($item['title']); ?>
                                </h3>

                                <p>
                                    <?php echo escapeLibrary($item['description']); ?>
                                </p>

                                <div class="resource-actions">

                                    <a href="<?php echo escapeLibrary($articleUrl); ?>"
                                       class="btn btn-brand">
                                        Read Online
                                    </a>

                                    <?php if ($pdfExists): ?>

                                        <a href="<?php echo escapeLibrary($pdfUrl); ?>"
                                           class="btn btn-outline-success"
                                           download>
                                            Download PDF
                                        </a>

                                    <?php else: ?>

                                        <span class="text-danger small">
                                            PDF currently unavailable
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>
</section>


<!-- FOOTER -->
<footer class="site-footer">
    <div class="container text-center">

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
