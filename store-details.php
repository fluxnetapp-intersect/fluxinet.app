<?php
session_start();
require_once 'config/db.php';

// Get store ID or redirect to search
$storeId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$searchQuery = trim($_GET['q'] ?? '');

if (!$storeId) {
    header("Location: search.php");
    exit;
}

// Fetch store profile details
try {
    $stmt = $pdo->prepare("SELECT * FROM stores WHERE id = ?");
    $stmt->execute([$storeId]);
    $store = $stmt->fetch();

    if (!$store) {
        http_response_code(404);
        die("Store not found.");
    }

    // Fetch inventory items for this store
    $itemSql = "SELECT * FROM inventory WHERE store_id = ? AND is_available = 1";
    $params = [$storeId];

    if (!empty($searchQuery)) {
        $itemSql .= " AND (name LIKE ? OR description LIKE ?)";
        $params[] = "%{$searchQuery}%";
        $params[] = "%{$searchQuery}%";
    }

    $itemSql .= " ORDER BY name ASC";
    $itemStmt = $pdo->prepare($itemSql);
    $itemStmt->execute($params);
    $items = $itemStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Store Details Query Error: " . $e->getMessage());
    die("A database error occurred.");
}

// Format numbers and map links
$whatsappNumber = preg_replace('/[^0-9]/', '', $store['phone']);
$googleMapsUrl = "https://www.google.com/maps/dir/?api=1&destination={$store['latitude']},{$store['longitude']}";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($store['name']) ?> — Catalog & Location | Fluxinet</title>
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

        .item-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-lg);
        }
        .item-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md) !important;
            border-color: var(--gray-200);
        }

        .badge-open {
            background-color: var(--green-100);
            color: var(--green-800);
            font-weight: 600;
        }
        .badge-closed {
            background-color: #f8d7da;
            color: #842029;
            font-weight: 600;
        }

        /* Icon-only button styling */
        .btn-icon-only {
            padding: 0.4rem 0.5rem;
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
        <a class="navbar-brand-custom" href="search.php">
            <img src="images/logo.jpg" style="height: 25px;" alt="" class="brand-logo">
            Fluxinet
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="search.php" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-search me-1"></i> Back to Search</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-outline-success btn-sm fw-semibold rounded-pill"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- STORE BANNER & HEADER -->
    <div class="card-fluxinet p-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <h2 class="fw-bold text-dark mb-0"><?= htmlspecialchars($store['name']) ?></h2>
                    <span class="badge rounded-pill <?= $store['is_open'] ? 'badge-open' : 'badge-closed' ?>">
                        <?= $store['is_open'] ? 'Open Now' : 'Closed' ?>
                    </span>
                    <?php if (!empty($store['category'])): ?>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($store['category']) ?></span>
                    <?php endif; ?>
                </div>

                <p class="text-muted mb-2">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                    <?= htmlspecialchars($store['address']) ?>, <?= htmlspecialchars($store['city']) ?>
                </p>

                <p class="text-muted small mb-0">
                    <i class="bi bi-clock me-1"></i> Operating Hours: <strong><?= htmlspecialchars($store['opening_hours'] ?: 'Not specified') ?></strong>
                </p>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="col-lg-4 text-lg-end">
                <div class="d-grid d-sm-flex justify-content-lg-end overflow-hidden rounded">
                    <a href="https://wa.me/<?= $whatsappNumber ?>?text=<?= urlencode("Hello, I am reaching out from Fluxinet regarding your store items.") ?>" 
                       target="_blank" class="btn btn-success btn-lg fw-semibold" style="border-radius: 0 !important;">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp
                    </a>
                    <a href="tel:<?= htmlspecialchars($store['phone']) ?>" class="btn btn-outline-dark btn-lg" style="border-radius: 0 !important;">
                        <i class="bi bi-telephone-fill me-1"></i> Call
                    </a>
                    <a href="<?= $googleMapsUrl ?>" target="_blank" class="btn btn-outline-primary btn-lg" style="border-radius: 0 !important;">
                        <i class="bi bi-map-fill me-1"></i> Map
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- CATALOG SECTION -->
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h4 class="fw-bold mb-0">Available Inventory (<?= count($items) ?>)</h4>
                
                <!-- SEARCH CATALOG -->
                <form action="store-details.php" method="GET" class="d-flex gap-2" style="max-width: 300px;">
                    <input type="hidden" name="id" value="<?= $store['id'] ?>">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Search catalog..." value="<?= htmlspecialchars($searchQuery) ?>">
                        <button type="submit" class="btn btn-fluxinet btn-sm"><i class="bi bi-search"></i></button>
                        <?php if (!empty($searchQuery)): ?>
                            <a href="store-details.php?id=<?= $store['id'] ?>" class="btn btn-light border btn-sm rounded"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if (empty($items)): ?>
                <div class="card-fluxinet p-5 text-center">
                    <i class="bi bi-box-seam display-4 text-muted mb-3"></i>
                    <h5 class="fw-bold">No inventory items found</h5>
                    <p class="text-muted small">This store currently has no active items matching your criteria.</p>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($items as $item): ?>
                        <div class="col-md-6">
                            <div class="card item-card shadow-sm p-3 bg-white h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars($item['name']) ?></h6>
                                        <span class="fs-5 fw-bold text-success">₦<?= number_format($item['price'], 2) ?></span>
                                    </div>

                                    <p class="text-muted small mb-3">
                                        <?= htmlspecialchars($item['description'] ?: 'No additional details provided.') ?>
                                    </p>
                                </div>

                                <div>
                                    <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            Stock: <strong class="<?= $item['stock_count'] > 0 ? 'text-dark' : 'text-danger' ?>"><?= (int)$item['stock_count'] ?></strong>
                                        </small>

                                        <a href="https://wa.me/<?= $whatsappNumber ?>?text=<?= urlencode("Hello, I am interested in purchasing '{$item['name']}' (₦" . number_format($item['price'], 2) . ") listed on Fluxinet.") ?>" 
                                           target="_blank" class="btn btn-outline-success btn-sm rounded-pill">
                                            <i class="bi bi-whatsapp me-1"></i> Order / Inquire
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- SIDEBAR & INTERACTIVE MAP -->
        <div class="col-lg-4">
            <!-- LOCATION MAP CARD -->
            <div class="card-fluxinet p-3 mb-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-dark">
                    <i class="bi bi-compass-fill me-2 text-success"></i>Store Location
                </h5>
                <div id="storeMap" class="mb-3 border rounded-3" style="height: 280px; z-index: 1;"></div>
                <div class="d-grid">
                    <a href="<?= $googleMapsUrl ?>" target="_blank" class="btn btn-fluxinet rounded-pill">
                        <i class="bi bi-sign-turn-right-fill me-1"></i> Get Driving Directions
                    </a>
                </div>
            </div>

            <!-- QUICK STORE SUMMARY CARD -->
            <div class="card-fluxinet p-3">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-dark">
                    <i class="bi bi-building me-2 text-primary"></i>Store Information
                </h5>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0 border-0">
                        <span class="text-muted"><i class="bi bi-circle-fill me-1" style="font-size:0.5rem; vertical-align:middle;"></i>Status</span>
                        <span class="fw-bold <?= $store['is_open'] ? 'text-success' : 'text-danger' ?>">
                            <?= $store['is_open'] ? 'Open' : 'Closed' ?>
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 border-0">
                        <span class="text-muted"><i class="bi bi-phone me-1"></i>Phone</span>
                        <a href="tel:<?= htmlspecialchars($store['phone']) ?>" class="fw-semibold text-decoration-none"><?= htmlspecialchars($store['phone']) ?></a>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 border-0">
                        <span class="text-muted"><i class="bi bi-geo me-1"></i>City</span>
                        <span class="fw-semibold"><?= htmlspecialchars($store['city']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 border-0">
                        <span class="text-muted"><i class="bi bi-crosshair me-1"></i>Coordinates</span>
                        <span class="fw-mono text-muted"><?= number_format($store['latitude'], 4) ?>, <?= number_format($store['longitude'], 4) ?></span>
                    </li>
                </ul>
            </div>
        </div>

    </div>

</div>

<!-- Leaflet.js Script -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const storeLat = <?= (float)$store['latitude'] ?>;
    const storeLng = <?= (float)$store['longitude'] ?>;
    const storeName = <?= json_encode($store['name']) ?>;

    const map = L.map('storeMap').setView([storeLat, storeLng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    L.marker([storeLat, storeLng])
        .addTo(map)
        .bindPopup(`<strong>${storeName}</strong><br><?= htmlspecialchars($store['address']) ?>`)
        .openPopup();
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