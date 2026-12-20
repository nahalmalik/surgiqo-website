
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/product-functions.php';

requireAdmin();

$pdo = Database::connect();

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$error = '';
$success = '';

$product = [
    'name' => '',
    'category_id' => '',
    'product_code' => '',
    'short_description' => '',
    'description' => '',
    'dimensions' => '',
    'material' => '',
    'featured' => 0,
    'status' => 'draft'
];

$images = [];
$specifications = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $existingProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingProduct) {
        http_response_code(404);
        exit('Product not found.');
    }

    $product = $existingProduct;

    $stmt = $pdo->prepare("
        SELECT * FROM product_images
        WHERE product_id = ?
        ORDER BY is_primary DESC, sort_order ASC, id ASC
    ");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT * FROM product_specifications
        WHERE product_id = ?
        ORDER BY sort_order ASC
    ");
    $stmt->execute([$id]);
    $specifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$categoryStmt = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
");
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verifyAdminCsrf()) {
            throw new RuntimeException('Security verification failed. Refresh the page and try again.');
        }

        $product['name'] = trim($_POST['name'] ?? '');
        $product['category_id'] = (int) ($_POST['category_id'] ?? 0);
        $product['product_code'] = trim($_POST['product_code'] ?? '');
        $product['short_description'] = trim($_POST['short_description'] ?? '');
        $product['description'] = trim($_POST['description'] ?? '');
        $product['dimensions'] = trim($_POST['dimensions'] ?? '');
        $product['material'] = trim($_POST['material'] ?? '');
        $product['featured'] = isset($_POST['featured']) ? 1 : 0;
        $product['status'] = $_POST['status'] ?? 'draft';

        if ($product['name'] === '' || $product['product_code'] === '' || !$product['category_id']) {
            throw new RuntimeException('Product name, product code and category are required.');
        }

        if (!in_array($product['status'], ['draft', 'published'], true)) {
            throw new RuntimeException('Invalid product status.');
        }

        $categoryCheck = $pdo->prepare("
            SELECT COUNT(*) FROM categories
            WHERE id = ? AND status = 'active'
        ");
        $categoryCheck->execute([$product['category_id']]);

        if (!$categoryCheck->fetchColumn()) {
            throw new RuntimeException('Please select a valid active category.');
        }

        // Check unique product code
        $codeCheck = $pdo->prepare("
            SELECT id FROM products
            WHERE product_code = ? AND id != ?
        ");
        $codeCheck->execute([$product['product_code'], $id]);

        if ($codeCheck->fetch()) {
            throw new RuntimeException('This product code is already in use.');
        }

        // Generate a unique slug
        $baseSlug = generateProductSlug($product['name']);

        if ($baseSlug === '') {
            throw new RuntimeException('Please enter a valid product name.');
        }

        $slug = $baseSlug;
        $counter = 2;

        while (true) {
            $slugCheck = $pdo->prepare("
                SELECT id FROM products
                WHERE slug = ? AND id != ?
            ");
            $slugCheck->execute([$slug, $id]);

            if (!$slugCheck->fetch()) {
                break;
            }

            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        // Validate specification rows
        $specNames = $_POST['specification_name'] ?? [];
        $specValues = $_POST['specification_value'] ?? [];

        if (!is_array($specNames) || !is_array($specValues)) {
            throw new RuntimeException('Invalid specification data.');
        }

        $cleanSpecifications = [];

        foreach ($specNames as $index => $specName) {
            $specName = trim((string) $specName);
            $specValue = trim((string) ($specValues[$index] ?? ''));

            if ($specName !== '' && $specValue !== '') {
                $cleanSpecifications[] = [
                    'name' => $specName,
                    'value' => $specValue
                ];
            } elseif ($specName !== '' || $specValue !== '') {
                throw new RuntimeException('Complete both fields for every specification.');
            }
        }

        // Validate uploaded image count and file errors
        $uploadedFiles = [];
        $fileCount = isset($_FILES['images']['name'])
            ? count($_FILES['images']['name'])
            : 0;

        if ($fileCount > 10) {
            throw new RuntimeException('You can upload a maximum of 10 images at once.');
        }

        for ($i = 0; $i < $fileCount; $i++) {
            $file = [
                'name' => $_FILES['images']['name'][$i],
                'type' => $_FILES['images']['type'][$i],
                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                'error' => $_FILES['images']['error'][$i],
                'size' => $_FILES['images']['size'][$i]
            ];

            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $uploadedFiles[] = [
                'file' => $file,
                'index' => $i
            ];
        }

        $savedFiles = [];

        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $stmt = $pdo->prepare("
                    UPDATE products SET
                        category_id = ?,
                        name = ?,
                        slug = ?,
                        product_code = ?,
                        short_description = ?,
                        description = ?,
                        dimensions = ?,
                        material = ?,
                        featured = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $product['category_id'],
                    $product['name'],
                    $slug,
                    $product['product_code'],
                    $product['short_description'],
                    $product['description'],
                    $product['dimensions'],
                    $product['material'],
                    $product['featured'],
                    $product['status'],
                    $id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO products (
                        category_id, name, slug, product_code,
                        short_description, description, dimensions,
                        material, featured, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $product['category_id'],
                    $product['name'],
                    $slug,
                    $product['product_code'],
                    $product['short_description'],
                    $product['description'],
                    $product['dimensions'],
                    $product['material'],
                    $product['featured'],
                    $product['status']
                ]);

                $id = (int) $pdo->lastInsertId();
            }

            // Remove selected existing images
            $removeImages = $_POST['remove_images'] ?? [];

            if (!is_array($removeImages)) {
                $removeImages = [];
            }

            $removeImages = array_values(array_filter(
                array_map('intval', $removeImages),
                fn($imageId) => $imageId > 0
            ));

            $removedPaths = [];

            if ($removeImages) {
                $placeholders = implode(',', array_fill(0, count($removeImages), '?'));

                $removeStmt = $pdo->prepare("
                    SELECT id, image_path
                    FROM product_images
                    WHERE product_id = ? AND id IN ($placeholders)
                ");
                $removeStmt->execute(array_merge([$id], $removeImages));
                $removedPaths = $removeStmt->fetchAll(PDO::FETCH_ASSOC);

                $deleteStmt = $pdo->prepare("
                    DELETE FROM product_images
                    WHERE product_id = ? AND id IN ($placeholders)
                ");
                $deleteStmt->execute(array_merge([$id], $removeImages));
            }

            // Upload new images
            foreach ($uploadedFiles as $upload) {
                $path = uploadProductImage($upload['file']);
                $savedFiles[] = $path;

                $stmt = $pdo->prepare("
                    INSERT INTO product_images
                    (product_id, image_path, alt_text, is_primary, sort_order)
                    VALUES (?, ?, ?, 0, ?)
                ");

                $stmt->execute([
                    $id,
                    $path,
                    $product['name'],
                    count($images) + count($savedFiles)
                ]);
            }

            // Choose primary image
            $primaryImage = $_POST['primary_image'] ?? '';

            $allImagesStmt = $pdo->prepare("
                SELECT id FROM product_images
                WHERE product_id = ?
                ORDER BY sort_order ASC, id ASC
            ");
            $allImagesStmt->execute([$id]);
            $allImageIds = array_map('intval', $allImagesStmt->fetchAll(PDO::FETCH_COLUMN));

            $primaryId = 0;

            if (str_starts_with((string) $primaryImage, 'existing-')) {
                $candidate = (int) substr($primaryImage, 9);

                if (in_array($candidate, $allImageIds, true)) {
                    $primaryId = $candidate;
                }
            } elseif (str_starts_with((string) $primaryImage, 'new-')) {
                $newIndex = (int) substr($primaryImage, 4);
                $newUpload = $pdo->prepare("
                    SELECT id FROM product_images
                    WHERE product_id = ?
                    ORDER BY id DESC
                    LIMIT 1 OFFSET ?
                ");
                $newUpload->execute([$id, count($savedFiles) - 1 - $newIndex]);
                $candidate = (int) $newUpload->fetchColumn();

                if (in_array($candidate, $allImageIds, true)) {
                    $primaryId = $candidate;
                }
            }

            if (!$primaryId && $allImageIds) {
                $primaryId = $allImageIds[0];
            }

            $pdo->prepare("
                UPDATE product_images
                SET is_primary = 0
                WHERE product_id = ?
            ")->execute([$id]);

            if ($primaryId) {
                $pdo->prepare("
                    UPDATE product_images
                    SET is_primary = 1
                    WHERE id = ? AND product_id = ?
                ")->execute([$primaryId, $id]);
            }

            // Replace specifications
            $pdo->prepare("
                DELETE FROM product_specifications
                WHERE product_id = ?
            ")->execute([$id]);

            $specStmt = $pdo->prepare("
                INSERT INTO product_specifications
                (product_id, specification_name, specification_value, sort_order)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($cleanSpecifications as $index => $spec) {
                $specStmt->execute([
                    $id,
                    $spec['name'],
                    $spec['value'],
                    $index
                ]);
            }

            $pdo->commit();

            // Delete removed image files after successful database commit
            foreach ($removedPaths as $removed) {
                $oldPath = dirname(__DIR__) . '/' . ltrim($removed['image_path'], '/');

                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            header('Location: products.php?success=' . ($isEdit ? 'updated' : 'created'));
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($savedFiles as $savedFile) {
                $filePath = dirname(__DIR__) . '/' . ltrim($savedFile, '/');

                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }

            throw $e;
        }

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isEdit) {
    // Keep the submitted values visible if validation fails.
    $imagesStmt = $pdo->prepare("
        SELECT * FROM product_images
        WHERE product_id = ?
        ORDER BY is_primary DESC, sort_order ASC, id ASC
    ");
    $imagesStmt->execute([$id]);
    $images = $imagesStmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $specifications = [];

    foreach (($_POST['specification_name'] ?? []) as $index => $name) {
        $specifications[] = [
            'specification_name' => $name,
            'specification_value' => $_POST['specification_value'][$index] ?? ''
        ];
    }
}

if (!$specifications) {
    $specifications = [
        ['specification_name' => '', 'specification_value' => '']
    ];
}

$csrfToken = adminCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Product' : 'Add Product' ?> | SurgiQo Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">

    <style>
     
/* Product Form - Premium SurgiQo Design */

.form-section {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 26px;
    margin-bottom: 22px;
    box-shadow: var(--shadow);
}

.form-section h2 {
    color: var(--navy);
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 6px;
}

.form-section > p {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 24px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.form-field.full {
    grid-column: 1 / -1;
}

.form-field label {
    display: block;
    color: var(--navy);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-field input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.form-field select,
.form-field textarea {
    width: 100%;
    min-height: 45px;
    padding: 12px 14px;
    border: 1px solid #DCE2E8;
    border-radius: 8px;
    color: var(--text);
    background: #fff;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.form-field input:focus,
.form-field select:focus,
.form-field textarea:focus {
    border-color: var(--burgundy);
    box-shadow: 0 0 0 3px rgba(143,48,73,.09);
}

.form-field textarea {
    min-height: 125px;
    resize: vertical;
}

.form-field small {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-top: 7px;
}

.form-check {
    display: flex !important;
    align-items: center;
    gap: 10px;
    padding: 13px 15px;
    background: #FAF7F8;
    border: 1px solid #EBDDE1;
    border-radius: 8px;
    cursor: pointer;
}

.form-check input {
    width: 17px;
    height: 17px;
    accent-color: var(--burgundy);
}

.image-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
    gap: 14px;
}

.image-item {
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 11px;
    background: #fff;
    transition: border-color .2s, box-shadow .2s;
}

.image-item:hover {
    border-color: #D6A5B2;
    box-shadow: 0 4px 14px rgba(16,43,70,.07);
}

.image-item img {
    width: 100%;
    height: 120px;
    object-fit: cover;
    border-radius: 7px;
    margin-bottom: 10px;
}

.image-item label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 11px;
    margin: 8px 0;
    color: var(--text);
    cursor: pointer;
}

.image-item input {
    accent-color: var(--burgundy);
}

.spec-row {
    display: grid;
    grid-template-columns: 1fr 1fr 42px;
    gap: 10px;
    margin-bottom: 11px;
}

.spec-row input {
    width: 100%;
    min-width: 0;
    height: 44px;
    padding: 10px 13px;
    border: 1px solid #DCE2E8;
    border-radius: 8px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
}

.spec-row input:focus {
    border-color: var(--burgundy);
    box-shadow: 0 0 0 3px rgba(143,48,73,.09);
}

.remove-spec {
    width: 42px;
    border: 1px solid #EBDDE1;
    border-radius: 8px;
    background: #FAF5F6;
    color: var(--burgundy);
    cursor: pointer;
    font-size: 20px;
}

.remove-spec:hover {
    background: var(--burgundy);
    color: #fff;
}

.secondary-button {
    min-height: 41px;
    padding: 10px 16px;
    border: 1px solid #DCE2E8;
    border-radius: 8px;
    background: #fff;
    color: var(--navy);
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: .2s;
}

.secondary-button:hover {
    border-color: var(--burgundy);
    color: var(--burgundy);
    background: #FAF5F6;
}

/* Create / Save Button */
.primary-button {
    min-height: 45px;
    padding: 12px 23px;
    border: 1px solid #8F3049;
    border-radius: 8px;
    background: linear-gradient(110deg, #8F3049, #76263C);
    color: #fff !important;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(143,48,73,.16);
    transition: transform .2s, box-shadow .2s;
}

.primary-button:hover {
    background: linear-gradient(110deg, #76263C, #5F1D30);
    color: #fff !important;
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(143,48,73,.23);
}

.form-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-top: 25px;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.form-error {
    padding: 14px 17px;
    margin-bottom: 20px;
    border-radius: 8px;
    background: #FCEEEF;
    border: 1px solid #F1CCD2;
    color: #9B293B;
    font-size: 13px;
}

@media(max-width: 650px) {
    .form-section {
        padding: 17px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .form-field.full {
        grid-column: auto;
    }

    .spec-row {
        grid-template-columns: minmax(0,1fr) minmax(0,1fr) 35px;
        gap: 6px;
    }

    .remove-spec {
        width: 35px;
    }

    .form-actions {
        flex-direction: column-reverse;
        align-items: stretch;
        padding: 15px;
    }

    .form-actions > * {
        width: 100%;
        justify-content: center;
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

            <button class="mobile-menu-toggle" id="mobileMenuToggle"
                    type="button" aria-label="Toggle navigation"
                    aria-expanded="false" aria-controls="adminMobileNav">
                <span></span><span></span><span></span>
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
                <h1><?= $isEdit ? 'Edit Product' : 'Add New Product' ?></h1>
                <p><?= $isEdit ? 'Update your product information' : 'Add a product to your SurgiQo catalogue' ?></p>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="form-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="productForm">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">

            <section class="form-section">
                <h2>Basic Information</h2>
                <p>Enter the product name, category and identification details.</p>

                <div class="form-grid">

                    <div class="form-field">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" maxlength="200"
                               value="<?= h($product['name']) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="product_code">Product Code *</label>
                        <input type="text" id="product_code" name="product_code"
                               maxlength="80" value="<?= h($product['product_code']) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"
                                    <?= (string) $product['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                                    <?= h($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="status">Publishing Status</label>
                        <select id="status" name="status">
                            <option value="draft" <?= $product['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="published" <?= $product['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="short_description">Short Description</label>
                        <textarea id="short_description" name="short_description"
                                  maxlength="500"><?= h($product['short_description']) ?></textarea>
                        <small>Maximum 500 characters.</small>
                    </div>

                    <div class="form-field full">
                        <label for="description">Full Product Description</label>
                        <textarea id="description" name="description"><?= h($product['description']) ?></textarea>
                    </div>

                    <div class="form-field">
                        <label for="material">Material</label>
                        <input type="text" id="material" name="material" maxlength="150"
                               value="<?= h($product['material']) ?>">
                    </div>

                    <div class="form-field">
                        <label for="dimensions">Dimensions / Size</label>
                        <input type="text" id="dimensions" name="dimensions" maxlength="150"
                               value="<?= h($product['dimensions']) ?>">
                    </div>

                    <div class="form-field full">
                        <label class="form-check">
                            <input type="checkbox" name="featured" value="1"
                                <?= (int) $product['featured'] === 1 ? 'checked' : '' ?>>
                            Mark as Featured Product
                        </label>
                    </div>

                </div>
            </section>

            <section class="form-section">
                <h2>Product Images</h2>
                <p>Upload JPG, PNG or WebP images. Maximum 5 MB per image.</p>

                <?php if ($images): ?>
                    <div class="image-grid" style="margin-bottom:20px;">
                        <?php foreach ($images as $image): ?>
                            <div class="image-item">
                                <img src="../<?= h(ltrim($image['image_path'], '/')) ?>"
                                     alt="<?= h($image['alt_text'] ?: $product['name']) ?>">

                                <label>
                                    <input type="radio" name="primary_image"
                                           value="existing-<?= (int) $image['id'] ?>"
                                        <?= (int) $image['is_primary'] === 1 ? 'checked' : '' ?>>
                                    Primary image
                                </label>

                                <label>
                                    <input type="checkbox" name="remove_images[]"
                                           value="<?= (int) $image['id'] ?>">
                                    Remove image
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="form-field">
                    <label for="images">Upload Additional Images</label>
                    <input type="file" id="images" name="images[]"
                           accept="image/jpeg,image/png,image/webp" multiple>
                    <small>You can select up to 10 images per upload.</small>
                </div>

                <div id="newImagePrimary"></div>
                <div id="imagePreview" class="image-grid" style="margin-top:15px;"></div>
            </section>

            <section class="form-section">
                <h2>Technical Specifications</h2>
                <p>Add product-specific technical details.</p>

                <div id="specificationRows">
                    <?php foreach ($specifications as $spec): ?>
                        <div class="spec-row">
                            <input type="text" name="specification_name[]"
                                   placeholder="Specification name"
                                   value="<?= h($spec['specification_name']) ?>">

                            <input type="text" name="specification_value[]"
                                   placeholder="Specification value"
                                   value="<?= h($spec['specification_value']) ?>">

                            <button type="button" class="remove-spec" aria-label="Remove specification">×</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" class="secondary-button" id="addSpecification">
                    + Add Specification
                </button>
            </section>

            <div class="form-actions">
                <a href="products.php" class="secondary-button">Cancel</a>

                <button type="submit" class="primary-button">
                    <?= $isEdit ? 'Save Product Changes' : 'Create Product' ?>
                </button>
            </div>

        </form>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('mobileMenuToggle');
    const nav = document.getElementById('adminMobileNav');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            const open = nav.classList.toggle('mobile-nav-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    const rows = document.getElementById('specificationRows');

    document.getElementById('addSpecification').addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'spec-row';

        row.innerHTML = `
            <input type="text" name="specification_name[]" placeholder="Specification name">
            <input type="text" name="specification_value[]" placeholder="Specification value">
            <button type="button" class="remove-spec" aria-label="Remove specification">×</button>
        `;

        rows.appendChild(row);
    });

    rows.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-spec')) {
            const allRows = rows.querySelectorAll('.spec-row');

            if (allRows.length > 1) {
                event.target.closest('.spec-row').remove();
            } else {
                allRows[0].querySelectorAll('input').forEach(input => input.value = '');
            }
        }
    });

    const imageInput = document.getElementById('images');
    const preview = document.getElementById('imagePreview');
    const primaryContainer = document.getElementById('newImagePrimary');

    imageInput.addEventListener('change', function () {
        preview.innerHTML = '';
        primaryContainer.innerHTML = '';

        const files = Array.from(imageInput.files);

        if (files.length > 10) {
            alert('You can select a maximum of 10 images.');
            imageInput.value = '';
            return;
        }

        files.forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'image-item';

            const img = document.createElement('img');
            img.style.width = '100%';
            img.style.height = '115px';
            img.style.objectFit = 'cover';
            img.style.borderRadius = '6px';

            const objectUrl = URL.createObjectURL(file);
            img.src = objectUrl;

            const label = document.createElement('label');
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'primary_image';
            radio.value = 'new-' + index;

            const existingPrimary = document.querySelector('input[name="primary_image"]:checked');

            if (index === 0 && !existingPrimary) {
                radio.checked = true;
            }

            label.appendChild(radio);
            label.appendChild(document.createTextNode(' Primary image'));

            item.appendChild(img);
            item.appendChild(label);
            preview.appendChild(item);
        });
    });

    document.getElementById('productForm').addEventListener('submit', function (event) {
        const files = imageInput.files;

        for (const file of files) {
            if (file.size > 5 * 1024 * 1024) {
                event.preventDefault();
                alert('Each image must be 5 MB or smaller.');
                return;
            }
        }
    });
});
</script>

</body>
</html>
