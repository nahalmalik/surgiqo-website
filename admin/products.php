
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdmin();

$pdo = Database::connect();
// Route product creation and editing to the product form
$requestedAction = $_GET['action'] ?? '';

if ($requestedAction === 'create') {
    header('Location: product-form.php');
    exit;
}

if ($requestedAction === 'edit') {
    $editId = (int) ($_GET['id'] ?? 0);

    if ($editId > 0) {
        header('Location: product-form.php?id=' . $editId);
        exit;
    }
}

function productImageUrl(?string $path): string
{
    if (empty($path)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return '../' . ltrim($path, '/');
}

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Statistics
$stats = [
    'total' => (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'published' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'published'")->fetchColumn(),
    'drafts' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'draft'")->fetchColumn(),
    'categories' => (int) $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'active'")->fetchColumn()
];

// Categories for filter
$categoryStmt = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY name ASC
");
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Filters
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.name LIKE :search OR p.product_code LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($categoryFilter !== '' && ctype_digit($categoryFilter)) {
    $where[] = "p.category_id = :category";
    $params['category'] = (int) $categoryFilter;
}

if (in_array($statusFilter, ['draft', 'published'], true)) {
    $where[] = "p.status = :status";
    $params['status'] = $statusFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total matching products
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM products p
    $whereSql
");
$countStmt->execute($params);

$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Product list
$productStmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.slug,
        p.product_code,
        p.short_description,
        p.featured,
        p.status,
        p.created_at,
        c.name AS category_name,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS product_image
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    $whereSql
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $productStmt->bindValue(
        ':' . $key,
        $value,
        $key === 'category' ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$productStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$productStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$productStmt->execute();

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// Preserve filters during pagination
$queryParams = $_GET;
unset($queryParams['page']);

$paginationUrl = function (int $targetPage) use ($queryParams): string {
    $queryParams['page'] = $targetPage;
    return '?' . http_build_query($queryParams);
};

$action = $_GET['action'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | SurgiQo Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">

    <style>
        .products-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .primary-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            background: linear-gradient(110deg, #8F3049, #76263C);
            color: #fff;
            border: 0;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .primary-button:hover {
            background: #76263C;
            color: #fff;
        }

        .filter-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 22px;
            box-shadow: var(--shadow);
        }

        .filter-form {
            display: grid;
            grid-template-columns: minmax(180px, 2fr) repeat(2, minmax(150px, 1fr)) auto auto;
            gap: 12px;
            align-items: end;
        }

        .filter-field label {
            display: block;
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
        }

        .filter-field input,
        .filter-field select {
            width: 100%;
            height: 43px;
            padding: 0 12px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: #fff;
            color: var(--text);
            font: inherit;
            font-size: 12px;
            outline: none;
        }

        .filter-field input:focus,
        .filter-field select:focus {
            border-color: var(--burgundy);
        }

        .filter-button,
        .reset-button {
            height: 43px;
            padding: 0 16px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .filter-button {
            border: 0;
            background: var(--navy);
            color: #fff;
        }

        .reset-button {
            border: 1px solid var(--border);
            color: var(--muted);
            background: #fff;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 230px;
        }

        .product-thumb {
            width: 54px;
            height: 54px;
            flex-shrink: 0;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #F8F9FB;
            object-fit: cover;
        }

        .product-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9AA6B2;
            font-size: 20px;
        }

        .product-name {
            color: var(--navy);
            font-weight: 700;
            font-size: 13px;
            white-space: normal;
            margin-bottom: 3px;
        }

        .product-code {
            color: var(--muted);
            font-size: 11px;
        }

        .product-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .product-status.published {
            background: #EAF3EE;
            color: #356B4B;
        }

        .product-status.draft {
            background: #F7EDF0;
            color: #8F3049;
        }

        .featured-tag {
            display: inline-block;
            margin-left: 5px;
            color: #8F3049;
            font-size: 10px;
            font-weight: 700;
        }

        .product-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .product-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--navy);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .product-actions a:hover {
            color: var(--burgundy);
            border-color: #D6A5B2;
            background: var(--soft-burgundy);
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-state h3 {
            color: var(--navy);
            font-size: 17px;
            margin-bottom: 7px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        .pagination-info {
            color: var(--muted);
            font-size: 12px;
        }

        .pagination-links {
            display: flex;
            gap: 6px;
        }

        .pagination-links a,
        .pagination-links span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 9px;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--navy);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .pagination-links .current {
            background: var(--navy);
            border-color: var(--navy);
            color: #fff;
        }

        .action-notice {
            background: var(--soft-burgundy);
            border: 1px solid #E9CDD5;
            color: var(--burgundy);
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        @media (max-width: 1000px) {
            .filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .products-toolbar {
                align-items: stretch;
            }

            .products-toolbar .primary-button {
                width: 100%;
            }

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }

            .filter-field:first-child {
                grid-column: 1 / -1;
            }

            .filter-button,
            .reset-button {
                width: 100%;
            }

            .product-info {
                min-width: 210px;
            }

            .panel {
                padding: 14px;
            }

            .pagination {
                align-items: flex-start;
                flex-direction: column;
            }
        }

/* Mobile Product Listing Cards */

@media (max-width: 650px) {

    .table-wrap {
        overflow: visible !important;
    }

    .table-wrap table,
    .table-wrap tbody {
        display: block;
        width: 100%;
    }

    .table-wrap thead {
        display: none;
    }

    .table-wrap tbody {
        display: grid;
        grid-template-columns: 1fr;
        gap: 13px;
    }

    .table-wrap tbody tr {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        padding: 15px;
        background: #fff;
        border: 1px solid #E5E9EF;
        border-radius: 11px;
        box-shadow: 0 3px 12px rgba(16,43,70,.045);
    }

    .table-wrap tbody td {
        display: block;
        min-width: 0;
        padding: 0;
        border: 0;
        font-size: 12px;
    }

    /* Product details */
    .table-wrap tbody td:first-child {
        grid-column: 1 / -1;
        padding-bottom: 12px;
        border-bottom: 1px solid #EDF0F3;
    }

    .product-info {
        min-width: 0;
        gap: 12px;
    }

    .product-thumb {
        width: 65px;
        height: 65px;
        border-radius: 9px;
    }

    .product-name {
        font-size: 13px;
        line-height: 1.5;
    }

    .product-code {
        font-size: 11px;
    }

    .featured-tag {
        display: block;
        margin: 4px 0 0;
    }

    /* Category */
    .table-wrap tbody td:nth-child(2)::before {
        content: "CATEGORY";
        display: block;
        margin-bottom: 6px;
        color: #8995A3;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .6px;
    }

    /* Status */
    .table-wrap tbody td:nth-child(3)::before {
        content: "STATUS";
        display: block;
        margin-bottom: 6px;
        color: #8995A3;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .6px;
    }

    /* Created date */
    .table-wrap tbody td:nth-child(4) {
        grid-column: 1;
        color: var(--muted);
        font-size: 11px;
    }

    .table-wrap tbody td:nth-child(4)::before {
        content: "CREATED";
        display: block;
        margin-bottom: 6px;
        color: #8995A3;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .6px;
    }

    /* Actions */
    .table-wrap tbody td:nth-child(5) {
        grid-column: 2;
        display: flex;
        justify-content: flex-end;
        align-items: flex-end;
    }

    .product-actions {
        gap: 8px;
    }

    .product-actions a {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        font-size: 15px;
        background: #F8F9FB;
    }

    .pagination {
        gap: 12px;
    }

    .pagination-info {
        font-size: 11px;
    }
}

    </style>
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">

        <div class="mobile-admin-navbar">
            <div class="brand">
                <img src="../assets/images/surgiqo-logo.png" alt="SurgiQo Logo">
            </div>

            <button class="mobile-menu-toggle"
                    id="mobileMenuToggle"
                    type="button"
                    aria-label="Toggle navigation"
                    aria-expanded="false"
                    aria-controls="adminMobileNav">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>

        <nav id="adminMobileNav">
            <a href="index.php">Dashboard</a>
            <a href="products.php" class="active">Products</a>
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
                <h1>Products</h1>
                <p>Manage your surgical product catalogue</p>
            </div>
        </header>

        <?php if ($action === 'create' || $action === 'edit'): ?>
            <div class="action-notice">
                The product creation and editing form will be added in the next step.
            </div>
        <?php endif; ?>

        <section class="stats-section">
            <div class="stats-grid">

                <div class="stat-card">
                    <span>Total Products</span>
                    <strong><?= $stats['total'] ?></strong>
                    <small>All products in your database</small>
                </div>

                <div class="stat-card">
                    <span>Published Products</span>
                    <strong><?= $stats['published'] ?></strong>
                    <small>Visible on the public website</small>
                </div>

                <div class="stat-card">
                    <span>Draft Products</span>
                    <strong><?= $stats['drafts'] ?></strong>
                    <small>Not visible to website visitors</small>
                </div>

                <div class="stat-card">
                    <span>Active Categories</span>
                    <strong><?= $stats['categories'] ?></strong>
                    <small>Available product categories</small>
                </div>

            </div>
        </section>

        <section class="products-section">

            <div class="products-toolbar">
                <div class="section-intro">
                    <h2>All Products</h2>
                    <p>Search, filter and manage your products.</p>
                </div>

                <a href="products.php?action=create" class="primary-button">
                    + Add New Product
                </a>
            </div>

            <div class="filter-panel">
                <form method="GET" action="products.php" class="filter-form">

                    <div class="filter-field">
                        <label for="search">Search Products</label>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            placeholder="Product name or code..."
                            value="<?= escapeHtml($search) ?>"
                        >
                    </div>

                    <div class="filter-field">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= $categoryFilter === (string) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= escapeHtml($category['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>
                                Published
                            </option>
                            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>
                                Draft
                            </option>
                        </select>
                    </div>

                    <button type="submit" class="filter-button">Apply Filters</button>
                    <a href="products.php" class="reset-button">Reset</a>

                </form>
            </div>

            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>Product Listing</h2>
                        <p><?= $totalProducts ?> matching product(s)</p>
                    </div>
                </div>

                <?php if (empty($products)): ?>

                    <div class="empty-state">
                        <h3>No Products Found</h3>
                        <p>Try changing your search or filters, or add a new product.</p>
                    </div>

                <?php else: ?>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($products as $product): ?>
                                    <tr>

                                        <td>
                                            <div class="product-info">

                                                <?php if (!empty($product['product_image'])): ?>
                                                    <img
                                                        class="product-thumb"
                                                        src="<?= escapeHtml(productImageUrl($product['product_image'])) ?>"
                                                        alt="<?= escapeHtml($product['name']) ?>"
                                                        loading="lazy"
                                                    >
                                                <?php else: ?>
                                                    <div class="product-thumb product-placeholder">
                                                        ◇
                                                    </div>
                                                <?php endif; ?>

                                                <div>
                                                    <div class="product-name">
                                                        <?= escapeHtml($product['name']) ?>

                                                        <?php if ((int) $product['featured'] === 1): ?>
                                                            <span class="featured-tag">FEATURED</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="product-code">
                                                        <?= escapeHtml($product['product_code']) ?>
                                                    </div>
                                                </div>

                                            </div>
                                        </td>

                                        <td><?= escapeHtml($product['category_name']) ?></td>

                                        <td>
                                            <span class="product-status <?= escapeHtml($product['status']) ?>">
                                                <?= escapeHtml($product['status']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= date('d M Y', strtotime($product['created_at'])) ?>
                                        </td>

                                        <td>
                                            <div class="product-actions">

                                                <a
                                                    href="../product-detail.php?slug=<?= rawurlencode($product['slug']) ?>"
                                                    target="_blank"
                                                    rel="noopener"
                                                    title="View product"
                                                    aria-label="View product"
                                                >↗</a>

                                                <a
                                                    href="products.php?action=edit&id=<?= (int) $product['id'] ?>"
                                                    title="Edit product"
                                                    aria-label="Edit product"
                                                >✎</a>

                                            </div>
                                        </td>

                                    </tr>
                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <div class="pagination">

                        <div class="pagination-info">
                            Showing <?= $totalProducts === 0 ? 0 : $offset + 1 ?>
                            to <?= min($offset + $perPage, $totalProducts) ?>
                            of <?= $totalProducts ?> products
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <div class="pagination-links">

                                <?php if ($page > 1): ?>
                                    <a href="<?= escapeHtml($paginationUrl($page - 1)) ?>">‹</a>
                                <?php endif; ?>

                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>

                                    <?php if ($i === $page): ?>
                                        <span class="current"><?= $i ?></span>
                                    <?php else: ?>
                                        <a href="<?= escapeHtml($paginationUrl($i)) ?>"><?= $i ?></a>
                                    <?php endif; ?>

                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="<?= escapeHtml($paginationUrl($page + 1)) ?>">›</a>
                                <?php endif; ?>

                            </div>
                        <?php endif; ?>

                    </div>

                <?php endif; ?>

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
