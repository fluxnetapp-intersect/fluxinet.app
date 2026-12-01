<?php
session_start();
require_once 'config/db.php';

// Authentication Check
if (!isset($_SESSION['user_id']) || empty($_SESSION['store_id'])) {
    header('Location: login.php');
    exit;
}

$userId  = $_SESSION['user_id'];
$storeId = $_SESSION['store_id'];

$flashMsg = $_SESSION['flash_msg'] ?? null;
unset($_SESSION['flash_msg']);

// POST Request Handlers for Quick Toggles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'toggle_store_status') {
        $currentStatus = (int)($_POST['current_status'] ?? 0);
        $newStatus = $currentStatus === 1 ? 0 : 1;

        $stmt = $pdo->prepare("UPDATE stores SET is_open = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$newStatus, $storeId, $userId]);
        
        $_SESSION['flash_msg'] = "Store status updated to " . ($newStatus ? "Open" : "Closed") . ".";
        header('Location: dashboard.php');
        exit;
    }

    if ($_POST['action'] === 'toggle_item_status') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $currentAvail = (int)($_POST['current_avail'] ?? 0);
        $newAvail = $currentAvail === 1 ? 0 : 1;

        $stmt = $pdo->prepare("UPDATE inventory SET is_available = ? WHERE id = ? AND store_id = ?");
        $stmt->execute([$newAvail, $itemId, $storeId]);

        $_SESSION['flash_msg'] = "Item availability updated.";
        header('Location: dashboard.php');
        exit;
    }
}

// Fetch Store Profile
$storeStmt = $pdo->prepare("SELECT * FROM stores WHERE id = ? AND user_id = ? LIMIT 1");
$storeStmt->execute([$storeId, $userId]);
$store = $storeStmt->fetch();

if (!$store) {
    die("Store profile not found. Please contact support.");
}

// Fetch Metrics
$metricsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_items,
        SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END) AS in_stock,
        SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) AS out_of_stock
    FROM inventory 
    WHERE store_id = ?
");
$metricsStmt->execute([$storeId]);
$metrics = $metricsStmt->fetch();

