
<?php
$pageTitle = 'Product Details | SurgiQo';

require_once __DIR__ . '/config/database.php';

$pdo = Database::connect();

$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    header('Location: /products.php');
    exit;
}

// Fetch product
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.slug = :slug
      AND p.status = 'published'
      AND c.status = 'active'
    LIMIT 1
");

$stmt->execute(['slug' => $slug]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found | SurgiQo';

    require_once __DIR__ . '/includes/header.php';

    echo '
        <section class="sq-not-found">
            <h1>Product Not Found</h1>
            <p>This product may no longer be available.</p>
            <a href="/products.php">Browse Products →</a>
        </section>
    ';

    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch product images
$imageStmt = $pdo->prepare("
    SELECT image_path, alt_text, is_primary
    FROM product_images
    WHERE product_id = :id
    ORDER BY is_primary DESC, sort_order ASC, id ASC
");

$imageStmt->execute(['id' => $product['id']]);
$images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch technical specifications
$specStmt = $pdo->prepare("
    SELECT specification_name, specification_value
    FROM product_specifications
    WHERE product_id = :id
    ORDER BY sort_order ASC, id ASC
");

$specStmt->execute(['id' => $product['id']]);
$specifications = $specStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch related products
$relatedStmt = $pdo->prepare("
    SELECT p.name, p.slug,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS product_image
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    WHERE p.category_id = :category_id
      AND p.status = 'published'
      AND c.status = 'active'
      AND p.id != :product_id
    ORDER BY p.featured DESC, p.id DESC
    LIMIT 4
");

$relatedStmt->execute([
    'category_id' => $product['category_id'],
    'product_id' => $product['id']
]);

$relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

// Image path helper
function detailImage($path) {
    if (empty($path)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return '/' . ltrim($path, '/');
}

// WhatsApp enquiry
$whatsappMessage =
    "Hello, I would like to request a quote for the following SurgiQo product:\n\n" .
    "Product: " . $product['name'] . "\n" .
    "Product Code: " . $product['product_code'] . "\n\n" .
    "Please share the quotation and further details. Thank you.";

$whatsappUrl = 'https://wa.me/923348703210?text=' . rawurlencode($whatsappMessage);

require_once __DIR__ . '/includes/header.php';
?>

<div class="sq-detail-page">

    <!-- BREADCRUMB -->
    <div class="sq-detail-breadcrumb">
        <a href="/">Home</a>
        <span>/</span>

        <a href="/products.php">Products</a>
        <span>/</span>

        <a href="/products.php?category=<?= urlencode($product['category_slug']) ?>">
            <?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>

        <span>/</span>

        <strong>
            <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
        </strong>
    </div>


    <!-- MAIN PRODUCT LAYOUT -->
    <section class="sq-detail-layout">

        <!-- LEFT COLUMN: IMAGES + PRODUCT OVERVIEW -->
        <div class="sq-gallery-column">

            <div class="sq-main-visual">

                <span class="sq-visual-brand">
                    SURGIQO / PRODUCT COLLECTION
                </span>

                <?php if (!empty($images)): ?>

                    <img
                        id="sqMainImage"
                        src="<?= htmlspecialchars(detailImage($images[0]['image_path']), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($images[0]['alt_text'] ?: $product['name'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                <?php else: ?>

                    <div class="sq-product-placeholder">
                        <span>S</span>
                        <small>SURGIQO</small>
                    </div>

                <?php endif; ?>

                <span class="sq-visual-index">
                    <?= str_pad(count($images), 2, '0', STR_PAD_LEFT) ?> IMAGES
                </span>

            </div>


            <!-- IMAGE THUMBNAILS -->
            <?php if (count($images) > 1): ?>

                <div class="sq-gallery-thumbnails">

                    <?php foreach ($images as $index => $image): ?>

                        <button
                            type="button"
                            class="sq-gallery-thumb <?= $index === 0 ? 'active' : '' ?>"
                            onclick="changeProductImage(this)"
                            data-image="<?= htmlspecialchars(detailImage($image['image_path']), ENT_QUOTES, 'UTF-8') ?>"
                            data-alt="<?= htmlspecialchars($image['alt_text'] ?: $product['name'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                            <img
                                src="<?= htmlspecialchars(detailImage($image['image_path']), ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($image['alt_text'] ?: $product['name'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                        </button>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- PRODUCT OVERVIEW: DIRECTLY BELOW IMAGES -->
            <?php if (!empty($product['description'])): ?>

                <div class="sq-detail-rule"></div>

                <div class="sq-detail-overview">

                    <span class="sq-detail-small-heading">
                        ABOUT THIS PRODUCT
                    </span>

                    <h2>Product Overview</h2>

                    <p>
                        <?= nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')) ?>
                    </p>

                </div>

            <?php endif; ?>

        </div>


        <!-- RIGHT COLUMN: PRODUCT INFORMATION -->
        <div class="sq-detail-information">

            <span class="sq-detail-kicker">
                <?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?>
            </span>

            <h1>
                <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
            </h1>


            <!-- PRODUCT CODE -->
            <div class="sq-detail-reference">

                <span>PRODUCT REFERENCE</span>

                <strong>
                    <?= htmlspecialchars($product['product_code'], ENT_QUOTES, 'UTF-8') ?>
                </strong>

            </div>


            <!-- SHORT DESCRIPTION -->
            <?php if (!empty($product['short_description'])): ?>

                <p class="sq-detail-summary">
                    <?= nl2br(htmlspecialchars($product['short_description'], ENT_QUOTES, 'UTF-8')) ?>
                </p>

            <?php endif; ?>


            <div class="sq-detail-rule"></div>


            <!-- KEY INFORMATION: BELOW PRODUCT NAME -->
            <?php if (!empty($product['material']) || !empty($product['dimensions'])): ?>

                <div class="sq-key-specifications">

                    <span class="sq-detail-small-heading">
                        KEY INFORMATION
                    </span>


                    <?php if (!empty($product['material'])): ?>

                        <div class="sq-key-spec-row">

                            <span>Material</span>

                            <strong>
                                <?= htmlspecialchars($product['material'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($product['dimensions'])): ?>

                        <div class="sq-key-spec-row">

                            <span>Dimensions</span>

                            <strong>
                                <?= htmlspecialchars($product['dimensions'], ENT_QUOTES, 'UTF-8') ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


            <!-- REQUEST A QUOTE -->
            <div class="sq-quote-panel">

                <div>

                    <span>PRODUCT ENQUIRIES</span>

                    <p>
                        Contact our team for pricing and further information.
                    </p>

                </div>

                <a
                    href="<?= htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="sq-quote-button"
                >
                    Request a Quote <span>↗</span>
                </a>

            </div>

        </div>

    </section>


    <!-- TECHNICAL SPECIFICATIONS -->
    <?php if (!empty($specifications)): ?>

        <section class="sq-technical-section">

            <div class="sq-technical-heading">

                <div>

                    <span class="sq-section-kicker">
                        PRODUCT INFORMATION
                    </span>

                    <h2>Technical Specifications</h2>

                </div>

                <span class="sq-technical-reference">
                    REF. <?= htmlspecialchars($product['product_code'], ENT_QUOTES, 'UTF-8') ?>
                </span>

            </div>


            <div class="sq-technical-table">

                <?php foreach ($specifications as $spec): ?>

                    <div class="sq-technical-row">

                        <span>
                            <?= htmlspecialchars($spec['specification_name'], ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <strong>
                            <?= htmlspecialchars($spec['specification_value'], ENT_QUOTES, 'UTF-8') ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- RELATED PRODUCTS -->
    <?php if (!empty($relatedProducts)): ?>

        <section class="sq-related-section">

            <div class="sq-related-heading">

                <div>

                    <span class="sq-section-kicker">
                        CONTINUE EXPLORING
                    </span>

                    <h2>Related Products</h2>

                </div>

                <a href="/products.php?category=<?= urlencode($product['category_slug']) ?>">
                    View Collection ↗
                </a>

            </div>


            <div class="sq-related-grid">

                <?php foreach ($relatedProducts as $related): ?>

                    <article class="sq-related-card">

                        <a
                            href="/product-detail.php?slug=<?= urlencode($related['slug']) ?>"
                            class="sq-related-image"
                        >

                            <?php if (!empty($related['product_image'])): ?>

                                <img
                                    src="<?= htmlspecialchars(detailImage($related['product_image']), ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($related['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="sq-product-placeholder">
                                    <span>S</span>
                                    <small>SURGIQO</small>
                                </div>

                            <?php endif; ?>

                        </a>


                        <div class="sq-related-info">

                            <h3>

                                <a href="/product-detail.php?slug=<?= urlencode($related['slug']) ?>">
                                    <?= htmlspecialchars($related['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>

                            </h3>

                            <a href="/product-detail.php?slug=<?= urlencode($related['slug']) ?>">
                                View Product ↗
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

</div>


<!-- PRODUCT IMAGE SWITCHING -->
<script>
function changeProductImage(button) {

    const mainImage = document.getElementById('sqMainImage');

    if (!mainImage) {
        return;
    }

    mainImage.src = button.dataset.image;
    mainImage.alt = button.dataset.alt;

    document.querySelectorAll('.sq-gallery-thumb').forEach(item => {
        item.classList.remove('active');
    });

    button.classList.add('active');
}
</script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
