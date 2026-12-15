<?php
session_start();

$categories = [
    'faith' => 'Bible Study and Faith',
    'personal' => 'Personal Development',
    'relationships' => 'Healthy Relationships',
    'purpose' => 'Purpose and Leadership'
];

$resources = [
    [
        'id' => 'identity-in-christ',
        'category' => 'faith',
        'title' => 'Understanding Your Identity in Christ',
        'description' => 'Discover what the Bible teaches about your identity, value and position in Christ.',
        'pdf' => 'identity-in-christ.pdf'
    ],
    [
        'id' => 'building-confidence',
        'category' => 'personal',
        'title' => 'Building Healthy Self-Confidence',
        'description' => 'Learn practical ways to recognise your strengths and develop confidence.',
        'pdf' => 'building-confidence.pdf'
    ],
    [
        'id' => 'healthy-friendships',
        'category' => 'relationships',
        'title' => 'Building Healthy Friendships',
        'description' => 'Understand the qualities of healthy friendships, respect and boundaries.',
        'pdf' => 'healthy-friendships.pdf'
    ],
    [
        'id' => 'discovering-purpose',
        'category' => 'purpose',
        'title' => 'Discovering Your Gifts and Purpose',
        'description' => 'Begin exploring your abilities, interests and meaningful contribution.',
        'pdf' => 'discovering-purpose.pdf'
    ]
];

$selectedCategory = $_GET['category'] ?? '';

if (!array_key_exists($selectedCategory, $categories)) {
    $selectedCategory = '';
}

$visibleResources = array_filter($resources, function ($resource) use ($selectedCategory) {
    return $selectedCategory === '' || $resource['category'] === $selectedCategory;
});

$isLoggedIn = isset($_SESSION['user_id']);
$dashboardLink = '';

if ($isLoggedIn) {
    if ($_SESSION['role'] === 'admin') {
        $dashboardLink = '../admin/dashboard.php';
    } elseif ($_SESSION['role'] === 'mentor') {
        $dashboardLink = '../mentors/dashboard.php';
    } else {
        $dashboardLink = '../members/dashboard.php';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Library | Foundation raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">
</head>

<body>

<nav class="navbar navbar-expand-lg bg-white px-3 px-lg-5 py-3">
    <div class="container">

        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="../index.php">
            <img src="../assets/images/logo.png" alt="Foundation raiser logo" class="site-logo">
            <span>Foundation raiser</span>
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

                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="programs.php">Programs</a></li>
                <li class="nav-item"><a class="nav-link active" href="resources.php">Resources</a></li>
                <li class="nav-item"><a class="nav-link" href="mentorship.php">Mentorship</a></li>

                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2" href="<?php echo htmlspecialchars($dashboardLink); ?>">My Dashboard</a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-brand ms-lg-2" href="../register.php">Join Us</a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="../login.php">Login</a></li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<header class="inner-page-hero resources-hero">
    <div class="container">

        <p class="page-hero-note">EXPLORE. LEARN. GROW.</p>

        <h1>Our Learning <span>Library</span></h1>

        <p>
            Find useful materials to support your spiritual,
            personal and social development.
        </p>

    </div>
</header>

<section class="resource-library-list py-5">
    <div class="container py-4">

        <div class="text-center mb-5">
            <p class="resource-label">LEARNING MATERIALS</p>

            <h2>
                <?php echo $selectedCategory
                    ? htmlspecialchars($categories[$selectedCategory])
                    : 'Explore All Resources'; ?>
            </h2>

            <p class="resource-description">
                Choose a material to read and download.
            </p>
        </div>

        <div class="text-center mb-4">
            <a href="resources-library.php"
               class="btn btn-outline-success btn-sm m-1">All Resources</a>

            <?php foreach ($categories as $key => $name): ?>
                <a href="resources-library.php?category=<?php echo urlencode($key); ?>"
                   class="btn btn-outline-success btn-sm m-1">
                    <?php echo htmlspecialchars($name); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">

            <?php foreach ($visibleResources as $resource): ?>

                <div class="col-md-6">
                    <div class="resource-card h-100">

                        <p class="resource-category-tag">
                            <?php echo htmlspecialchars($categories[$resource['category']]); ?>
                        </p>

                        <h3><?php echo htmlspecialchars($resource['title']); ?></h3>

                        <p>
                            <?php echo htmlspecialchars($resource['description']); ?>
                        </p>

                        <div class="mt-4">
                            <a href="read-resource.php?id=<?php echo urlencode($resource['id']); ?>"
                               class="btn btn-brand">
                                Read Online
                            </a>

                            <a href="../assets/resources/pdfs/<?php echo rawurlencode($resource['pdf']); ?>"
                               class="btn btn-outline-success"
                               download>
                                Download PDF
                            </a>
                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

        </div>

        <div class="text-center mt-5">
            <a href="resources.php" class="btn btn-outline-success">
                Back to Resources
            </a>
        </div>

    </div>
</section>

<footer class="site-footer">
    <div class="container text-center">

        <img src="../assets/images/logo.png"
             alt="Foundation raiser logo"
             class="footer-logo mb-3">

        <h3>Foundation raiser</h3>
        <p>Faith. Friendship. Growth. Purpose.</p>

        <p>&copy; <?php echo date('Y'); ?> Foundation raiser. All rights reserved.</p>

    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>