<?php
session_start();
require_once 'config/db.php';

// Filter & Geolocation Parameters
$query    = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$city     = trim($_GET['city'] ?? '');
$userLat  = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$userLng  = filter_var($_GET['lng'] ?? null, FILTER_VALIDATE_FLOAT);
$radius   = filter_var($_GET['radius'] ?? 50, FILTER_VALIDATE_FLOAT) ?: 50; // max distance in km

$hasLocation = ($userLat !== false && $userLat !== null && $userLng !== false && $userLng !== null);

// Base SQL Construction
$params = [];
$whereClauses = ["1=1"];

if (!empty($query)) {
    $whereClauses[] = "(name LIKE ? OR address LIKE ? OR city LIKE ?)";
    $searchTerm = "%{$query}%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm);
}

if (!empty($category)) {
    $whereClauses[] = "category = ?";
    $params[] = $category;
}

if (!empty($city)) {
    $whereClauses[] = "city = ?";
    $params[] = $city;
}

$whereSql = implode(" AND ", $whereClauses);

if ($hasLocation) {
    $sql = "
        SELECT 
            id, name, slug, category, phone, address, city, opening_hours, is_open, latitude, longitude,
            ROUND(
                6371 * ACOS(
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + 
                    SIN(RADIANS(?)) * SIN(RADIANS(latitude))
                ), 2
            ) AS distance_km
        FROM stores
        WHERE {$whereSql}
        HAVING distance_km <= ?
        ORDER BY distance_km ASC
    ";
    array_unshift($params, $userLat, $userLng, $userLat);
    $params[] = $radius;
} else {
    $sql = "
        SELECT 
            id, name, slug, category, phone, address, city, opening_hours, is_open, latitude, longitude,
            NULL AS distance_km
        FROM stores
        WHERE {$whereSql}
        ORDER BY is_open DESC, name ASC
    ";
}

$stores = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Stores Fetch Error: " . $e->getMessage());
}

