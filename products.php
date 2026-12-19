
<?php
$pageTitle = 'Our Products | SurgiQo';

require_once __DIR__ . '/config/database.php';

$pdo = Database::connect();

$search = trim($_GET['search'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');

$categoryStmt = $pdo->query("
    SELECT id, name, slug
    FROM categories
    WHERE status = 'active' AND parent_id IS NULL
    ORDER BY sort_order ASC, id ASC
");
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT p.id, p.name, p.slug, p.product_code,
           p.short_description, p.featured,
           c.name AS category_name, c.slug AS category_slug,
           (
               SELECT pi.image_path
               FROM product_images pi
               WHERE pi.product_id = p.id
               ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
               LIMIT 1
           ) AS product_image
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'published' AND c.status = 'active'
";

$params = [];

if ($selectedCategory !== '') {
    $sql .= " AND c.slug = :category";
    $params['category'] = $selectedCategory;
}

if ($search !== '') {
    $sql .= " AND (
        p.name LIKE :search
        OR p.product_code LIKE :search
        OR p.short_description LIKE :search
    )";
    $params['search'] = '%' . $search . '%';
}

$sql .= " ORDER BY p.featured DESC, p.created_at DESC, p.id DESC";

$productStmt = $pdo->prepare($sql);
$productStmt->execute($params);
$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

function productImage($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '/' . ltrim($path, '/');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="sq-products-hero">
    <div class="sq-products-hero-overlay"></div>
    <div class="sq-products-hero-content">
        <span class="sq-kicker">THE SURGIQO COLLECTION</span>
        <h1>Precision in Every<br><span>Instrument.</span></h1>
        <p>
            Discover surgical instruments developed around precision,
            reliability and the demands of modern surgical practice.
        </p>
        <a href="#sq-collection" class="sq-hero-link">
            Explore Collection <span>↓</span>
        </a>
    </div>
    <div class="sq-hero-side-label">SURGICAL INSTRUMENTS</div>
</section>

<section class="sq-products-main" id="sq-collection">
    <div class="sq-products-container">

        <div class="sq-products-intro">
            <div>
                <span class="sq-section-kicker">DISCOVER SURGIQO</span>
                <h2>Our Product Collection</h2>
                <p>Explore instruments across our specialist product categories.</p>
            </div>
            <div class="sq-products-total">
                <strong><?= count($products) ?></strong>
                <span>Products available</span>
            </div>
        </div>

        <form action="/products.php" method="GET" class="sq-filter-panel">
            <div class="sq-search-field">
                <span>⌕</span>
                <input
                    type="search"
                    name="search"
                    placeholder="Search by product name or code"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <select name="category" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= htmlspecialchars($category['slug'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $selectedCategory === $category['slug'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Find Products <span>→</span></button>

            <?php if ($search !== '' || $selectedCategory !== ''): ?>
                <a href="/products.php" class="sq-clear-filter">Clear</a>
            <?php endif; ?>
        </form>

        <nav class="sq-category-nav" aria-label="Product categories">
            <a href="/products.php"
               class="<?= $selectedCategory === '' ? 'active' : '' ?>">
                All Products
            </a>

            <?php foreach ($categories as $category): ?>
                <a
                    href="/products.php?category=<?= urlencode($category['slug']) ?>"
                    class="<?= $selectedCategory === $category['slug'] ? 'active' : '' ?>"
                >
                    <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!empty($products)): ?>

            <div class="sq-product-grid">
                <?php foreach ($products as $index => $product): ?>
                    <article class="sq-product-card">

                        <a
                            href="/product-detail.php?slug=<?= urlencode($product['slug']) ?>"
                            class="sq-product-visual"
                        >
                            <span class="sq-product-number">
                                <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                            </span>

                            <?php if (!empty($product['featured'])): ?>
                                <span class="sq-featured-label">FEATURED</span>
                            <?php endif; ?>

                            <?php if (!empty($product['product_image'])): ?>
                                <img
                                    src="<?= htmlspecialchars(productImage($product['product_image']), ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="sq-product-placeholder">
                                    <span>S</span>
                                    <small>SURGIQO</small>
                                </div>
                            <?php endif; ?>

                            <span class="sq-image-view">View Product ↗</span>
                        </a>

                        <div class="sq-product-information">
                            <span class="sq-product-category">
                                <?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <h3>
                                <a href="/product-detail.php?slug=<?= urlencode($product['slug']) ?>">
                                    <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>

                            <p>
                                <?= htmlspecialchars(
                                    $product['short_description'] ?: 'Explore product details and specifications.',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <div class="sq-product-bottom">
                                <span>
                                    REF. <?= htmlspecialchars($product['product_code'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <a href="/product-detail.php?slug=<?= urlencode($product['slug']) ?>">
                                    Discover <span>↗</span>
                                </a>
                            </div>
                        </div>

                    </article>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <div class="sq-empty-state">
                <span>⌕</span>
                <h3>No Products Found</h3>
                <p>Try a different search term or browse our complete collection.</p>
                <a href="/products.php">Explore All Products →</a>
            </div>

        <?php endif; ?>

    </div>
</section>

<section class="sq-products-cta">
    <div>
        <span class="sq-section-kicker">NEED ASSISTANCE?</span>
        <h2>Looking for the right instrument?</h2>
        <p>Our team is available to assist with product enquiries and information.</p>
    </div>
    <a href="/contact.php">Contact Our Team <span>↗</span></a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