// Fetch Recent Inventory (Top 10)
$recentStmt = $pdo->prepare("SELECT * FROM inventory WHERE store_id = ? ORDER BY id DESC LIMIT 10");
$recentStmt->execute([$storeId]);
$recentItems = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard — Fluxinet</title>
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

        /* ── Cards & Stat Cards ── */
        .card-fluxinet {
            background: #fff;
            border: 1px solid var(--gray-100);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            transition: all var(--transition-smooth);
            overflow: hidden;
            position: relative;
        }
        /* .card-fluxinet:hover {
            transform: translateY(-4px);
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
        } */
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            transition: all var(--transition-smooth);
        }
        .bg-green-light {
            background-color: rgba(30, 121, 52, 0.12);
            color: var(--green-700);
        }
        .bg-lime-light {
            background-color: rgba(132, 194, 54, 0.15);
            color: var(--green-700);
        }
        .bg-danger-light {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        /* ── Table ── */
        .table {
            --bs-table-hover-bg: rgba(40, 160, 101, 0.04);
        }
        .table thead th {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-500);
            border-bottom: 2px solid var(--gray-100);
        }
        .table tbody td {
            vertical-align: middle;
            padding: 0.9rem 0.75rem;
        }
        .table .item-name {
            font-weight: 600;
            color: var(--dark);
        }
        .table .item-desc {
            max-width: 280px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            font-size: 0.85rem;
            color: var(--gray-500);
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
        .btn-toggle {
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            transition: all var(--transition-fast);
            border-width: 1.5px;
        }
        .btn-toggle.active {
            background: var(--green-600);
            color: #fff;
            border-color: var(--green-600);
        }
        .btn-toggle.inactive {
            background: transparent;
            color: var(--gray-600);
            border-color: var(--gray-300);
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
            padding: 0.4rem 0.5rem;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            border: 1px solid transparent;
        }
        .btn-icon-only:hover {
            background-color: var(--green-50);
            border-color: var(--green-200);
            color: var(--green-700);
        }
        .btn-icon-only.text-danger:hover {
            background-color: #f8d7da;
            border-color: #f1aeb5;
            color: #dc3545;
        }

        /* Tooltip customization */
        .tooltip-inner {
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* ── Responsive tweaks ── */
        @media (max-width: 991.98px) {
            .navbar-brand-custom {
                font-size: 1.1rem;
            }
            .brand-logo {
                height: 22px;
            }
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
        }
        @media (max-width: 767.98px) {
            .container {
                padding-left: 1rem;
                padding-right: 1rem;
            }
            .display-4 {
                font-size: 2rem;
            }
        }
        .btn {
            border: none !important
        }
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
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="inventory.php"><i class="bi bi-box-seam me-2"></i>Inventory</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="store-profile.php"><i class="bi bi-shop me-2"></i>Profile</a></li>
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

<div class="container py-4">

    <!-- FLASH NOTIFICATION -->
    <?php if ($flashMsg): ?>
        <div class="alert alert-fluxinet alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($flashMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- HEADER / STORE STATUS TOGGLE -->
    <div class="card-fluxinet p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold mb-1"><?= htmlspecialchars($store['name']) ?></h3>
                <p class="text-muted mb-0">
                    <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($store['address']) ?>, <?= htmlspecialchars($store['city']) ?>
                    <span class="mx-2">•</span>
                    <i class="bi bi-tag me-1"></i><?= htmlspecialchars($store['category']) ?>
                </p>
            </div>
            
            <div class="d-flex align-items-center bg-light p-2 px-3 rounded-pill border">
                <span class="me-3 d-flex align-items-center">
                    <i class="bi <?= $store['is_open'] ? 'bi-door-open' : 'bi-door-closed' ?> me-2" style="font-size:1.2rem; color: <?= $store['is_open'] ? 'var(--green-600)' : '#dc3545' ?>;"></i>
                    <span class="badge rounded-pill <?= $store['is_open'] ? 'badge-open' : 'badge-closed' ?>">
                        <?= $store['is_open'] ? 'OPEN' : 'CLOSED' ?>
                    </span>
                </span>
                <form action="dashboard.php" method="POST" class="m-0">
                    <input type="hidden" name="action" value="toggle_store_status">
                    <input type="hidden" name="current_status" value="<?= $store['is_open'] ?>">
                    <button type="submit" class="btn btn-sm btn-icon-only <?= $store['is_open'] ? 'text-danger' : 'text-success' ?>" 
                            data-bs-toggle="tooltip" data-bs-placement="top" 
                            title="<?= $store['is_open'] ? 'Mark store as closed' : 'Mark store as open' ?>">
                        <i class="bi bi-power" style="font-size:1.1rem;"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card-fluxinet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Items</span>
                        <h2 class="fw-bold mb-0 mt-1" style="color:var(--dark);"><?= (int)($metrics['total_items'] ?? 0) ?></h2>
                    </div>
                    <div class="stat-icon bg-green-light" data-bs-toggle="tooltip" title="All items in your inventory">
                        <i class="bi bi-boxes"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-fluxinet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">In Stock</span>
                        <h2 class="fw-bold text-success mb-0 mt-1"><?= (int)($metrics['in_stock'] ?? 0) ?></h2>
                    </div>
                    <div class="stat-icon bg-lime-light" data-bs-toggle="tooltip" title="Items available and searchable">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-fluxinet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Out of Stock</span>
                        <h2 class="fw-bold text-danger mb-0 mt-1"><?= (int)($metrics['out_of_stock'] ?? 0) ?></h2>
                    </div>
                    <div class="stat-icon bg-danger-light" data-bs-toggle="tooltip" title="Items marked as unavailable">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENT INVENTORY LIST -->
    <div class="card-fluxinet">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h5 class="fw-bold mb-0 px-2"><i class="bi bi-clock-history me-2 text-success"></i>Recent Items</h5>
            <div class="gap-2 d-flex">
                <a href="inventory.php?action=add" class="btn btn-fluxinet btn-fluxinet-sm"><i class="bi bi-plus-lg me-1"></i>Add Item</a>
                <a href="inventory.php" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-grid me-1"></i>View All</a>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recentItems)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-box-seam display-4 text-muted d-block mb-3"></i>
                    <h5 class="fw-semibold">No items listed yet</h5>
                    <p class="text-muted">Start adding hard-to-find items so nearby customers can locate your store.</p>
                    <a href="inventory.php?action=add" class="btn btn-fluxinet btn-fluxinet-sm mt-2"><i class="bi bi-plus-lg me-1"></i> Add First Item</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4" data-bs-toggle="tooltip" title="Item name">
                                    <i class="bi bi-tag-fill"></i>
                                </th>
                                <th data-bs-toggle="tooltip" title="Price">
                                    <i class="bi bi-currency-dollar"></i>
                                </th>
                                <th data-bs-toggle="tooltip" title="Stock quantity">
                                    <i class="bi bi-box"></i>
                                </th>
                                <th data-bs-toggle="tooltip" title="Toggle availability">
                                    <i class="bi bi-power"></i>
                                </th>
                                <th class="text-end pe-4" data-bs-toggle="tooltip" title="Actions">
                                    <i class="bi bi-gear"></i>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentItems as $item): ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="item-name"><?= htmlspecialchars($item['name']) ?></span>
                                        <?php if (!empty($item['description'])): ?>
                                            <span class="item-desc" title="<?= htmlspecialchars($item['description']) ?>"><?= htmlspecialchars($item['description']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold">₦<?= number_format($item['price'], 2) ?></td>
                                    <td><?= (int)$item['stock_count'] ?></td>
                                    <td>
                                        <form action="dashboard.php" method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_item_status">
                                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="current_avail" value="<?= $item['is_available'] ?>">
                                            <button type="submit" class="btn btn-sm btn-icon-only <?= $item['is_available'] ? 'text-success' : 'text-muted' ?>"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="<?= $item['is_available'] ? 'Click to mark out of stock' : 'Click to mark in stock' ?>">
                                                <i class="bi <?= $item['is_available'] ? 'bi-toggle-on' : 'bi-toggle-off' ?>" style="font-size:1.2rem;"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="inventory.php?action=edit&id=<?= $item['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill" title="Edit item" data-bs-toggle="tooltip">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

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