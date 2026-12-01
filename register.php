<?php
session_start();
require_once 'config/db.php';

/* Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
} */

$errors = [];
$formData = [
    'full_name' => '',
    'email' => '',
    'store_name' => '',
    'category' => '',
    'phone' => '',
    'city' => '',
    'address' => '',
    'latitude' => '',
    'longitude' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['email'] = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $formData['store_name'] = trim($_POST['store_name'] ?? '');
    $formData['category'] = trim($_POST['category'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $formData['city'] = trim($_POST['city'] ?? '');
    $formData['address'] = trim($_POST['address'] ?? '');
    $formData['latitude'] = trim($_POST['latitude'] ?? '');
    $formData['longitude'] = trim($_POST['longitude'] ?? '');

    // Account validation
    if (empty($formData['full_name'])) { $errors[] = "Full name is required."; }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = "A valid email is required."; }
    if (strlen($password) < 6) { $errors[] = "Password must be at least 6 characters."; }
    if ($password !== $confirmPassword) { $errors[] = "Passwords do not match."; }

    // Store validation
    if (empty($formData['store_name'])) { $errors[] = "Store name is required."; }
    if (empty($formData['category'])) { $errors[] = "Store category is required."; }
    if (empty($formData['phone'])) { $errors[] = "Store phone number is required."; }
    if (empty($formData['address'])) { $errors[] = "Store address is required."; }
    if (empty($formData['city'])) { $errors[] = "City is required."; }
    
    // Set fallback default coordinates if not captured via GPS
    $lat = !empty($formData['latitude']) ? (float)$formData['latitude'] : 0.00000000;
    $lng = !empty($formData['longitude']) ? (float)$formData['longitude'] : 0.00000000;

    if (empty($errors)) {
        try {
            // Check existing email
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->execute([$formData['email']]);
            if ($checkStmt->fetch()) {
                $errors[] = "An account with this email address already exists.";
            } else {
                // Begin Transaction for User + Store creation
                $pdo->beginTransaction();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $userStmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'owner')");
                $userStmt->execute([$formData['full_name'], $formData['email'], $passwordHash]);
                $userId = $pdo->lastInsertId();

                // Unique store slug generation
                $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $formData['store_name'])));
                $slug = $baseSlug . '-' . substr(md5(uniqid(mt_rand(), true)), 0, 5);

                $storeStmt = $pdo->prepare("INSERT INTO stores (user_id, name, slug, category, address, city, latitude, longitude, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $storeStmt->execute([
                    $userId,
                    $formData['store_name'],
                    $slug,
                    $formData['category'],
                    $formData['address'],
                    $formData['city'],
                    $lat,
                    $lng,
                    $formData['phone']
                ]);
                $storeId = $pdo->lastInsertId();

                $pdo->commit();

                // Set Auth Session
                $_SESSION['user_id'] = $userId;
                $_SESSION['store_id'] = $storeId;
                $_SESSION['user_name'] = $formData['full_name'];
                $_SESSION['store_name'] = $formData['store_name'];

                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Registration failed. Please try again. " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Registration — Fluxinet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --green-950: #0d1f12;
            --green-900: #123022;
            --green-800: #16452f;
            --green-700: #1a5a3c;
            --green-600: #1e6f4a;
            --green-500: #238458;
            --green-400: #28a065;
            --green-300: #4cc38a;
            --green-200: #8ad4b5;
            --green-100: #c9ebd8;
            --green-50: #eef8f2;

            --lime-500: #8ac926;
            --lime-400: #a3d94f;
            --lime-300: #bde87a;
            --lime-200: #d6f0a6;
            --lime-100: #ecf7d1;
            --lime-50: #f7fceb;

            --white: #ffffff;
            --off-white: #fafcfa;
            --light-bg: #f5f8f5;
            --dark: #1a1e1b;
            --gray-900: #2d332f;
            --gray-800: #3d453f;
            --gray-700: #4d554f;
            --gray-600: #5f6861;
            --gray-500: #7a847c;
            --gray-400: #96a098;
            --gray-300: #c2cbc4;
            --gray-200: #dde4de;
            --gray-100: #edf1ed;
            --gray-50: #f7f9f7;

            --font-stack: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --transition-fast: 0.18s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            --transition-smooth: 0.35s cubic-bezier(0.22, 0.61, 0.36, 1);
            --transition-bounce: 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);

            --shadow-xs: 0 1px 2px rgba(13, 31, 18, 0.04);
            --shadow-sm: 0 2px 6px rgba(13, 31, 18, 0.05), 0 1px 2px rgba(13, 31, 18, 0.03);
            --shadow-md: 0 6px 20px rgba(13, 31, 18, 0.07), 0 2px 6px rgba(13, 31, 18, 0.04);
            --shadow-lg: 0 14px 40px rgba(13, 31, 18, 0.09), 0 4px 12px rgba(13, 31, 18, 0.05);
            --shadow-xl: 0 24px 60px rgba(13, 31, 18, 0.11), 0 8px 20px rgba(13, 31, 18, 0.06);
            --shadow-glow: 0 0 0 4px rgba(40, 160, 101, 0.12), 0 8px 28px rgba(40, 160, 101, 0.2);
            --shadow-lime-glow: 0 0 0 4px rgba(138, 201, 38, 0.15), 0 8px 28px rgba(138, 201, 38, 0.25);

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --radius-2xl: 28px;
            --radius-full: 9999px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-stack);
            color: var(--gray-900);
            background: linear-gradient(135deg, #f9fcf9 0%, #eef5ef 50%, #e8f0e9 100%);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }

        :focus-visible {
            outline: 2.5px solid var(--green-400);
            outline-offset: 3px;
            border-radius: 6px;
        }
        button:focus-visible,
        a:focus-visible {
            outline: 2.5px solid var(--green-400);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ── Animated Background ── */
        .bg-decoration {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        }
        .bg-decoration::before {
            content: '';
            position: absolute;
            top: -200px;
            right: -200px;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(40, 160, 101, 0.08) 0%, transparent 65%);
            animation: floatAround 18s ease-in-out infinite;
        }
        .bg-decoration::after {
            content: '';
            position: absolute;
            bottom: -150px;
            left: -150px;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(138, 201, 38, 0.08) 0%, transparent 65%);
            animation: floatAround 22s ease-in-out infinite reverse;
        }
        @keyframes floatAround {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(20px, -30px) scale(1.05); }
            50% { transform: translate(-10px, 20px) scale(0.95); }
            75% { transform: translate(15px, 10px) scale(1.02); }
        }

        /* ── Card Entrance ── */
        .card-fluxinet {
            animation: fadeInUp 0.6s cubic-bezier(0.22, 0.61, 0.36, 1) both;
            background: #fff;
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            transition: all var(--transition-smooth);
            overflow: hidden;
            position: relative;
        }
        .card-fluxinet:hover {
            box-shadow: var(--shadow-xl), var(--shadow-glow);
            transform: translateY(-2px);
        }
        .card-fluxinet::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--green-600), var(--green-400), var(--lime-500));
            opacity: 1;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ── Brand ── */
        .brand-logo {
            color: var(--green-800);
            font-weight: 800;
            font-size: 1.6rem;
            text-decoration: none;
            letter-spacing: -0.02em;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: opacity var(--transition-fast);
        }
        .brand-logo:hover {
            color: var(--green-600);
            opacity: 0.9;
        }
        .brand-logo img {
            height: 34px;
            width: auto;
            border-radius: 6px;
        }

        /* ── Section Titles ── */
        .form-section-title {
            color: var(--green-700);
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 1.2rem;
        }
        .form-section-title i {
            font-size: 1.1rem;
            color: var(--lime-500);
        }

        /* ── Buttons ── */
        .btn-fluxinet {
            background: linear-gradient(135deg, var(--green-800), var(--green-600));
            color: #fff;
            border: none;
            font-weight: 700;
            font-size: 1rem;
            padding: 0.8rem 2rem;
            border-radius: var(--radius-md);
            letter-spacing: 0.01em;
            transition: all var(--transition-smooth);
            box-shadow: 0 4px 12px rgba(35, 132, 88, 0.3);
            position: relative;
            overflow: hidden;
            top: 0;
        }
        .btn-fluxinet::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
        }
        .btn-fluxinet:hover::before {
            left: 100%;
        }
        .btn-fluxinet:hover {
            background: linear-gradient(135deg, var(--green-700), var(--green-500));
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(35, 132, 88, 0.4);
        }
        .btn-fluxinet:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(35, 132, 88, 0.3);
        }

        .btn-outline-geo {
            border: 2px solid var(--green-600);
            color: var(--green-700);
            font-weight: 600;
            border-radius: var(--radius-md);
            transition: all var(--transition-smooth);
            background: transparent;
        }
        .btn-outline-geo:hover {
            background: var(--green-50);
            border-color: var(--green-400);
            color: var(--green-600);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        /* ── Form Floating Customization ── */
        .form-floating > .form-control,
        .form-floating > .form-select {
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--gray-200);
            transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
            padding: 1.2rem 0.75rem 0.25rem;
        }
        .form-floating > .form-control:focus,
        .form-floating > .form-select:focus {
            border-color: var(--green-300);
            box-shadow: 0 0 0 3px rgba(40, 160, 101, 0.1);
        }
        .form-floating > label {
            color: var(--gray-500);
            padding-left: 0.75rem;
            font-weight: 400;
        }

        /* ── Flash Alert ── */
        .alert-fluxinet {
            background: var(--green-50);
            border: 1px solid var(--green-100);
            color: var(--green-800);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
        }

        /* Final style as requested */
        .btn {border: none !important;}

        /* ── Image Panel (Real Image) ── */
        .image-panel {
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            position: relative;
            height: 100%;
            min-height: 500px;
        }
        .image-panel img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform var(--transition-smooth);
        }
        .image-panel:hover img {
            transform: scale(1.03);
        }
        .image-panel .overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 2rem;
            background: linear-gradient(to top, rgba(13, 31, 18, 0.8) 0%, rgba(13, 31, 18, 0) 100%);
            color: #fff;
        }
        .image-panel .overlay h3 {
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 0.3rem;
        }
        .image-panel .overlay p {
            opacity: 0.9;
            margin-bottom: 0;
            font-size: 0.95rem;
        }

        /* ── Responsive tweaks ── */
        @media (max-width: 991.98px) {
            .image-panel {
                display: none; /* Hide image panel on smaller screens to save space */
            }
        }
        @media (max-width: 767.98px) {
            .brand-logo {
                font-size: 1.3rem;
            }
            .brand-logo img {
                height: 28px;
            }
            .card-fluxinet {
                border-radius: var(--radius-xl);
            }
        }
    </style>
