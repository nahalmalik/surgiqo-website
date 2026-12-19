
<?php
$pageTitle = $pageTitle ?? 'SurgiQo | Precision You Can Trust';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SurgiQo delivers premium quality surgical instruments designed for precision, durability and reliability.">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="topbar">
    <div class="container topbar-inner">
        <span>Premium Surgical Instruments</span>
        <a href="mailto:info@surgiqopk.com">info@surgiqopk.com</a>
    </div>
</div>

<header class="site-header">
    <div class="container nav-container">

        <a href="/index.php" class="brand">
            <img
                src="/assets/images/surgiqo-logo.png"
                alt="SurgiQo"
                class="brand-logo"
            >
        </a>

        <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="/about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">About Us</a>

            <div class="nav-dropdown">
                <a href="/products.php" class="dropdown-trigger <?= in_array($currentPage, ['products.php', 'product-detail.php']) ? 'active' : '' ?>">
                    Products <span class="chevron">⌄</span>
                </a>

                <div class="mega-menu">
                    <div class="mega-intro">
                        <span class="eyebrow">OUR CATALOGUE</span>
                        <h3>Precision in every instrument.</h3>
                        <p>Explore surgical solutions designed around accuracy, reliability and performance.</p>
                        <a href="/products.php" class="text-link">Explore all products →</a>
                    </div>

                    <div class="mega-categories">
                        <a href="/products.php?category=laparoscopic-instruments">Laparoscopic Instruments</a>
                        <a href="/products.php?category=general-surgery-instruments">General Surgery Instruments</a>
                        <a href="/products.php?category=gynaecology-surgery-instruments">Gynaecology Surgery Instruments</a>
                        <a href="/products.php?category=orthopaedic-instruments">Orthopaedic Instruments</a>
                        <a href="/products.php?category=neurosurgery-instruments">Neurosurgery Instruments</a>
                        <a href="/products.php?category=urology-instruments">Urology Instruments</a>
                        <a href="/products.php?category=urology-disposables">Urology Disposables</a>
                    </div>
                </div>
            </div>

            <a href="/catalogue.php" class="<?= $currentPage === 'catalogue.php' ? 'active' : '' ?>">Catalogue</a>
            <a href="/contact.php" class="nav-contact">Contact Us</a>
        </nav>
    </div>
</header>

<main>
