<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$name    = '';
$email   = '';
$status  = null;   // 'success' | 'duplicate' | 'error' | null
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Honeypot field — real users never fill this in, bots often do.
    if (!empty($_POST['company'] ?? '')) {
        $status  = 'success'; // pretend it worked, do nothing
        $message = "You're on the list! We'll be in touch soon.";
    } else {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $status  = 'error';
            $message = 'Please enter a valid email address.';
        } elseif (mb_strlen($name) > 100) {
            $status  = 'error';
            $message = 'That name is a little too long.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO waitlist (name, email) VALUES (:name, :email)'
                );
                $stmt->execute([
                    ':name'  => $name !== '' ? $name : null,
                    ':email' => $email,
                ]);
                $status  = 'success';
                $message = "You're on the list! We'll be in touch soon.";
                $name = $email = ''; // clear the form
            } catch (PDOException $e) {
                if ((int)$e->getCode() === 23000) { // duplicate email
                    $status  = 'duplicate';
                    $message = "That email is already on the waitlist — you're all set!";
                } else {
                    $status  = 'error';
                    $message = 'Something went wrong. Please try again.';
                    error_log('Fluxinet waitlist insert failed: ' . $e->getMessage());
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Join the Waitlist — Fluxinet</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --green-800: #16452f;
        --green-700: #1a5a3c;
        --green-500: #238458;
        --green-400: #28a065;
        --lime-500: #8ac926;
        --lime-400: #a3d94f;
        --dark: #1a1e1b;
        --gray-600: #5f6861;
        --gray-200: #dde4de;
        --off-white: #fafcfa;
        --radius-lg: 16px;
        --shadow-lg: 0 14px 40px rgba(13, 31, 18, 0.09), 0 4px 12px rgba(13, 31, 18, 0.05);
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        background: radial-gradient(circle at top left, #eef8f2, var(--off-white) 60%);
        color: var(--dark);
    }
    .card {
        width: 100%;
        max-width: 440px;
        background: #fff;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        padding: 40px 36px;
        text-align: center;
    }
    .brand {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-bottom: 20px;
    }
    .brand-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--green-700), var(--green-400));
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 800;
        font-size: 1.1rem;
    }
    .brand-name {
        font-weight: 800;
        font-size: 1.3rem;
        color: var(--green-800);
        letter-spacing: -0.02em;
    }
    h1 {
        font-size: 1.5rem;
        font-weight: 800;
        margin: 0 0 8px;
        color: var(--dark);
    }
    p.subtitle {
        color: var(--gray-600);
        margin: 0 0 28px;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    form { text-align: left; }
    label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 6px;
        color: var(--dark);
    }
    input[type="text"],
    input[type="email"] {
        width: 100%;
        padding: 12px 14px;
        border: 1.5px solid var(--gray-200);
        border-radius: 10px;
        font-size: 0.95rem;
        font-family: inherit;
        margin-bottom: 16px;
        transition: border-color 0.18s ease;
    }
    input[type="text"]:focus,
    input[type="email"]:focus {
        outline: none;
        border-color: var(--green-400);
    }
    /* Honeypot — hidden from real users */
    .hp-field {
        position: absolute;
        left: -9999px;
        top: -9999px;
    }
    button {
        width: 100%;
        padding: 13px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--green-700), var(--green-500));
        color: #fff;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    button:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(35,132,88,0.25); }
    .alert {
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 0.9rem;
        margin-bottom: 20px;
        text-align: left;
    }
    .alert-success  { background: #eef8f2; color: var(--green-800); border: 1px solid #c9ebd8; }
    .alert-error    { background: #fdecec; color: #8a1f1f; border: 1px solid #f5c2c2; }
    .fine-print {
        margin-top: 20px;
        font-size: 0.78rem;
        color: var(--gray-600);
    }
</style>
</head>
<body>
<div class="card">
    <div class="brand">
        <div class="brand-icon">F</div>
        <span class="brand-name">fluxinet</span>
    </div>

    <?php if ($status === 'success' || $status === 'duplicate'): ?>
        <div class="alert alert-success">✓ <?= htmlspecialchars($message, ENT_QUOTES) ?></div>
        <h1>Thanks for joining!</h1>
        <p class="subtitle">We'll email you as soon as Fluxinet is ready.</p>
    <?php else: ?>
        <h1>Join the waitlist</h1>
        <p class="subtitle">Find the hard-to-find, right around you. Be first in line when we launch.</p>

        <?php if ($status === 'error'): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($message, ENT_QUOTES) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label for="name">Name <span style="font-weight:400;color:var(--gray-600);">(optional)</span></label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES) ?>" placeholder="Jane Doe">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES) ?>" placeholder="jane@example.com" required>

            <!-- Honeypot field: bots fill it, humans don't see it -->
            <div class="hp-field" aria-hidden="true">
                <label for="company">Company</label>
                <input type="text" id="company" name="company" tabindex="-1" autocomplete="off">
            </div>

            <button type="submit">Join the waitlist</button>
        </form>
    <?php endif; ?>

    <p class="fine-print">No spam. We'll only email you about the Fluxinet launch.</p>
</div>
</body>
</html>