
<?php
$pageTitle = 'SurgiQo | Premium Surgical Instruments';

require_once __DIR__ . '/config/database.php';

$pdo = Database::connect();

$stmt = $pdo->query("
    SELECT
        c.id,
        c.name,
        c.slug,
        c.description,
        c.image,
        (
            SELECT cat.file_path
            FROM catalogues cat
            WHERE cat.category_id = c.id
              AND cat.status = 'active'
            ORDER BY cat.created_at DESC, cat.id DESC
            LIMIT 1
        ) AS catalogue_file
    FROM categories c
    WHERE c.status = 'active'
      AND c.parent_id IS NULL
    ORDER BY c.sort_order ASC, c.id ASC
");

$categories = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Opening splash screen -->

<!-- Opening splash screen -->
<div class="site-preloader" id="sitePreloader">
    <div class="preloader-brand">
        <img
            src="/assets/images/surgiqo-logo.png"
            alt="SurgiQo"
            class="preloader-logo"
        >
    </div>
    <span class="preloader-line"></span>
</div>


<!-- Hero -->
<section class="home-hero">
    <div class="hero-background"></div>

    <div class="container home-hero-inner">
        <div class="home-hero-content">

            <span class="home-kicker">
                <span></span> PREMIUM SURGICAL INSTRUMENTS
            </span>

            <h1>
                Precision in Every Detail.
                <span>Confidence in Every Procedure.</span>
            </h1>

            <p>
                Discover quality surgical instruments engineered for accuracy,
                reliability and performance across a range of surgical specialties.
            </p>

            <div class="home-hero-actions">
                <a href="/products.php" class="oxygen-btn oxygen-btn-primary">
                    Explore Products <span>→</span>
                </a>

                <a href="/contact.php" class="oxygen-btn oxygen-btn-outline">
                    Get Consultation
                </a>
            </div>

            <div class="hero-proof">
                <div>
                    <strong>Precision</strong>
                    <span>Focused design</span>
                </div>

                <div>
                    <strong>Reliability</strong>
                    <span>Quality commitment</span>
                </div>

                <div>
                    <strong>Worldwide</strong>
                    <span>Shipping support</span>
                </div>
            </div>

        </div>

        <div class="home-hero-visual">

            <div class="hero-photo">
                <img
    src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQY8byCJerz4ZDMspdyuyPUCKNssxrTS5cCq0UHCi5_jTpctSRfKcNQDsdF&amp;s=10"
    alt="SurgiQo surgical instruments"
>
            </div>

            <div class="hero-image-label">
                <span class="label-symbol">✳</span>

                <div>
                    <strong>Designed for Precision</strong>
                    <small>Quality-driven instrument solutions</small>
                </div>
            </div>

            <div class="hero-roundel">
                <span>PRECISION</span>
                <strong>SQ</strong>
                <span>YOU CAN TRUST</span>
            </div>

        </div>
    </div>

    <a href="#product-categories" class="hero-scroll">
        <span></span> SCROLL TO EXPLORE
    </a>
</section>


<!-- Product Categories -->
<section class="home-categories" id="product-categories">

    <div class="container">

        <div class="home-section-heading">

            <div>
                <span class="section-kicker">DISCOVER SURGIQO</span>

                <h2>
                    Solutions Across <span>Surgical Specialties</span>
                </h2>

                <p>
                    Explore our range of surgical instruments and accessories,
                    organized around the needs of different specialties.
                </p>
            </div>

            <a href="/products.php" class="section-view-link">
                View all products <span>↗</span>
            </a>

        </div>


        <div class="oxygen-category-grid">

            <?php foreach ($categories as $index => $category): ?>

                <article class="oxygen-category-card">

                    <!-- Category image and information -->
                    <a
                        href="/products.php?category=<?= urlencode($category['slug']) ?>"
                        class="category-card-main"
                    >

                        <div class="category-image">

                            <?php if (!empty($category['image'])): ?>
                                <img
                                    src="<?= htmlspecialchars($category['image'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php endif; ?>

                            <span class="category-index">
                                <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                            </span>

                            <span class="category-image-arrow">↗</span>

                        </div>

                        <div class="category-info">

                            <h3>
                                <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </p>

                        </div>

                    </a>


                    <!-- Category action buttons -->
                    <div class="category-card-actions">

    <a href="/products.php?category=<?= urlencode($category['slug']) ?>"
       class="category-btn category-btn-products">
        View Products <span>→</span>
    </a>

    <?php if (!empty($category['catalogue_file'])): ?>
        <a href="/<?= htmlspecialchars(ltrim($category['catalogue_file'], '/'), ENT_QUOTES, 'UTF-8') ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="category-btn category-btn-catalogue">
            View Catalogue <span>↗</span>
        </a>
    <?php else: ?>
        <span class="category-btn category-btn-disabled" title="Catalogue coming soon">
            View Catalogue
        </span>
    <?php endif; ?>

</div>

                </article>

            <?php endforeach; ?>

        </div>

    </div>
</section>


<!-- SURGIQO ABOUT SECTION -->
<section class="sq-about">

    <div class="sq-about-bg"></div>

    <div class="container sq-about-container">

        <div class="sq-about-heading">

            <span class="sq-about-kicker">WHO WE ARE</span>

            <h2>
                Built on Experience.<br>
                <span>Driven by Precision.</span>
            </h2>

            <div class="sq-about-line"></div>

        </div>


        <div class="sq-about-description">

            <p>
                SurgiQo designs, develops and markets premium surgical
                instruments and accessories for minimally invasive surgery.
                Combining years of industry experience with skilled
                craftsmanship and engineering, we focus on accuracy,
                durability and reliability in every instrument.
            </p>

            <p>
                Together with experienced marketing professionals, we
                support the evolving needs of advanced minimally invasive
                surgery, helping improve patient safety and procedure efficiency.
            </p>

            <a href="/about.php" class="sq-about-link">
                Discover SurgiQo <span>→</span>
            </a>

        </div>


        <div class="sq-about-pillars">

            <div class="sq-pillar">

                <span class="sq-pillar-number">01</span>

                <h3>Our Mission</h3>

                <p>
                    To provide innovative solutions that enhance the
                    efficiency and safety of instruments designed for
                    various surgical procedures.
                </p>

            </div>


            <div class="sq-pillar">

                <span class="sq-pillar-number">02</span>

                <h3>Our Vision</h3>

                <p>
                    To make SurgiQo the world's safest, most ergonomic
                    and affordable single-use and reusable laparoscopic
                    instrument option, delivering a satisfactory
                    surgical experience.
                </p>

            </div>

        </div>

    </div>
</section>


<!-- Why Choose Us (currently disabled) -->
<!--
<section class="home-benefits">
    <div class="container">
        <div class="benefits-heading">
            <span class="section-kicker">THE SURGIQO DIFFERENCE</span>
            <h2>Why Choose <span>SurgiQo?</span></h2>
            <p>
                A commitment to quality, precision and dependable service.
            </p>
        </div>

        <div class="benefit-grid">
            <article class="benefit-card">
                <span class="benefit-icon">✧</span>
                <h3>Quality Focus</h3>
                <p>
                    A strong commitment to quality throughout our instrument
                    development and manufacturing approach.
                </p>
            </article>

            <article class="benefit-card">
                <span class="benefit-icon">⌁</span>
                <h3>Precision Engineering</h3>
                <p>
                    Instrument solutions designed with attention to accuracy,
                    usability and performance.
                </p>
            </article>

            <article class="benefit-card">
                <span class="benefit-icon">✚</span>
                <h3>Surgical Expertise</h3>
                <p>
                    Product solutions covering multiple surgical specialties
                    and applications.
                </p>
            </article>

            <article class="benefit-card">
                <span class="benefit-icon">◇</span>
                <h3>Reliable Solutions</h3>
                <p>
                    Durable and dependable instruments developed to support
                    professional surgical requirements.
                </p>
            </article>

            <article class="benefit-card">
                <span class="benefit-icon">◎</span>
                <h3>Customer Support</h3>
                <p>
                    Responsive assistance to help customers discuss their
                    product and service requirements.
                </p>
            </article>

            <article class="benefit-card">
                <span class="benefit-icon">↗</span>
                <h3>Global Reach</h3>
                <p>
                    Shipping support for customers and partners in international
                    markets.
                </p>
            </article>
        </div>
    </div>
</section>
-->


<!-- CTA -->
<section class="home-cta">

    <div class="container">

        <div class="home-cta-inner">

            <div>

                <span class="section-kicker section-kicker-light">
                    LET'S CONNECT
                </span>

                <h2>
                    Ready to find the right instrument solutions?
                </h2>

                <p>
                    Talk to our team about your surgical instrument requirements.
                </p>

            </div>


            <div class="home-cta-actions">

                <a href="#product-categories" class="oxygen-btn oxygen-btn-white">
                    Explore Catalogues
                </a>

                <a href="/contact.php" class="oxygen-btn oxygen-btn-transparent">
                    Contact SurgiQo
                </a>

            </div>

        </div>

    </div>
</section>


<!-- Preloader Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const preloader = document.getElementById('sitePreloader');

    if (!preloader) return;

    window.setTimeout(function () {

        preloader.classList.add('preloader-hidden');

        window.setTimeout(function () {
            preloader.remove();
        }, 500);

    }, 850);

});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