</head>
<body>

    <!-- Decorative background -->
    <div class="bg-decoration" aria-hidden="true"></div>

    <div class="container">
        <div class="row justify-content-center align-items-stretch g-4 g-lg-5">
            <!-- LEFT COLUMN: Real Image -->
            <div class="col-lg-6">
                <div class="image-panel">
                    <img src="images/happy-small-business-owner-plant-shop.jpg" alt="Local storefront with customers">
                    <div class="overlay">
                        <h3>Connect with local shoppers</h3>
                        <p>Your hard-to-find items, discovered by customers nearby.</p>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Form -->
            <div class="col-lg-6">
                <div class="card-fluxinet p-4 p-md-5 bg-white">
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="text-centr mb-4">
                        <a href="index.php" class="brand-logo mb-2">
                            <img src="images/logo.jpg" alt="Fluxinet logo">
                            Fluxinet
                        </a>
                        <h2 class="fw-bold mb-1" style="letter-spacing: -0.02em;">Register Your Store</h2>
                        <p class="text-muted mb-0">Start listing hard-to-find inventory for local customers near you</p>
                    </div>

                    <form action="register.php" method="POST" id="registerForm" novalidate>
                        
                        <!-- ACCOUNT INFORMATION -->
                        <div class="form-section-title"><i class="bi bi-person-circle"></i> Owner Account Details</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Full Name" 
                                           value="<?= htmlspecialchars($formData['full_name']) ?>" required>
                                    <label for="full_name">Full Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Email Address" 
                                           value="<?= htmlspecialchars($formData['email']) ?>" required>
                                    <label for="email">Email Address</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" minlength="6" required>
                                    <label for="password">Password</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" minlength="6" required>
                                    <label for="confirm_password">Confirm Password</label>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4 opacity-25">

                        <!-- STORE INFORMATION -->
                        <div class="form-section-title"><i class="bi bi-shop"></i> Store Profile</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="store_name" name="store_name" placeholder="Store Name" 
                                           value="<?= htmlspecialchars($formData['store_name']) ?>" required>
                                    <label for="store_name">Store Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="" disabled <?= empty($formData['category']) ? 'selected' : '' ?>>Select store type...</option>
                                        <option value="Electronics & Accessories" <?= $formData['category'] === 'Electronics & Accessories' ? 'selected' : '' ?>>Electronics & Accessories</option>
                                        <option value="Hardware & Plumbing" <?= $formData['category'] === 'Hardware & Plumbing' ? 'selected' : '' ?>>Hardware & Plumbing</option>
                                        <option value="Spare Parts & Automotive" <?= $formData['category'] === 'Spare Parts & Automotive' ? 'selected' : '' ?>>Spare Parts & Automotive</option>
                                        <option value="Stationery & Printing" <?= $formData['category'] === 'Stationery & Printing' ? 'selected' : '' ?>>Stationery & Printing</option>
                                        <option value="General Store" <?= $formData['category'] === 'General Store' ? 'selected' : '' ?>>General Store</option>
                                    </select>
                                    <label for="category">Category</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="Phone / WhatsApp" 
                                           value="<?= htmlspecialchars($formData['phone']) ?>" required>
                                    <label for="phone">Phone / WhatsApp</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="city" name="city" placeholder="City / Area" 
                                           value="<?= htmlspecialchars($formData['city']) ?>" required>
                                    <label for="city">City / Area</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="address" name="address" placeholder="Full Street Address" 
                                           value="<?= htmlspecialchars($formData['address']) ?>" required>
                                    <label for="address">Full Street Address</label>
                                </div>
                            </div>
                        </div>

                        <!-- GEOLOCATION SETUP -->
                        <div class="p-3 rounded-3 mb-4 border" style="background-color: var(--green-50); border-color: var(--green-100) !important;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <strong class="d-block" style="font-size: 0.9rem;">Store Coordinates (Geolocation)</strong>
                                    <small class="text-muted">Allows Fluxinet to display your store in proximity search results.</small>
                                </div>
                                <button type="button" class="btn btn-outline-geo btn-sm" id="btnDetectLocation">
                                    <i class="bi bi-geo-alt-fill me-1"></i> Detect Current Location
                                </button>
                            </div>
                            <div class="row g-2 mt-2">
                                <div class="col-6">
                                    <input type="text" class="form-control form-control-sm" id="latitude" name="latitude" value="<?= htmlspecialchars($formData['latitude']) ?>" placeholder="Latitude" readonly>
                                </div>
                                <div class="col-6">
                                    <input type="text" class="form-control form-control-sm" id="longitude" name="longitude" value="<?= htmlspecialchars($formData['longitude']) ?>" placeholder="Longitude" readonly>
                                </div>
                            </div>
                            <small id="geoStatus" class="d-block mt-1 text-muted" style="font-size: 0.8rem;"></small>
                        </div>

                        <button type="submit" class="btn btn-fluxinet btn-lg w-100 py-3">Create Account & Store Profile</button>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">Already registered? <a href="login.php" style="color:var(--green-600);" class="fw-bold text-decoration-none">Sign In here</a></small>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

<script>
document.getElementById('btnDetectLocation').addEventListener('click', function() {
    const statusText = document.getElementById('geoStatus');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const btn = this;

    if (!navigator.geolocation) {
        statusText.textContent = "Geolocation is not supported by your browser.";
        statusText.className = "d-block mt-1 text-danger";
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';

    statusText.textContent = "Acquiring coordinates...";
    statusText.className = "d-block mt-1 text-primary";

    navigator.geolocation.getCurrentPosition(
        function(position) {
            latInput.value = position.coords.latitude.toFixed(8);
            lngInput.value = position.coords.longitude.toFixed(8);
            statusText.textContent = "Location acquired successfully!";
            statusText.className = "d-block mt-1 text-success";
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Location Updated';
            setTimeout(() => {
                btn.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Detect Current Location';
            }, 2500);
        },
        function(error) {
            statusText.textContent = "Unable to retrieve location. Default fallback will be used.";
            statusText.className = "d-block mt-1 text-warning";
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Detect Current Location';
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>