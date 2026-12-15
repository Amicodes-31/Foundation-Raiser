
<?php
session_start();

$resources = [

    'identity-in-christ' => [
        'title' => 'Understanding Your Identity in Christ',
        'category' => 'Bible Study and Faith',
        'pdf' => 'understanding-your-identity-in-christ.pdf',
        'introduction' => 'Your identity is not determined by your appearance, achievements, mistakes or the opinions of others. In Christ, you are loved, valued and given a new beginning.',
        'sections' => [
            [
                'heading' => '1. You Are Loved by God',
                'content' => 'God’s love is not something you have to earn. He invites you into a relationship with Him and reminds you that your life has value.',
                'verse' => 'Romans 5:8'
            ],
            [
                'heading' => '2. You Are a New Creation',
                'content' => 'Following Christ gives you an opportunity to grow beyond your past. Your mistakes do not have to define your future. God continues to work in your life.',
                'verse' => '2 Corinthians 5:17'
            ],
            [
                'heading' => '3. You Have a Purpose',
                'content' => 'God created you with value and intention. You can discover your gifts, develop your abilities and use them to make a positive difference.',
                'verse' => 'Ephesians 2:10'
            ]
        ],
        'reflection' => 'What does knowing that God loves you change about the way you see yourself?',
        'prayer' => 'Heavenly Father, help me understand my identity in You. Teach me to see myself through Your love and to grow into the person You created me to be. Amen.'
    ],

    'building-confidence' => [
        'title' => 'Building Healthy Self-Confidence',
        'category' => 'Personal Development',
        'pdf' => 'building-confidence.pdf',
        'introduction' => 'Confidence is not believing that you are better than everyone else. It is learning to recognise your value, develop your abilities and approach life with courage.',
        'sections' => [
            [
                'heading' => '1. Recognise Your Strengths',
                'content' => 'Everyone has abilities and areas where they can grow. Take time to identify what you do well and what you enjoy learning.',
                'verse' => 'Romans 12:6'
            ],
            [
                'heading' => '2. Learn from Mistakes',
                'content' => 'Making mistakes does not mean you are a failure. Reflect on what happened, learn from the experience and keep improving.',
                'verse' => 'Proverbs 24:16'
            ],
            [
                'heading' => '3. Take Small Steps',
                'content' => 'Confidence develops through practice. Set realistic goals, try new things and celebrate progress rather than waiting for perfection.',
                'verse' => '2 Timothy 1:7'
            ]
        ],
        'reflection' => 'What is one ability you would like to develop, and what small step can you take this week?',
        'prayer' => 'Lord, help me recognise the abilities You have given me. Give me courage to learn, grow and face challenges with wisdom. Amen.'
    ],

    'healthy-friendships' => [
        'title' => 'Building Healthy Friendships',
        'category' => 'Healthy Relationships',
        'pdf' => 'healthy-friendships.pdf',
        'introduction' => 'Friendship can influence how we think, behave and grow. Healthy friendships are built on respect, honesty, kindness and mutual encouragement.',
        'sections' => [
            [
                'heading' => '1. Choose Relationships That Encourage Growth',
                'content' => 'Good friends encourage you to make wise decisions, pursue positive goals and become a better person.',
                'verse' => 'Proverbs 13:20'
            ],
            [
                'heading' => '2. Practise Respect and Honesty',
                'content' => 'Healthy friendships require listening, truthfulness, kindness and respect for one another’s differences.',
                'verse' => 'Ephesians 4:25'
            ],
            [
                'heading' => '3. Understand Boundaries',
                'content' => 'You can care about people while still saying no to things that make you uncomfortable or go against your values. Healthy friends respect boundaries.',
                'verse' => 'Proverbs 4:23'
            ]
        ],
        'reflection' => 'What qualities do you value most in a friend? Are you also demonstrating those qualities?',
        'prayer' => 'Father, guide me towards healthy friendships. Help me become a good friend and give me wisdom to recognise relationships that encourage what is right. Amen.'
    ],

    'discovering-purpose' => [
        'title' => 'Discovering Your Gifts and Purpose',
        'category' => 'Purpose and Leadership',
        'pdf' => 'discovering-purpose.pdf',
        'introduction' => 'Discovering purpose is a journey of understanding your gifts, developing your abilities and finding meaningful ways to serve others.',
        'sections' => [
            [
                'heading' => '1. Recognise Your Gifts',
                'content' => 'Think about the things you enjoy, the abilities you have and the areas where others often appreciate your contribution.',
                'verse' => '1 Peter 4:10'
            ],
            [
                'heading' => '2. Develop Your Abilities',
                'content' => 'A gift becomes more useful when it is developed through learning, practice, discipline and patience.',
                'verse' => 'Proverbs 22:29'
            ],
            [
                'heading' => '3. Use Your Gifts to Serve Others',
                'content' => 'Purpose is not only about personal success. Your abilities can also encourage, support and make a positive difference in the lives of others.',
                'verse' => 'Galatians 5:13'
            ]
        ],
        'reflection' => 'What is one gift or ability you can develop and use to help someone else?',
        'prayer' => 'Lord, help me discover and develop the gifts You have given me. Guide me to use them with humility, wisdom and love. Amen.'
    ]

];

