<?php
session_start();
require_once 'config/db.php';

/* Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
} */

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    // Basic Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (empty($password)) {
        $errors[] = "Please enter your password.";
    }

    if (empty($errors)) {
        try {
            // Fetch user and primary store details
            $stmt = $pdo->prepare("
                SELECT u.id AS user_id, u.full_name, u.email, u.password_hash, u.role, 
                       s.id AS store_id, s.name AS store_name 
                FROM users u 
                LEFT JOIN stores s ON u.id = s.user_id 
                WHERE u.email = ? 
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                // Set Session Variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['store_id'] = $user['store_id'] ?? null;
                $_SESSION['store_name'] = $user['store_name'] ?? 'My Store';

                // Redirect to dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = "Invalid email address or password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Login failed due to a database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Sign In — Fluxinet</title>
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

        /* ── Form Floating Customization ── */
        .form-floating > .form-control {
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--gray-200);
            transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
            padding: 1.2rem 0.75rem 0.25rem;
        }
        .form-floating > .form-control:focus {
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
            min-height: 420px;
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
                display: none;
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
                    <img src="images/people-holding-shop-open-sign.jpg" alt="Local business owner managing store">
                    <!--img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80" alt="Local business owner managing store"-->
                    <div class="overlay">
                        <h3>Manage your store with ease</h3>
                        <p>Update inventory, track availability, and connect with local shoppers.</p>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Login Form -->
            <div class="col-lg-6">
                <div class="card-fluxinet p-4 p-md-5 bg-white">
                    
                    <div class="text-center mb-4">
                        <a href="index.php" class="brand-logo mb-2">
                            <img src="images/logo.jpg" alt="Fluxinet logo">
                            Fluxinet
                        </a>
                        <h2 class="fw-bold mb-1" style="letter-spacing: -0.02em;">Welcome Back</h2>
                        <p class="text-muted mb-0">Sign in to manage your local store inventory and stock status</p>
                    </div>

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

                    <form action="login.php" method="POST" novalidate>
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="email" name="email" placeholder="Email Address" 
                                   value="<?= htmlspecialchars($email) ?>" required autofocus>
                            <label for="email">Email Address</label>
                        </div>

                        <div class="form-floating mb-4">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                            <label for="password">Password</label>
                        </div>

                        <button type="submit" class="btn btn-fluxinet btn-lg w-100 py-3 mb-3">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Sign In to Store
                        </button>

                        <div class="text-center">
                            <small class="text-muted">Don't have a vendor account? <a href="register.php" style="color:var(--green-600);" class="fw-bold text-decoration-none">Register your store</a></small>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>