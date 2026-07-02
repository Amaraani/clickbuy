<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$sellerStmt = $pdo->prepare("
    SELECT id, user_id, first_name, surname, email, status, created_at
    FROM sellers
    WHERE user_id = ?
      AND status IN ('approved', 'active')
    LIMIT 1
");
$sellerStmt->execute([$userId]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(403);
    exit('No seller account found.');
}

$sellerSince = !empty($seller['created_at'])
    ? date('Y', strtotime($seller['created_at']))
    : date('Y');

$categoriesStmt = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
");
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productTitle = trim($_POST['product_title'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $condition = $_POST['condition'] ?? '';
    $availability = $_POST['availability'] ?? '';
    $size = $_POST['size'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $delivery = $_POST['delivery'] ?? '';

    if (
        $productTitle === '' || $description === '' || $price === '' ||
        $categoryId <= 0 || $location === '' ||
        $condition === '' || $availability === '' || $size === '' || $delivery === ''
    ) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($description) < 100) {
        $error = 'Please write at least 100 characters in the description.';
    } elseif (!is_numeric($price) || (float)$price <= 0) {
        $error = 'Please enter a valid price.';
    } elseif (!isset($_FILES['photos']) || !is_array($_FILES['photos']['name']) || empty($_FILES['photos']['name'][0])) {
        $error = 'Please upload at least one product photo.';
    } else {
        $uploadDir = __DIR__ . '/../uploads/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        try {
            $pdo->beginTransaction();

            $productStmt = $pdo->prepare("
                INSERT INTO products (
                    name,
                    description,
                    price,
                    stock,
                    status,
                    category_id,
                    seller_id,
                    `condition`,
                    availability,
                    size,
                    location,
                    delivery
                ) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, ?)
            ");

            $productStmt->execute([
                $productTitle,
                $description,
                $price,
                $quantity > 0 ? $quantity : 0,
                $categoryId,
                $seller['id'],
                $condition,
                $availability,
                $size,
                $location,
                $delivery
            ]);

            $productId = (int)$pdo->lastInsertId();
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $primarySaved = false;

            foreach ($_FILES['photos']['name'] as $i => $fileName) {
                $fileError = $_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                $fileTmp = $_FILES['photos']['tmp_name'][$i] ?? '';

                if ($fileError !== UPLOAD_ERR_OK || $fileTmp === '') {
                    continue;
                }

                $ext = strtolower(pathinfo(basename($fileName), PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedTypes, true)) {
                    continue;
                }

                $newName = uniqid('prod_', true) . '.' . $ext;
                $targetPath = $uploadDir . $newName;

                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $relativePath = 'uploads/products/' . $newName;

                    $imgStmt = $pdo->prepare("
                        INSERT INTO product_images (
                            product_id,
                            image_path,
                            is_primary
                        ) VALUES (?, ?, ?)
                    ");
                    $imgStmt->execute([
                        $productId,
                        $relativePath,
                        $primarySaved ? 0 : 1
                    ]);

                    $primarySaved = true;
                }
            }

            if (!$primarySaved) {
                throw new RuntimeException('Image upload failed.');
            }

            $pdo->commit();
            $success = 'Product posted successfully.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage() ?: 'Unable to post product.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Sell a Product | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../Buyer/index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>
    <form action="../Buyer/index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>
    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="../Buyer/Account/buyer-dashboard.php">My Account</a></li>
            <li><a href="../Buyer/Account/wishlist.php">Wishlist</a></li>
            <li><a href="../Buyer/cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../Buyer/index.php">Home</a> /
        <a href="seller-dashboard.php">Seller Dashboard</a> /
        <a href="sell-product.php">Sell a Product</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <nav class="account-nav">
            <div class="dashboard-user card">
                <img class="profile-avatar" src="../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
                <h2><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['surname']) ?></h2>
                <p><?= htmlspecialchars($seller['email']) ?></p>
                <p class="highlight">Seller since <?= htmlspecialchars($sellerSince) ?></p>
            </div>

            <details open>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
                    <li><a href="../Buyer/Account/buyer-dashboard.php">Buyer Dashboard</a></li>
                </ul>
            </details>

            <details open>
                <summary>Seller Overview</summary>
                <ul>
                    <li><a href="sell-product.php">Sell a Product</a></li>
                    <li><a href="seller-sales.php">My Sales</a></li>
                    <li><a href="seller-messages.php">Messages</a></li>
                </ul>
            </details>

            <details>
                <summary>Account Settings</summary>
                <ul>
                    <li><a href="seller-settings.php">Profile</a></li>
                    <li><a href="../Buyer/Account/help-centre.php">Help Centre</a></li>
                    <li><a href="../Buyer/Account/signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>

    <section class="dashboard-content">
        <article class="card">
            <h2>Sell a Product</h2>
            <p>Fill in your product details on the left and check the preview on the right before posting.</p>
            <?php if ($error): ?>
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="success-message"><?= htmlspecialchars($success) ?></p>
            <?php endif; ?>
        </article>

        <section class="sell-layout">
            <article class="card">
                <h3>Product Details</h3>
                <form action="sell-product.php" method="post" enctype="multipart/form-data" class="product-form">
                    <label for="photos">Upload Photos</label>
                    <input type="file" id="photos" name="photos[]" accept="image/*" multiple required>
                    <p>Upload at least 1 photo and up to 10 photos.</p>

                    <label for="product-title">Product Title</label>
                    <input type="text" id="product-title" name="product_title" required>

                    <label for="price">Price</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>

                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="8" minlength="100" required></textarea>
                    <p>Please write at least 100 characters so buyers get enough information.</p>

                    <label for="category">Category</label>
                    <select id="category" name="category_id" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="condition">Condition</label>
                    <select id="condition" name="condition" required>
                        <option value="">Select condition</option>
                        <option value="new">New</option>
                        <option value="used">Used</option>
                    </select>

                    <label for="availability">Availability</label>
                    <select id="availability" name="availability" required>
                        <option value="">Select availability</option>
                        <option value="in-stock">In Stock</option>
                        <option value="single-item">Single Item</option>
                    </select>

                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0" value="0">

                    <label for="size">Size</label>
                    <select id="size" name="size" required>
                        <option value="">Select size</option>
                        <option value="small">Small</option>
                        <option value="medium">Medium</option>
                        <option value="large">Large</option>
                        <option value="xl">Extra Large</option>
                    </select>

                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" required>

                    <label for="delivery">Delivery Method</label>
                    <select id="delivery" name="delivery" required>
                        <option value="">Select delivery method</option>
                        <option value="pickup">Pickup</option>
                        <option value="drop-off">Drop-off</option>
                        <option value="meet-public">Meet in Public</option>
                    </select>

                    <label class="check-option" for="terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        I confirm that this product information is correct
                    </label>

                    <button type="submit">Post Listing</button>
                </form>
            </article>

            <article class="card">
                <h3>Listing Preview</h3>
                <div class="listing-preview">
                    <img src="../assets/images/preview.jpg" alt="Listing preview image">
                    <h4>Product Title</h4>
                    <p>Price: R0</p>
                    <p>Description preview will appear here.</p>
                    <p>Category: Category name</p>
                    <p>Condition: Condition</p>
                    <p>Availability: Availability type</p>
                    <p>Size: Size</p>
                    <p>Delivery Method: Delivery method</p>
                </div>
            </article>
        </section>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const title = document.getElementById('product-title');
    const price = document.getElementById('price');
    const description = document.getElementById('description');
    const category = document.getElementById('category');
    const condition = document.getElementById('condition');
    const availability = document.getElementById('availability');
    const size = document.getElementById('size');
    const delivery = document.getElementById('delivery');
    const photos = document.getElementById('photos');

    const previewImg = document.querySelector('.listing-preview img');
    const previewTitle = document.querySelector('.listing-preview h4');
    const previewPrice = document.querySelector('.listing-preview p:nth-of-type(1)');
    const previewDesc = document.querySelector('.listing-preview p:nth-of-type(2)');
    const previewCategory = document.querySelector('.listing-preview p:nth-of-type(3)');
    const previewCondition = document.querySelector('.listing-preview p:nth-of-type(4)');
    const previewAvailability = document.querySelector('.listing-preview p:nth-of-type(5)');
    const previewSize = document.querySelector('.listing-preview p:nth-of-type(6)');
    const previewDelivery = document.querySelector('.listing-preview p:nth-of-type(7)');

    const updatePreview = () => {
        previewTitle.textContent = title.value || 'Product Title';
        previewPrice.textContent = `Price: R${price.value || '0'}`;
        previewDesc.textContent = description.value ? description.value.slice(0, 120) : 'Description preview will appear here.';
        previewCategory.textContent = `Category: ${category.options[category.selectedIndex]?.text || 'Category name'}`;
        previewCondition.textContent = `Condition: ${condition.options[condition.selectedIndex]?.text || 'Condition'}`;
        previewAvailability.textContent = `Availability: ${availability.options[availability.selectedIndex]?.text || 'Availability type'}`;
        previewSize.textContent = `Size: ${size.options[size.selectedIndex]?.text || 'Size'}`;
        previewDelivery.textContent = `Delivery Method: ${delivery.options[delivery.selectedIndex]?.text || 'Delivery method'}`;
    };

    title.addEventListener('input', updatePreview);
    price.addEventListener('input', updatePreview);
    description.addEventListener('input', updatePreview);
    category.addEventListener('change', updatePreview);
    condition.addEventListener('change', updatePreview);
    availability.addEventListener('change', updatePreview);
    size.addEventListener('change', updatePreview);
    delivery.addEventListener('change', updatePreview);

    photos.addEventListener('change', () => {
        const file = photos.files[0];
        if (!file) return;
        previewImg.src = URL.createObjectURL(file);
    });

    updatePreview();
});
</script>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>