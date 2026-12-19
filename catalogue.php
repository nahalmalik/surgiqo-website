
<?php
$pageTitle = 'Surgical Instrument Catalogues | SurgiQo';

require_once __DIR__ . '/config/database.php';

$pdo = Database::connect();

$stmt = $pdo->query("
    SELECT
        c.id AS category_id,
        c.name AS category_name,
        c.slug AS category_slug,
        c.description AS category_description,
        cat.id AS catalogue_id,
        cat.title AS catalogue_title,
        cat.file_path AS catalogue_file
    FROM categories c
    LEFT JOIN catalogues cat
        ON cat.category_id = c.id
        AND cat.status = 'active'
    WHERE c.status = 'active'
      AND c.parent_id IS NULL
    ORDER BY c.sort_order ASC, c.id ASC,
             cat.created_at DESC, cat.id DESC
");

$rows = $stmt->fetchAll();

$categories = [];

foreach ($rows as $row) {
    $id = $row['category_id'];

    if (!isset($categories[$id])) {
        $categories[$id] = [
            'name' => $row['category_name'],
            'slug' => $row['category_slug'],
            'description' => $row['category_description'],
            'catalogues' => []
        ];
    }

    if (!empty($row['catalogue_id'])) {
        $categories[$id]['catalogues'][] = [
            'title' => $row['catalogue_title'],
            'file' => $row['catalogue_file']
        ];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Catalogue Hero -->
<section class="catalogue-hero">
    <div class="container">
        <span class="catalogue-eyebrow">SURGIQO RESOURCES</span>
        <h1>Explore Our <span>Catalogues.</span></h1>
        <p>
            Browse our surgical instrument catalogues by specialty.
            Find the product information you need in one place.
        </p>
    </div>
</section>


<!-- Category Catalogues -->
<section class="catalogue-section">
    <div class="container">

        <div class="catalogue-heading">
            <div>
                <span class="catalogue-section-label">PRODUCT RESOURCES</span>
                <h2>Catalogues by Category</h2>
            </div>

            <span class="catalogue-count">
                <?= count($categories) ?> Categories
            </span>
        </div>


        <div class="catalogue-grid">

            <?php foreach ($categories as $category): ?>

                <article class="catalogue-card">

                    <div class="catalogue-card-top">
                        <span class="catalogue-card-icon">▤</span>

                        <?php if (!empty($category['catalogues'])): ?>
                            <span class="catalogue-status available">
                                Available
                            </span>
                        <?php else: ?>
                            <span class="catalogue-status unavailable">
                                Coming Soon
                            </span>
                        <?php endif; ?>
                    </div>


                    <h3>
                        <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($category['description'] ?? 'Explore our product range and instrument solutions.', ENT_QUOTES, 'UTF-8') ?>
                    </p>


                    <div class="catalogue-card-actions">

                        <?php if (!empty($category['catalogues'])): ?>

                            <?php foreach ($category['catalogues'] as $catalogue): ?>

                                <a
                                    href="/<?= htmlspecialchars(ltrim($catalogue['file'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="catalogue-action-btn catalogue-view-btn"
                                >
                                    <span>↓</span>
                                    <?= htmlspecialchars($catalogue['title'] ?: 'View Catalogue', ENT_QUOTES, 'UTF-8') ?>
                                </a>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <?php
                            $message = "Hello, I would like to request the SurgiQo catalogue for " . $category['name'] . ". Please share it with me. Thank you.";
                            $whatsappUrl = "https://wa.me/923348703210?text=" . rawurlencode($message);
                            ?>

                            <a
                                href="<?= htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="catalogue-action-btn catalogue-request-btn"
                            >
                                Request Catalogue <span>↗</span>
                            </a>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </div>
</section>


<!-- Contact Strip -->
<section class="catalogue-contact">
    <div class="container catalogue-contact-inner">
        <div>
            <span>NEED ASSISTANCE?</span>
            <h2>Looking for a specific catalogue?</h2>
            <p>Contact our team and we'll be happy to assist.</p>
        </div>

        <a
            href="https://wa.me/923348703210?text=Hello%2C%20I%20need%20help%20with%20SurgiQo%20product%20catalogues."
            target="_blank"
            rel="noopener noreferrer"
        >
            Chat on WhatsApp <span>↗</span>
        </a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