// Fetch available categories and cities for dropdown filters
$categories = $pdo->query("SELECT DISTINCT category FROM stores WHERE category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
$cities     = $pdo->query("SELECT DISTINCT city FROM stores WHERE city IS NOT NULL AND city != '' ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Stores — Fluxinet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Leaflet.js CSS for Map -->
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

        .store-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-lg);
        }
        .store-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md) !important;
            border-color: var(--gray-200);
        }

        .badge-distance {
            background-color: rgba(132, 194, 54, 0.15);
            color: var(--green-700);
            font-weight: 600;
            border: 1px solid rgba(132, 194, 54, 0.3);
        }

        .icon-btn {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all var(--transition-fast);
            border: 1px solid transparent;
            background: transparent;
            font-size: 0.9rem;
        }
        .icon-btn:hover {
            background-color: var(--green-50);
            border-color: var(--green-200);
            color: var(--green-700);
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
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-fluxinet sticky-top" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand-custom" href="index.php">
            <img src="images/logo.jpg" style="height: 25px;" alt="" class="brand-logo">
            Fluxinet
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent"
            aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navContent">
            <ul class="navbar-nav me-auto ms-lg-4 mb-2 mb-lg-0 gap-1">
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="stores.php"><i class="bi bi-shop-window me-2"></i>Browse Stores</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="search.php"><i class="bi bi-search me-2"></i>Search Items</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn btn-outline-success btn-sm rounded-pill"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-box-arrow-in-right me-1"></i> Vendor Login</a>
                    <a href="register.php" class="btn btn-fluxinet btn-sm rounded-pill"><i class="bi bi-plus-lg me-1"></i> Register Store</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- PAGE HEADER & FILTER BAR -->
    <div class="card-fluxinet p-4 mb-4">
        <h3 class="fw-bold text-dark mb-1">Local Store Directory</h3>
        <p class="text-muted small mb-3">Discover verified local businesses, operating hours, and location pins near you.</p>

        <form action="stores.php" method="GET" id="filterForm">
            <input type="hidden" name="lat" id="lat" value="<?= htmlspecialchars($userLat ?? '') ?>">
            <input type="hidden" name="lng" id="lng" value="<?= htmlspecialchars($userLng ?? '') ?>">

            <div class="row g-2">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-shop text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Search store name or address...">
                    </div>
                </div>

                <div class="col-lg-3 col-md-3">
                    <select class="form-select" name="category" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-3">
                    <select class="form-select" name="city" onchange="this.form.submit()">
                        <option value="">All Cities / Towns</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $city === $c ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-12 d-grid">
                    <button type="submit" class="btn btn-fluxinet btn-sm"><i class="bi bi-funnel-fill me-1"></i> Filter</button>
                </div>
            </div>

            <!-- GEOLOCATION TOOLBAR -->
            <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top flex-wrap gap-2" style="font-size: 0.85rem;">
                <div id="locationStatus" class="text-muted">
                    <?php if ($hasLocation): ?>
                        <span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i> Sorted by distance from your current location</span>
                    <?php else: ?>
                        <span class="text-secondary"><i class="bi bi-info-circle me-1"></i> Enable location to calculate distance to stores.</span>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-success fw-semibold" id="btnDetectLocation">
                    <i class="bi bi-crosshair me-1"></i> Near My Location
                </button>
            </div>
        </form>
    </div>

    <!-- INTERACTIVE DIRECTORY MAP -->
    <?php if (!empty($stores)): ?>
        <div class="card-fluxinet p-3 mb-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
                <i class="bi bi-map-fill me-2 text-success"></i> Store Map Overview
            </h5>
            <div id="directoryMap" class="border rounded-3" style="height: 350px; z-index: 1;"></div>
        </div>
    <?php endif; ?>

    <!-- STORES LISTING GRID -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Registered Vendors (<?= count($stores) ?>)</h4>
        <?php if (!empty($query) || !empty($category) || !empty($city)): ?>
            <a href="stores.php" class="btn btn-sm btn-outline-secondary rounded-pill">Reset Filters</a>
        <?php endif; ?>
    </div>

    <?php if (empty($stores)): ?>
        <div class="card-fluxinet p-5 text-center my-4">
            <i class="bi bi-shop-window display-3 text-muted mb-3"></i>
            <h4 class="fw-bold">No stores found matching your criteria</h4>
            <p class="text-muted small">Try removing active filters or expanding your search location.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($stores as $s): ?>
                <?php 
                    $phoneClean = preg_replace('/[^0-9]/', '', $s['phone']);
                    $googleMapsUrl = "https://www.google.com/maps/dir/?api=1&destination={$s['latitude']},{$s['longitude']}";
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card store-card shadow-sm p-3 bg-white h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="fw-bold mb-0">
                                        <a href="store-details.php?id=<?= $s['id'] ?>" class="text-dark text-decoration-none">
                                            <?= htmlspecialchars($s['name']) ?>
                                        </a>
                                    </h5>
                                    <?php if (!empty($s['category'])): ?>
                                        <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($s['category']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge rounded-pill <?= $s['is_open'] ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $s['is_open'] ? 'Open' : 'Closed' ?>
                                </span>
                            </div>

                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                <?= htmlspecialchars($s['address']) ?>, <?= htmlspecialchars($s['city']) ?>
                            </p>

                            <p class="text-muted small mb-3">
                                <i class="bi bi-clock me-1"></i> <?= htmlspecialchars($s['opening_hours'] ?: 'Hours not specified') ?>
                            </p>

                            <?php if ($s['distance_km'] !== null): ?>
                                <div class="mb-3">
                                    <span class="badge badge-distance rounded-pill px-2 py-1">
                                        <i class="bi bi-geo-alt-fill me-1"></i><?= $s['distance_km'] ?> km away
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pt-2 border-top d-flex gap-2">
                            <a href="store-details.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-fluxinet flex-grow-1">
                                <i class="bi bi-shop me-1"></i> Catalog
                            </a>
                            <a href="https://wa.me/<?= $phoneClean ?>" target="_blank" class="icon-btn" title="WhatsApp" data-bs-toggle="tooltip">
                                <i class="bi bi-whatsapp text-success"></i>
                            </a>
                            <a href="<?= $googleMapsUrl ?>" target="_blank" class="icon-btn" title="Directions" data-bs-toggle="tooltip">
                                <i class="bi bi-map-fill text-primary"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Leaflet.js Script for Directory Map -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const storesData = <?= json_encode($stores) ?>;

    if (storesData.length > 0) {
        const defaultLat = parseFloat(storesData[0].latitude) || 6.8645;
        const defaultLng = parseFloat(storesData[0].longitude) || 7.4083;
        
        const map = L.map('directoryMap').setView([defaultLat, defaultLng], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        const markersGroup = new L.featureGroup();

        storesData.forEach(store => {
            if (store.latitude && store.longitude) {
                const marker = L.marker([parseFloat(store.latitude), parseFloat(store.longitude)])
                    .bindPopup(`
                        <strong style="font-size: 1.05rem;">${store.name}</strong><br>
                        <small class="text-muted">${store.address}, ${store.city}</small><br>
                        <a href="store-details.php?id=${store.id}" class="btn btn-sm btn-success text-white mt-2 d-inline-block py-1 px-2" style="font-size:0.75rem;">View Catalog</a>
                    `);
                markersGroup.addLayer(marker);
            }
        });

        markersGroup.addTo(map);

        if (storesData.length > 1) {
            map.fitBounds(markersGroup.getBounds().pad(0.1));
        }
    }

    document.getElementById('btnDetectLocation').addEventListener('click', function() {
        const latInput = document.getElementById('lat');
        const lngInput = document.getElementById('lng');
        const statusText = document.getElementById('locationStatus');

        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }

        statusText.innerHTML = '<span class="text-primary"><i class="bi bi-hourglass-split me-1"></i> Retrieving location...</span>';

        navigator.geolocation.getCurrentPosition(
            function(position) {
                latInput.value = position.coords.latitude.toFixed(8);
                lngInput.value = position.coords.longitude.toFixed(8);
                document.getElementById('filterForm').submit();
            },
            function(error) {
                statusText.innerHTML = '<span class="text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> Location permission denied.</span>';
            },
            { enableHighAccuracy: true, timeout: 8000 }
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

    // Initialize Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl, {
                delay: { show: 300, hide: 100 }
            });
        });
    });
</script>
</body>
</html>