<?php
session_start();
require_once 'config/db.php';

// Authentication Check
if (!isset($_SESSION['user_id']) || empty($_SESSION['store_id'])) {
    header('Location: login.php');
    exit;
}

$storeId  = (int)$_SESSION['store_id'];
$errors   = [];
$flashMsg = $_SESSION['flash_msg'] ?? null;
unset($_SESSION['flash_msg']);

// POST REQUEST HANDLERS (Create, Update, Delete, Quick Toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. CREATE ITEM
    if ($action === 'create_item') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $stockCount  = filter_var($_POST['stock_count'] ?? 1, FILTER_VALIDATE_INT);
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (empty($name)) {
            $errors[] = "Item name is required.";
        }
        if ($price === false || $price < 0) {
            $errors[] = "Please provide a valid price (0 or greater).";
        }
        if ($stockCount === false || $stockCount < 0) {
            $errors[] = "Stock quantity must be a valid number.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO inventory (store_id, name, description, price, stock_count, is_available) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$storeId, $name, $description, $price, $stockCount, $isAvailable]);

            $_SESSION['flash_msg'] = "Item '{$name}' added to inventory successfully.";
            header('Location: inventory.php');
            exit;
        }
    }

    // 2. UPDATE ITEM
    if ($action === 'update_item') {
        $itemId      = (int)($_POST['item_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $stockCount  = filter_var($_POST['stock_count'] ?? 0, FILTER_VALIDATE_INT);
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (empty($name)) {
            $errors[] = "Item name is required.";
        }
        if ($price === false || $price < 0) {
            $errors[] = "Please provide a valid price.";
        }
        if ($stockCount === false || $stockCount < 0) {
            $errors[] = "Stock quantity must be a valid number.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE inventory 
                SET name = ?, description = ?, price = ?, stock_count = ?, is_available = ? 
                WHERE id = ? AND store_id = ?
            ");
            $stmt->execute([$name, $description, $price, $stockCount, $isAvailable, $itemId, $storeId]);

            $_SESSION['flash_msg'] = "Item updated successfully.";
            header('Location: inventory.php');
            exit;
        }
    }

    // 3. DELETE ITEM
    if ($action === 'delete_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        
        $stmt = $pdo->prepare("DELETE FROM inventory WHERE id = ? AND store_id = ?");
        $stmt->execute([$itemId, $storeId]);

        $_SESSION['flash_msg'] = "Item deleted from inventory.";
        header('Location: inventory.php');
        exit;
    }

    // 4. QUICK TOGGLE AVAILABILITY
    if ($action === 'toggle_status') {
        $itemId       = (int)($_POST['item_id'] ?? 0);
        $currentAvail = (int)($_POST['current_avail'] ?? 0);
        $newAvail     = $currentAvail === 1 ? 0 : 1;

        $stmt = $pdo->prepare("UPDATE inventory SET is_available = ? WHERE id = ? AND store_id = ?");
        $stmt->execute([$newAvail, $itemId, $storeId]);

        $_SESSION['flash_msg'] = "Item availability status updated.";
        header('Location: inventory.php');
        exit;
    }
}

// GET DATA & SEARCH FILTERS
$search = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? 'all';
$editItem = null;

// FETCH ITEM FOR EDIT MODE
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editId = (int)$_GET['id'];
    $editStmt = $pdo->prepare("SELECT * FROM inventory WHERE id = ? AND store_id = ? LIMIT 1");
    $editStmt->execute([$editId, $storeId]);
    $editItem = $editStmt->fetch();
}

// BUILD INVENTORY QUERY
$query = "SELECT * FROM inventory WHERE store_id = ?";
$params = [$storeId];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($filterStatus === 'in_stock') {
    $query .= " AND is_available = 1";
} elseif ($filterStatus === 'out_of_stock') {
    $query .= " AND is_available = 0";
}

