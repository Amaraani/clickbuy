<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$userStmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

$success = '';
$error = '';

$allowedProvinces = ['gauteng'];
$allowedDocTypes = ['sa-id', 'passport'];
$uploadDir = __DIR__ . '/../uploads/seller-registration/';

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        error_log("Seller registration: failed to create upload directory: " . $uploadDir);
        http_response_code(500);
        exit('Upload folder could not be created.');
    }
}

if (!is_writable($uploadDir)) {
    error_log("Seller registration: upload directory not writable: " . $uploadDir);
}

function saveUpload(array $file, string $uploadDir, array $allowedExts, int $maxBytes = 5242880): string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid upload data.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload error code: ' . $file['error']);
    }

    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('File is too large.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Invalid file type.');
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $target = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('move_uploaded_file failed.');
    }

    return 'uploads/seller-registration/' . $safeName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $idType = trim($_POST['id_type'] ?? '');
    $idNumber = trim($_POST['id_number'] ?? '');
    $consent = isset($_POST['consent']);
    $popia = isset($_POST['popia']);

    if ($firstName === '' || $surname === '' || $email === '' || $phone === '' || $address === '' || $province === '' || $idType === '' || $idNumber === '') {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($province, $allowedProvinces, true)) {
        $error = 'Only Gauteng residents may register as sellers.';
    } elseif (!in_array($idType, $allowedDocTypes, true)) {
        $error = 'Please select a valid ID or passport type.';
    } elseif (!$consent || !$popia) {
        $error = 'You must accept the consent declarations to continue.';
    } elseif (
        !isset($_FILES['document']) ||
        $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        $error = 'Please upload your ID/passport document.';
    } else {
        try {
            $documentPath = saveUpload($_FILES['document'], $uploadDir, ['jpg', 'jpeg', 'png', 'pdf']);

            $checkStmt = $pdo->prepare("
                SELECT id
                FROM seller_registrations
                WHERE user_id = ?
                LIMIT 1
            ");
            $checkStmt->execute([$userId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $stmt = $pdo->prepare("
                    UPDATE seller_registrations
                    SET
                        first_name = ?,
                        surname = ?,
                        email = ?,
                        phone = ?,
                        id_number = ?,
                        document_path = ?,
                        address = ?,
                        province = ?,
                        id_type = ?,
                        status = 'pending',
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $firstName,
                    $surname,
                    $email,
                    $phone,
                    $idNumber,
                    $documentPath,
                    $address,
                    $province,
                    $idType,
                    $userId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO seller_registrations
                        (user_id, first_name, surname, email, phone, id_number, document_path, address, province, id_type, status, created_at, updated_at)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
                ");
                $stmt->execute([
                    $userId,
                    $firstName,
                    $surname,
                    $email,
                    $phone,
                    $idNumber,
                    $documentPath,
                    $address,
                    $province,
                    $idType
                ]);
            }

            $success = 'Seller registration submitted successfully. It is now pending review.';
        } catch (Throwable $e) {
            error_log('Seller registration failed: ' . $e->getMessage());
            $error = 'Upload or save failed. Please try again.';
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
    <title>Seller Registration | Click&Buy</title>
</head>
<body>

<header>
    <div class="brand">
        <a href="../index.php"><img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo"></a>
    </div>

    <form action="../index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="seller-dashboard.php">My Account</a></li>
            <li><a href="../wishlist.php">Wishlist</a></li>
            <li><a href="../cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<main class="seller-reg-page">
    <section class="seller-reg-center">
        <article class="seller-reg-card card">
            <h2 class="seller-reg-title">Seller Registration</h2>
            <p class="seller-reg-note"><small>Only Gauteng residents may register as sellers.</small></p>

            <?php if ($success): ?>
                <p class="success-message"><?= htmlspecialchars($success) ?></p>
            <?php endif; ?>

            <?php if ($error): ?>
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form action="seller-registration.php" method="post" enctype="multipart/form-data" class="seller-reg-form">
                <div class="seller-reg-field">
                    <label for="first-name">First Name</label>
                    <input type="text" id="first-name" name="first_name" class="seller-reg-input" required>
                </div>

                <div class="seller-reg-field">
                    <label for="surname">Surname</label>
                    <input type="text" id="surname" name="surname" class="seller-reg-input" required>
                </div>

                <div class="seller-reg-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="seller-reg-input" required>
                </div>

                <div class="seller-reg-field">
                    <label for="phone">Mobile Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="+27 82 123 4567" class="seller-reg-input" required>
                </div>

                <div class="seller-reg-field">
                    <label for="address">Residential Address</label>
                    <textarea id="address" name="address" rows="4" class="seller-reg-textarea" required placeholder="Street, suburb, city, province"></textarea>
                </div>

                <div class="seller-reg-field">
                    <label for="province">Province</label>
                    <select id="province" name="province" class="seller-reg-select" required>
                        <option value="">Select province</option>
                        <option value="gauteng">Gauteng</option>
                        <option value="eastern-cape">Eastern Cape</option>
                        <option value="free-state">Free State</option>
                        <option value="kwazulu-natal">KwaZulu-Natal</option>
                        <option value="limpopo">Limpopo</option>
                        <option value="mpumalanga">Mpumalanga</option>
                        <option value="north-west">North West</option>
                        <option value="northern-cape">Northern Cape</option>
                        <option value="western-cape">Western Cape</option>
                    </select>
                </div>

                <div class="seller-reg-field">
                    <label for="id-type">ID or Passport Type</label>
                    <select id="id-type" name="id_type" class="seller-reg-select" required>
                        <option value="">Select document type</option>
                        <option value="sa-id">South African ID</option>
                        <option value="passport">Passport</option>
                    </select>
                </div>

                <div class="seller-reg-field">
                    <label for="id-number">ID / Passport Number</label>
                    <input type="text" id="id-number" name="id_number" class="seller-reg-input" required>
                </div>

                <div class="seller-reg-field">
                    <label for="document">Upload ID / Passport Document</label>
                    <input type="file" id="document" name="document" accept=".jpg,.jpeg,.png,.pdf,image/*,application/pdf" class="seller-reg-input" required>
                    <p class="seller-reg-help"><small>Upload a clear photo or scan of your ID or passport.</small></p>
                </div>

                <label class="seller-reg-check">
                    <input type="checkbox" name="consent" class="seller-reg-checkbox" required>
                    I confirm that the information provided is true and that Click&Buy may verify my details.
                </label>

                <label class="seller-reg-check">
                    <input type="checkbox" name="popia" class="seller-reg-checkbox" required>
                    I consent to the collection and processing of my personal information for seller verification.
                </label>

                <button type="submit" class="seller-reg-button">Register</button>
            </form>
        </article>
    </section>
</main>

<footer><small>Copyright &copy; 2026 Click&Buy</small></footer>
</body>
</html>