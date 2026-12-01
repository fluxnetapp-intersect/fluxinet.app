<?php
session_start();
require_once 'config/db.php';

// Search and Filter Parameters
$query    = trim($_GET['q'] ?? '');
$userLat  = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$userLng  = filter_var($_GET['lng'] ?? null, FILTER_VALIDATE_FLOAT);
$radius   = filter_var($_GET['radius'] ?? 50, FILTER_VALIDATE_FLOAT) ?: 50;
$category = trim($_GET['category'] ?? '');
$sort     = $_GET['sort'] ?? 'distance';

$hasLocation = ($userLat !== false && $userLat !== null && $userLng !== false && $userLng !== null);

// Base SQL Construction
$params = [];
$whereClauses = ["i.is_available = 1"];

if (!empty($query)) {
    $whereClauses[] = "(i.name LIKE ? OR i.description LIKE ? OR s.name LIKE ? OR s.address LIKE ?)";
    $searchTerm = "%{$query}%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

if (!empty($category)) {
    $whereClauses[] = "s.category = ?";
    $params[] = $category;
}

$whereSql = implode(" AND ", $whereClauses);

if ($hasLocation) {
    $sql = "
        SELECT 
            i.id AS item_id,
            i.name AS item_name,
            i.description AS item_description,
            i.price,
            i.stock_count,
            i.is_available,
            s.id AS store_id,
            s.name AS store_name,
            s.slug AS store_slug,
            s.category AS store_category,
            s.address,
            s.city,
            s.phone,
            s.opening_hours,
            s.is_open,
            s.latitude,
            s.longitude,
            (6371 * ACOS(
                COS(RADIANS(?)) * COS(RADIANS(s.latitude)) * COS(RADIANS(s.longitude) - RADIANS(?)) + 
                SIN(RADIANS(?)) * SIN(RADIANS(s.latitude))
            )) AS distance
        FROM inventory i
        JOIN stores s ON i.store_id = s.id
        WHERE {$whereSql}
        HAVING distance <= ?
    ";
    array_unshift($params, $userLat, $userLng, $userLat);
    $params[] = $radius;

    if ($sort === 'price_asc') {
        $sql .= " ORDER BY i.price ASC, distance ASC";
    } elseif ($sort === 'price_desc') {
        $sql .= " ORDER BY i.price DESC, distance ASC";
    } else {
        $sql .= " ORDER BY distance ASC";
    }
} else {
    $sql = "
        SELECT 
            i.id AS item_id,
            i.name AS item_name,
            i.description AS item_description,
            i.price,
            i.stock_count,
            i.is_available,
            s.id AS store_id,
            s.name AS store_name,
            s.slug AS store_slug,
            s.category AS store_category,
            s.address,
            s.city,
            s.phone,
            s.opening_hours,
            s.is_open,
            s.latitude,
            s.longitude,
            NULL AS distance
        FROM inventory i
        JOIN stores s ON i.store_id = s.id
        WHERE {$whereSql}
    ";

    if ($sort === 'price_asc') {
        $sql .= " ORDER BY i.price ASC";
    } elseif ($sort === 'price_desc') {
        $sql .= " ORDER BY i.price DESC";
    } else {
        $sql .= " ORDER BY i.id DESC";
    }
}

$results = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Search Query Error: " . $e->getMessage());
}