function escapeResource($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get and validate the requested resource.
$id = $_GET['id'] ?? '';

$resource = is_string($id)
    ? ($resources[$id] ?? null)
    : null;

if (!$resource) {
    http_response_code(404);
}

// Check whether the matching PDF exists.
$pdfUrl = '';
$pdfExists = false;

if ($resource) {
    $pdfFilename = basename($resource['pdf']);

    $pdfPath = __DIR__ . '/../assets/resources/pdfs/' . $pdfFilename;

    $pdfUrl = '../assets/resources/pdfs/' . rawurlencode($pdfFilename);

    $pdfExists = is_file($pdfPath);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $resource
            ? escapeResource($resource['title'])
            : 'Resource Not Found'; ?>
        | Foundation Raiser
    </title>

    <meta name="description" content="Explore faith, personal development, healthy relationships and purpose through Foundation Raiser learning resources.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/pages.css">

    <style>
        .reading-content {
            max-width: 850px;
            margin: auto;
        }

        .reading-article {
            margin-bottom: 40px;
        }

        .reading-article h2,
        .reflection-box h2,
        .prayer-box h2 {
            color: #203A31;
            margin-bottom: 15px;
        }

        .reading-article p,
        .reflection-box p,
        .prayer-box p {
            line-height: 1.85;
        }

        .scripture-note {
            background: #F5F3ED;
            border-left: 4px solid #D7C69B;
            padding: 15px 18px;
            margin-top: 18px;
            border-radius: 6px;
        }

        .reflection-box,
        .prayer-box {
            background: #F5F3ED;
            border: 1px solid #D7C69B;
            border-radius: 12px;
            padding: 25px;
        }

        .reading-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        @media(max-width: 600px) {
            .reading-actions {
                flex-direction: column;
            }

            .reading-actions a {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg bg-white px-3 px-lg-5 py-3">
    <div class="container">

        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="../index.php">
            <img src="../assets/images/logo.png" alt="Foundation Raiser logo" class="site-logo">
            <span>Foundation Raiser</span>
        </a>

        <a href="resource-library.php" class="btn btn-outline-success btn-sm">
            Back to Library
        </a>

    </div>
</nav>

<?php if ($resource): ?>

    <header class="inner-page-hero resources-hero">
        <div class="container">

            <p class="page-hero-note">
                <?php echo escapeResource($resource['category']); ?>
            </p>

            <h1><?php echo escapeResource($resource['title']); ?></h1>

            <p><?php echo escapeResource($resource['introduction']); ?></p>

        </div>
    </header>

    <section class="reading-section py-5">
        <div class="container py-4">

            <div class="reading-content">

                <?php foreach ($resource['sections'] as $section): ?>

                    <article class="reading-article">

                        <h2><?php echo escapeResource($section['heading']); ?></h2>

                        <p><?php echo escapeResource($section['content']); ?></p>

                        <div class="scripture-note">
                            <strong>Bible reading:</strong>
                            <?php echo escapeResource($section['verse']); ?>
                        </div>

                    </article>

                <?php endforeach; ?>

                <div class="reflection-box mt-5">
                    <h2>Take a Moment to Reflect</h2>
                    <p><?php echo escapeResource($resource['reflection']); ?></p>
                </div>

                <div class="prayer-box mt-4">
                    <h2>A Short Prayer</h2>
                    <p><?php echo escapeResource($resource['prayer']); ?></p>
                </div>

                <div class="reading-actions mt-5">

                    <a href="resource-library.php" class="btn btn-outline-success">
                        Explore More Resources
                    </a>

                    <?php if ($pdfExists): ?>

                        <a href="<?php echo escapeResource($pdfUrl); ?>"
                           target="_blank"
                           rel="noopener"
                           class="btn btn-brand">
                            View PDF
                        </a>

                        <a href="<?php echo escapeResource($pdfUrl); ?>"
                           download
                           class="btn btn-outline-success">
                            Download PDF
                        </a>

                    <?php else: ?>

                        <p class="text-danger">
                            The PDF for this resource is currently unavailable.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>
    </section>

<?php else: ?>

    <section class="py-5">
        <div class="container text-center">

            <h1>Resource Not Found</h1>

            <p>
                The learning material you requested could not be found.
                Please return to the learning library.
            </p>

            <a href="resource-library.php" class="btn btn-brand">
                Return to Library
            </a>

        </div>
    </section>

<?php endif; ?>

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