$query .= " ORDER BY id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Inventory — Fluxinet</title>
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
            padding: 0 10px;
            position: relative;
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

        /* ── Table ── */
        .table {
            --bs-table-hover-bg: rgba(40, 160, 101, 0.04);
            margin-bottom: 0;
        }
        .table thead th {
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-500);
            border-bottom: 2px solid var(--gray-100);
            padding: 0.9rem 0.75rem;
        }
        .table tbody td {
            vertical-align: middle;
            padding: 0.9rem 0.75rem;
            border-bottom: 1px solid var(--gray-100);
        }
        .table .item-name {
            font-weight: 600;
            color: var(--dark);
        }
        .table .item-desc {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            font-size: 0.82rem;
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
        .btn-icon-only.text-danger:hover {
            background-color: #f8d7da;
            border-color: #f1aeb5;
            color: #dc3545;
        }
        .btn-icon-only.text-primary:hover {
            background-color: var(--green-50);
            border-color: var(--green-200);
            color: var(--green-700);
        }
        .btn-icon-only.text-muted:hover {
            background-color: var(--gray-100);
            border-color: var(--gray-200);
            color: var(--gray-700);
        }
        .btn-icon-only.text-success:hover {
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

        .btn {
            border: none !important;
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
                <li class="nav-item"><a class="nav-link nav-link-custom" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="inventory.php"><i class="bi bi-box-seam me-2"></i>Inventory</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="store-profile.php"><i class="bi bi-shop me-2"></i>Profile</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="store-details.php?id=<?= $storeId ?>" target="_blank">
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

    <!-- ERRORS NOTIFICATION -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- LEFT COLUMN: ADD / EDIT ITEM FORM -->
        <div class="col-lg-4">
            <div class="card-fluxinet p-4 sticky-top" style="top: 80px;">
                <h5 class="fw-bold mb-3" style="color: var(--green-700);">
                    <i class="bi <?= $editItem ? 'bi-pencil-square' : 'bi-plus-circle-fill' ?> me-2"></i>
                    <?= $editItem ? 'Edit Item' : 'Add New Item' ?>
                </h5>

                <form action="inventory.php" method="POST">
                    <input type="hidden" name="action" value="<?= $editItem ? 'update_item' : 'create_item' ?>">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="item_id" value="<?= $editItem['id'] ?>">
                    <?php endif; ?>

                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="Item Name" 
                               value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required>
                        <label for="name"><i class="bi bi-tag-fill me-1"></i>Item Name <span class="text-danger">*</span></label>
                    </div>

                    <div class="form-floating mb-3">
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Description / Specs"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
                        <label for="description"><i class="bi bi-card-text me-1"></i>Description</label>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="form-floating">
                                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" 
                                       placeholder="Price (₦)" 
                                       value="<?= htmlspecialchars($editItem['price'] ?? '0.00') ?>" required>
                                <label for="price"><i class="bi bi-currency-dollar me-1"></i>Price (₦) <span class="text-danger">*</span></label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-floating">
                                <input type="number" min="0" class="form-control" id="stock_count" name="stock_count" 
                                       placeholder="Stock Qty" 
                                       value="<?= htmlspecialchars($editItem['stock_count'] ?? '1') ?>" required>
                                <label for="stock_count"><i class="bi bi-box me-1"></i>Stock Qty</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="is_available" name="is_available" value="1" 
                               <?= (!isset($editItem) || $editItem['is_available'] == 1) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="is_available">
                            <i class="bi bi-check2-circle me-1"></i>In Stock & Searchable
                        </label>
                    </div>

                    <button type="submit" class="btn btn-fluxinet w-100 py-2">
                        <i class="bi <?= $editItem ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i>
                        <?= $editItem ? 'Update Item' : 'Add to Store Inventory' ?>
                    </button>

                    <?php if ($editItem): ?>
                        <a href="inventory.php" class="btn btn-outline-secondary w-100 mt-2 py-1 btn-sm">
                            <i class="bi bi-x-circle me-1"></i>Cancel Editing
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- RIGHT COLUMN: SEARCH & INVENTORY TABLE -->
        <div class="col-lg-8">
            <div class="card-fluxinet">
                
                <!-- FILTER & SEARCH BAR -->
                <div class="card-header bg-white py-3 border-bottom">
                    <form action="inventory.php" method="GET" class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" class="form-control border-start-0" name="search" 
                                       value="<?= htmlspecialchars($search) ?>" placeholder="Search items...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status" onchange="this.form.submit()">
                                <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All Items</option>
                                <option value="in_stock" <?= $filterStatus === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                                <option value="out_of_stock" <?= $filterStatus === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-outline-secondary btn-sm py-2" title="Apply filters" data-bs-toggle="tooltip">
                                <i class="bi bi-funnel"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TABLE CONTENT -->
                <div class="card-body p-0">
                    <?php if (empty($items)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-search display-4 text-muted d-block mb-3"></i>
                            <h5 class="fw-semibold">No inventory items found</h5>
                            <p class="text-muted">Try adjusting your search or add a new item.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th class="ps-4" data-bs-toggle="tooltip" title="Item details"><i class="bi bi-info-circle"></i></th>
                                        <th data-bs-toggle="tooltip" title="Price"><i class="bi bi-currency-dollar"></i></th>
                                        <th data-bs-toggle="tooltip" title="Stock quantity"><i class="bi bi-box"></i></th>
                                        <th data-bs-toggle="tooltip" title="Availability status"><i class="bi bi-power"></i></th>
                                        <th class="text-end pe-4" data-bs-toggle="tooltip" title="Actions"><i class="bi bi-gear"></i></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                                <?php if (!empty($item['description'])): ?>
                                                    <span class="item-desc" title="<?= htmlspecialchars($item['description']) ?>"><?= htmlspecialchars($item['description']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-semibold">₦<?= number_format($item['price'], 2) ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= (int)$item['stock_count'] ?></span></td>
                                            <td>
                                                <form action="inventory.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle_status">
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
                                                <div class="d-inline-flex gap-1">
                                                    <a href="inventory.php?action=edit&id=<?= $item['id'] ?>" class="btn btn-sm btn-icon-only text-primary" title="Edit item" data-bs-toggle="tooltip">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="inventory.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this item?');">
                                                        <input type="hidden" name="action" value="delete_item">
                                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-icon-only text-danger" title="Delete item" data-bs-toggle="tooltip">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-footer bg-white text-muted small py-3 border-top d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-collection me-1"></i><?= count($items) ?> items</span>
                    <span><i class="bi bi-geo-alt me-1"></i>Fluxinet Proximity Inventory Engine</span>
                </div>

            </div>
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