$catStmt = $pdo->query("SELECT DISTINCT category FROM stores WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= !empty($query) ? htmlspecialchars($query) . ' — ' : '' ?>Search Results — Fluxinet</title>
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

        .result-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-lg);
        }
        .result-card:hover {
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
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="search.php"><i class="bi bi-search me-2"></i>Search Items</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="stores.php"><i class="bi bi-shop-window me-2"></i>Browse Stores</a></li>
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

    <!-- SEARCH & PROXIMITY BAR -->
    <div class="card-fluxinet p-3 p-md-4 mb-4">
        <form action="search.php" method="GET" id="searchForm">
            <input type="hidden" name="lat" id="lat" value="<?= htmlspecialchars($userLat ?? '') ?>">
            <input type="hidden" name="lng" id="lng" value="<?= htmlspecialchars($userLng ?? '') ?>">

            <div class="row g-2 align-items-center">
                <div class="col-lg-5 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Search item name or store..." required>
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

                <div class="col-lg-2 col-md-3">
                    <select class="form-select" name="radius" onchange="this.form.submit()">
                        <option value="5" <?= $radius == 5 ? 'selected' : '' ?>>Within 5 km</option>
                        <option value="15" <?= $radius == 15 ? 'selected' : '' ?>>Within 15 km</option>
                        <option value="30" <?= $radius == 30 ? 'selected' : '' ?>>Within 30 km</option>
                        <option value="50" <?= $radius == 50 ? 'selected' : '' ?>>Within 50 km</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-12 d-grid">
                    <button type="submit" class="btn btn-fluxinet"><i class="bi bi-geo-alt-fill me-1"></i> Search Nearby</button>
                </div>
            </div>

            <!-- GEOLOCATION STATUS INDICATOR -->
            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top flex-wrap gap-2" style="font-size: 0.85rem;">
                <div id="locationStatus" class="text-muted">
                    <?php if ($hasLocation): ?>
                        <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Filtering results near your current position</span>
                    <?php else: ?>
                        <span class="text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> Enable location access to rank stores by exact distance.</span>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-success fw-semibold" id="btnUpdateLoc">
                    <i class="bi bi-crosshair me-1"></i> Recalculate My Location
                </button>
            </div>
        </form>
    </div>

    <!-- RESULTS HEADER & SORTING -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">
                <?= !empty($query) ? 'Results for "' . htmlspecialchars($query) . '"' : 'Available Inventory Nearby' ?>
            </h4>
            <span class="text-muted small">Found <?= count($results) ?> matching item<?= count($results) === 1 ? '' : 's' ?></span>
        </div>

        <?php if (!empty($results)): ?>
            <div class="d-flex align-items-center gap-2">
                <label for="sortSelect" class="small text-muted mb-0 me-1">Sort by:</label>
                <select id="sortSelect" class="form-select form-select-sm" style="width: auto;" onchange="updateSort(this.value)">
                    <option value="distance" <?= $sort === 'distance' ? 'selected' : '' ?>>Proximity (Nearest)</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <!-- SEARCH RESULTS LIST -->
    <?php if (empty($results)): ?>
        <div class="card-fluxinet p-5 text-center my-4">
            <i class="bi bi-search display-3 text-muted mb-3"></i>
            <h4 class="fw-bold">No matching items found nearby</h4>
            <p class="text-muted mx-auto" style="max-width: 500px;">Try broadening your search term, expanding your distance radius, or clearing category filters.</p>
            <div>
                <a href="search.php" class="btn btn-outline-secondary btn-sm mt-2 rounded-pill">Reset All Filters</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($results as $item): ?>
                <?php 
                    $whatsappNumber = preg_replace('/[^0-9]/', '', $item['phone']);
                    $googleMapsUrl = "https://www.google.com/maps/dir/?api=1&destination={$item['latitude']},{$item['longitude']}";
                ?>
                <div class="col-12">
                    <div class="card result-card shadow-sm p-3 p-md-4 bg-white">
                        <div class="row g-3 align-items-center">
                            
                            <!-- ITEM DETAILS -->
                            <div class="col-lg-6 col-md-7">
                                <div class="d-flex align-items-start gap-2 mb-1">
                                    <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($item['item_name']) ?></h5>
                                    <?php if ($item['distance'] !== null): ?>
                                        <span class="badge badge-distance rounded-pill px-2 py-1">
                                            <i class="bi bi-geo-alt-fill me-1"></i><?= number_format($item['distance'], 1) ?> km away
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <p class="text-muted small mb-2"><?= htmlspecialchars($item['item_description'] ?: 'No additional description provided.') ?></p>
                                
                                <div class="d-flex align-items-center gap-3">
                                    <span class="fs-4 fw-bold text-success">₦<?= number_format($item['price'], 2) ?></span>
                                    <span class="badge bg-light text-dark border fw-normal">In Stock (<?= (int)$item['stock_count'] ?> available)</span>
                                </div>
                            </div>

                            <!-- STORE INFO & INTERACTIVE ACTIONS -->
                            <div class="col-lg-6 col-md-5 border-start-md ps-md-4">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <a href="store-details.php?id=<?= $item['store_id'] ?>" class="fw-bold text-decoration-none text-dark fs-6 d-block">
                                            <i class="bi bi-shop me-1 text-success"></i><?= htmlspecialchars($item['store_name']) ?>
                                        </a>
                                        <small class="text-muted d-block"><?= htmlspecialchars($item['address']) ?>, <?= htmlspecialchars($item['city']) ?></small>
                                    </div>
                                    <span class="badge rounded-pill <?= $item['is_open'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $item['is_open'] ? 'Open Now' : 'Closed' ?>
                                    </span>
                                </div>

                                <div class="text-muted small mb-3">
                                    <i class="bi bi-clock me-1"></i><?= htmlspecialchars($item['opening_hours']) ?>
                                </div>

                                <!-- ACTION BUTTONS -->
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="https://wa.me/<?= $whatsappNumber ?>?text=<?= urlencode("Hello, I found '{$item['item_name']}' on Fluxinet. Is it currently in stock?") ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-success flex-grow-1">
                                        <i class="bi bi-whatsapp me-1"></i> Contact Vendor
                                    </a>
                                    
                                    <a href="<?= $googleMapsUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                        <i class="bi bi-map-fill me-1"></i> Directions
                                    </a>

                                    <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#storeModal<?= $item['item_id'] ?>" title="View Store Info" data-bs-toggle="tooltip">
                                        <i class="bi bi-info-circle"></i>
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- STORE DETAILS MODAL -->
                <div class="modal fade" id="storeModal<?= $item['item_id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg">
                            <div class="modal-header border-bottom bg-light">
                                <h5 class="modal-title fw-bold"><i class="bi bi-shop me-2 text-success"></i><?= htmlspecialchars($item['store_name']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <ul class="list-group list-group-flush mb-3">
                                    <li class="list-group-item d-flex justify-content-between border-0">
                                        <span class="text-muted">Category</span>
                                        <span class="fw-semibold"><?= htmlspecialchars($item['store_category']) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between border-0">
                                        <span class="text-muted">Phone Number</span>
                                        <a href="tel:<?= htmlspecialchars($item['phone']) ?>" class="fw-semibold text-decoration-none"><?= htmlspecialchars($item['phone']) ?></a>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between border-0">
                                        <span class="text-muted">Operating Hours</span>
                                        <span class="fw-semibold"><?= htmlspecialchars($item['opening_hours']) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between border-0">
                                        <span class="text-muted">Full Address</span>
                                        <span class="fw-semibold text-end"><?= htmlspecialchars($item['address']) ?>, <?= htmlspecialchars($item['city']) ?></span>
                                    </li>
                                    <?php if ($item['distance'] !== null): ?>
                                        <li class="list-group-item d-flex justify-content-between border-0">
                                            <span class="text-muted">Calculated Distance</span>
                                            <span class="fw-bold text-success"><?= number_format($item['distance'], 2) ?> km away</span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="d-grid">
                                    <a href="store-details.php?id=<?= $item['store_id'] ?>" class="btn btn-fluxinet">View Full Store Profile & Catalog</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
// Geolocation detection script
function fetchLocationAndSubmit(autoSubmit = false) {
    const statusText = document.getElementById('locationStatus');
    const latInput = document.getElementById('lat');
    const lngInput = document.getElementById('lng');

    if (!navigator.geolocation) {
        statusText.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i> Geolocation is not supported by your browser.</span>';
        return;
    }

    statusText.innerHTML = '<span class="text-primary"><i class="bi bi-hourglass-split me-1"></i> Requesting your current position...</span>';

    navigator.geolocation.getCurrentPosition(
        function(position) {
            latInput.value = position.coords.latitude.toFixed(8);
            lngInput.value = position.coords.longitude.toFixed(8);
            statusText.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Location captured! Loading nearby stores...</span>';
            if (autoSubmit) {
                document.getElementById('searchForm').submit();
            }
        },
        function(error) {
            statusText.innerHTML = '<span class="text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> Unable to retrieve position. Showing all matching items.</span>';
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

document.getElementById('btnUpdateLoc').addEventListener('click', function() {
    fetchLocationAndSubmit(true);
});

// Auto-trigger geolocation prompt if lat/lng are absent
window.addEventListener('DOMContentLoaded', () => {
    const latVal = document.getElementById('lat').value;
    const lngVal = document.getElementById('lng').value;
    if (!latVal || !lngVal) {
        fetchLocationAndSubmit(false);
    }
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, { delay: { show: 300, hide: 100 } });
    });
});

function updateSort(sortValue) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', sortValue);
    window.location.href = url.toString();
}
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