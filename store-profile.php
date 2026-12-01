<?php
session_start();
require_once 'config/db.php';

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Fetch current store profile
$stmt = $pdo->prepare("SELECT * FROM stores WHERE user_id = ?");
$stmt->execute([$userId]);
$store = $stmt->fetch();

// If store record doesn't exist yet, create an empty structure
if (!$store) {
    $store = [
        'id'            => '',
        'name'          => '',
        'slug'          => '',
        'category'      => '',
        'phone'         => '',
        'address'       => '',
        'city'          => '',
        'opening_hours' => '8:00 AM - 6:00 PM',
        'is_open'       => 1,
        'latitude'      => 6.8645,
        'longitude'     => 7.4083
    ];
}

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $openingHours = trim($_POST['opening_hours'] ?? '');
    $isOpen       = isset($_POST['is_open']) ? 1 : 0;
    $latitude     = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude    = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);

    // Slug generation
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

    if (empty($name) || empty($phone) || empty($address) || empty($city)) {
        $message = "Please fill in all required fields (Store Name, Phone, Address, and City).";
        $messageType = "danger";
    } elseif ($latitude === false || $longitude === false) {
        $message = "Please provide valid GPS coordinates (Latitude and Longitude).";
        $messageType = "danger";
    } else {
        try {
            if (!empty($store['id'])) {
                // Update existing store
                $sql = "UPDATE stores SET 
                            name = ?, 
                            slug = ?, 
                            category = ?, 
                            phone = ?, 
                            address = ?, 
                            city = ?, 
                            opening_hours = ?, 
                            is_open = ?, 
                            latitude = ?, 
                            longitude = ? 
                        WHERE user_id = ?";
                $updateStmt = $pdo->prepare($sql);
                $updateStmt->execute([$name, $slug, $category, $phone, $address, $city, $openingHours, $isOpen, $latitude, $longitude, $userId]);
            } else {
                // Insert new store record
                $sql = "INSERT INTO stores (user_id, name, slug, category, phone, address, city, opening_hours, is_open, latitude, longitude) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $insertStmt = $pdo->prepare($sql);
                $insertStmt->execute([$userId, $name, $slug, $category, $phone, $address, $city, $openingHours, $isOpen, $latitude, $longitude]);
            }

            $message = "Store profile updated successfully!";
            $messageType = "success";

            // Refresh store data
            $stmt->execute([$userId]);
            $store = $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Store Profile Update Error: " . $e->getMessage());
            $message = "Database error while saving store profile.";
            $messageType = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Store Profile — Fluxinet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Leaflet.js CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
            scroll-padding-top: 80px;
        }

        body {
            font-family: var(--font-stack);
            color: var(--gray-900);
            background: var(--light-bg);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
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

        /* ── Navbar ── */
        .navbar-fluxinet {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--gray-100);
            box-shadow: var(--shadow-xs);
            transition: all var(--transition-smooth);
            padding: 0.5rem 0;
            z-index: 1030;
        }
        .navbar-fluxinet.scrolled {
            box-shadow: var(--shadow-sm);
            padding: 0.4rem 0;
        }
        .navbar-brand-custom {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 800;
            font-size: 1.3rem;
            color: var(--green-800);
            text-decoration: none;
            letter-spacing: -0.02em;
            transition: opacity var(--transition-fast);
        }
        .navbar-brand-custom:hover {
            color: var(--green-600);
            opacity: 0.9;
        }
        .brand-logo {
            height: 25px;
            width: auto;
            border-radius: 4px;
        }
        .nav-link-custom {
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-sm);
            transition: all var(--transition-fast);
            position: relative;
        }
        .nav-link-custom:hover,
        .nav-link-custom:focus-visible {
            color: var(--green-700);
            background: var(--green-50);
        }
        .nav-link-custom.active {
            color: var(--green-700);
            background: var(--green-50);
            font-weight: 600;
        }
        .nav-link-custom::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 50%;
            transform: translateX(-50%) scaleX(0);
            width: 55%;
            height: 2.5px;
            background: var(--green-400);
            border-radius: 2px;
            transition: transform var(--transition-smooth);
            opacity: 0.7;
        }
        .nav-link-custom:hover::after,
        .nav-link-custom.active::after {
            transform: translateX(-50%) scaleX(1);
        }

        /* ── Buttons ── */
        .btn-fluxinet {
            background: linear-gradient(135deg, var(--green-800), var(--green-600));
            color: #fff;
            border: none;
            font-weight: 600;
            font-size: 0.925rem;
            padding: 0.65rem 1.6rem;
            border-radius: var(--radius-md);
            letter-spacing: 0.01em;
            transition: all var(--transition-smooth);
            box-shadow: 0 2px 10px rgba(35, 132, 88, 0.25);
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
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            transition: left 0.5s ease;
        }
        .btn-fluxinet:hover::before {
            left: 100%;
        }
        .btn-fluxinet:hover {
            background: linear-gradient(135deg, var(--green-700), var(--green-500));
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(35, 132, 88, 0.35);
        }
        .btn-fluxinet:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(35, 132, 88, 0.3);
        }
        .btn-fluxinet-sm {
            padding: 0.45rem 1.2rem;
            font-size: 0.85rem;
            border-radius: var(--radius-sm);
        }

        /* ── Cards ── */
        .card-fluxinet {
            background: #fff;
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            transition: all var(--transition-smooth);
            overflow: hidden;
            position: relative;
        }
        .card-fluxinet:hover {
            box-shadow: var(--shadow-md);
            border-color: var(--gray-200);
        }
        .card-fluxinet::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--green-600), var(--green-400), var(--lime-500));
            opacity: 0;
            transition: opacity var(--transition-smooth);
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        .card-fluxinet:hover::before {
            opacity: 1;
        }

        /* ── Form Floating ── */
        .form-floating > .form-control {
            border-radius: var(--radius-sm);
            border: 1px solid var(--gray-200);
            transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
        }
        .form-floating > .form-control:focus {
            border-color: var(--green-300);
            box-shadow: 0 0 0 3px rgba(40, 160, 101, 0.1);
        }
        .form-floating > label {
            color: var(--gray-500);
        }

        /* ── Flash Alert ── */
        .alert-fluxinet {
            background: var(--green-50);
            border: 1px solid var(--green-100);
            color: var(--green-800);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
        }

        /* Icon-only button styling */
        .btn-icon-only {
            padding: 0.35rem;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            border: 1px solid transparent;
            background: transparent;
            font-size: 0.9rem;
        }
        .btn-icon-only:hover {
            background-color: var(--green-50);
            border-color: var(--green-200);
            color: var(--green-700);
        }

        /* ── Responsive tweaks ── */
        @media (max-width: 991.98px) {
            .navbar-brand-custom {
                font-size: 1.1rem;
            }
            .brand-logo {
                height: 22px;
            }
        }
        @media (max-width: 767.98px) {
            .container {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }

        /* Final style as requested */
        .btn {border: none !important;}
    </style>
</head>
<body>

<!-- NAVIGATION HEADER -->
<nav class="navbar navbar-expand-lg navbar-fluxinet sticky-top" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand-custom" href="dashboard.php">
            <img src="images/logo.jpg" style="height: 25px;" alt="" class="brand-logo">
            Fluxinet <span class="badge bg-light text-secondary border ms-2 fs-6 fw-normal">Vendor</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent"
            aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navContent">
            <ul class="navbar-nav me-auto ms-lg-4 mb-2 mb-lg-0 gap-1">
                <li class="nav-item"><a class="nav-link nav-link-custom" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="inventory.php"><i class="bi bi-box-seam me-2"></i>Inventory</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="store-profile.php"><i class="bi bi-shop me-2"></i>Profile</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="store-details.php?id=<?= $store['id'] ?>" target="_blank">
                    <i class="bi bi-box-arrow-up-right me-2"></i>Public Store</a></li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-lg-inline"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['user_name'] ?? 'Vendor') ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</a>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width: 900px;">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1">Store Settings & Location</h3>
            <p class="text-muted small mb-0">Update your business info, operating hours, and exact map GPS coordinates.</p>
        </div>
        <?php if (!empty($store['id'])): ?>
            <a href="store-details.php?id=<?= $store['id'] ?>" target="_blank" class="btn btn-success btn-sm rounded">
                <i class="bi bi-eye me-1"></i> Preview Public Page
            </a>
        <?php endif; ?>
    </div>

    <!-- ALERT MESSAGES -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi <?= $messageType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form action="store-profile.php" method="POST" id="profileForm">
        
        <!-- GENERAL STORE DETAILS -->
        <div class="card-fluxinet p-4 mb-4">
            <h5 class="fw-bold mb-3 border-bottom pb-2 text-dark"><i class="bi bi-shop me-2 text-success"></i>General Business Details</h5>
            
            <div class="row g-3">
                <div class="col-md-8">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="name" name="name" placeholder="Store Name" 
                               value="<?= htmlspecialchars($store['name']) ?>" required>
                        <label for="name"><i class="bi bi-tag-fill me-1"></i>Store / Business Name <span class="text-danger">*</span></label>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Business Category</label>
                    <select class="form-select" name="category">
                        <option value="">Select Category</option>
                        <?php 
                            $categories = ['Groceries & Provisions', 'Electronics & Appliances', 'Fashion & Apparel', 'Pharmacy & Health', 'Building & Hardware', 'Restaurants & Food', 'Automotive', 'General Retail'];
                            foreach ($categories as $cat):
                        ?>
                            <option value="<?= $cat ?>" <?= $store['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="phone" name="phone" placeholder="Phone / WhatsApp" 
                               value="<?= htmlspecialchars($store['phone']) ?>" required>
                        <label for="phone"><i class="bi bi-whatsapp me-1 text-success"></i>Phone / WhatsApp <span class="text-danger">*</span></label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="opening_hours" name="opening_hours" placeholder="Opening Hours" 
                               value="<?= htmlspecialchars($store['opening_hours']) ?>">
                        <label for="opening_hours"><i class="bi bi-clock me-1"></i>Opening Hours</label>
                    </div>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch pt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_open" name="is_open" <?= $store['is_open'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="is_open">
                            Currently Open for Business
                        </label>
                        <span class="d-block text-muted small">Toggle off if your store is temporarily closed to customers.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ADDRESS & GPS GEOLOCATION -->
        <div class="card-fluxinet p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3 flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-geo-alt-fill me-2 text-danger"></i>Physical Address & Map Pin</h5>
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill" id="btnDetectGps">
                    <i class="bi bi-crosshair me-1"></i> Detect My Current Location
                </button>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="address" name="address" placeholder="Street Address" 
                               value="<?= htmlspecialchars($store['address']) ?>" required>
                        <label for="address"><i class="bi bi-signpost me-1"></i>Street Address <span class="text-danger">*</span></label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="city" name="city" placeholder="City" 
                               value="<?= htmlspecialchars($store['city']) ?>" required>
                        <label for="city"><i class="bi bi-geo-alt me-1"></i>City / Town <span class="text-danger">*</span></label>
                    </div>
                </div>
            </div>

            <label class="form-label fw-semibold mb-1">Drag the pin on the map to set your store's exact physical location:</label>
            <div id="map" class="mb-3 border rounded-3" style="height: 320px; z-index: 1;"></div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control form-control-sm bg-light" id="latitude" name="latitude" 
                               value="<?= htmlspecialchars($store['latitude']) ?>" readonly required>
                        <label for="latitude">Latitude</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control form-control-sm bg-light" id="longitude" name="longitude" 
                               value="<?= htmlspecialchars($store['longitude']) ?>" readonly required>
                        <label for="longitude">Longitude</label>
                    </div>
                </div>
            </div>
        </div>

        <!-- SUBMIT BUTTON -->
        <div class="d-grid mb-5">
            <button type="submit" class="btn btn-fluxinet btn-lg">
                <i class="bi bi-save2-fill me-2"></i> Save Store Profile
            </button>
        </div>

    </form>

</div>

<!-- Leaflet.js Script -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Initialize initial lat/lng values
    let defaultLat = parseFloat(document.getElementById('latitude').value) || 6.8645;
    let defaultLng = parseFloat(document.getElementById('longitude').value) || 7.4083;

    // Initialize Leaflet Map
    const map = L.map('map').setView([defaultLat, defaultLng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    let marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

    function updateCoordinates(lat, lng) {
        document.getElementById('latitude').value = lat.toFixed(8);
        document.getElementById('longitude').value = lng.toFixed(8);
    }

    marker.on('dragend', function (e) {
        const position = marker.getLatLng();
        updateCoordinates(position.lat, position.lng);
    });

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updateCoordinates(e.latlng.lat, e.latlng.lng);
    });

    document.getElementById('btnDetectGps').addEventListener('click', function () {
        const btn = this;
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 17);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);

                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Location Updated';
                setTimeout(() => {
                    btn.innerHTML = '<i class="bi bi-crosshair me-1"></i> Detect My Current Location';
                }, 3000);
            },
            function (error) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-crosshair me-1"></i> Detect My Current Location';
                alert('Unable to retrieve location. Please make sure location permissions are allowed.');
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Navbar scroll effect
    const navbar = document.getElementById('mainNavbar');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 10) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
</script>
</body>
</html>