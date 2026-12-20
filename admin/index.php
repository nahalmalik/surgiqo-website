
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdmin();

$pdo = Database::connect();

$stats = [
    'products' => (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'categories' => (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'catalogues' => (int) $pdo->query("SELECT COUNT(*) FROM catalogues WHERE status = 'active'")->fetchColumn(),
    'enquiries' => (int) $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn()
];

$recentEnquiries = $pdo->query(
    "SELECT id, name, email, subject, status, created_at
     FROM enquiries
     ORDER BY created_at DESC
     LIMIT 5"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | SurgiQo Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

<aside class="sidebar">


    <!-- Sidebar / Mobile Navbar -->
    <div class="mobile-admin-navbar">

        <div class="brand">
            <img src="../assets/images/surgiqo-logo.png" alt="SurgiQo Logo">
            <span>ADMINISTRATION PANEL</span>
        </div>

        <button
            class="mobile-menu-toggle"
            id="mobileMenuToggle"
            type="button"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="adminMobileNav"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

    </div>

    <!-- Navigation -->
    <nav id="adminMobileNav">
        <a class="active" href="index.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="categories.php">Categories</a>
        <a href="catalogues.php">Catalogues</a>
        <a href="enquiries.php">Enquiries</a>
        <a href="settings.php">Website Settings</a>
    </nav>

    <a class="logout" href="logout.php">Sign Out</a>

</aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') ?>.</p>
            </div>
            <span class="admin-label">Administrator</span>
        </header>

        <section class="quick-actions">
            <div class="section-intro">
                <div>
                    <h2>Quick Actions</h2>
                    <p>Manage your website content from one place.</p>
                </div>
            </div>

            <div class="action-grid">
                <a href="products.php?action=create" class="action-card">
                    <span class="action-icon">＋</span>
                    <span class="action-title">Add New Product</span>
                    <span class="action-description">Add a surgical product to your website.</span>
                    <span class="action-arrow">Add Product →</span>
                </a>

                <a href="catalogues.php?action=create" class="action-card">
                    <span class="action-icon">▤</span>
                    <span class="action-title">Add New Catalogue</span>
                    <span class="action-description">Upload and manage product catalogues.</span>
                    <span class="action-arrow">Add Catalogue →</span>
                </a>
            </div>
        </section>

        <section class="stats-section">
            <div class="section-intro">
                <div>
                    <h2>Website Overview</h2>
                    <p>A quick look at your website activity.</p>
                </div>
            </div>

            <div class="stats-grid">

                <div class="stat-card">
                    <span>Total Products</span>
                    <strong><?= $stats['products'] ?></strong>
                    <small>Products in your database</small>
                </div>

                <div class="stat-card">
                    <span>Categories</span>
                    <strong><?= $stats['categories'] ?></strong>
                    <small>Product categories</small>
                </div>

                <div class="stat-card">
                    <span>Active Catalogues</span>
                    <strong><?= $stats['catalogues'] ?></strong>
                    <small>Published catalogues</small>
                </div>

                <div class="stat-card">
                    <span>New Enquiries</span>
                    <strong><?= $stats['enquiries'] ?></strong>
                    <small>Awaiting your response</small>
                </div>

            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Recent Enquiries</h2>
                    <p>Latest messages received from customers.</p>
                </div>
                <a href="enquiries.php">View All →</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (!$recentEnquiries): ?>
                        <tr>
                            <td colspan="5">No enquiries received yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentEnquiries as $enquiry): ?>
                            <tr>
                                <td><?= htmlspecialchars($enquiry['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($enquiry['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($enquiry['subject'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="status-label">
                                        <?= htmlspecialchars(ucfirst($enquiry['status']), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($enquiry['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('mobileMenuToggle');
    const nav = document.getElementById('adminMobileNav');

    if (!toggle || !nav) return;

    toggle.addEventListener('click', function () {
        const isOpen = nav.classList.toggle('mobile-nav-open');

        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
});
</script>
</body>
</html>
