<?php
$in_admin = str_contains($_SERVER['SCRIPT_NAME'], '/admin/');
$assets_prefix = $in_admin ? '../' : '';
$home_url = $in_admin ? '../index.php' : 'index.php';
$dash_url = (($_SESSION['role'] ?? '') === 'customer')
    ? ($in_admin ? '../customer_dashboard.php' : 'customer_dashboard.php')
    : ($in_admin ? 'index.php' : 'admin/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Access Denied | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="<?= $assets_prefix ?>assets/bootstrap.min.css">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            width: 100%;
        }

        .error-hero {
            position: relative;
            min-height: 100vh;
            width: 100%;
            background-image: url('<?= $assets_prefix ?>assets/403-gate.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
        }

        /* Subtle dark-green gradient overlay so text stays readable */
        .error-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(17, 42, 31, 0.35) 0%,
                rgba(17, 42, 31, 0.72) 100%
            );
            z-index: 1;
        }

        .error-content {
            position: relative;
            z-index: 2;
            max-width: 560px;
            width: 100%;
            text-align: center;
            color: #ffffff;
            background: rgba(27, 67, 50, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }

        .error-badge {
            display: inline-block;
            background-color: #e9c46a;
            color: #1b4332;
            font-weight: 700;
            font-size: 0.78rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 0.4rem 1rem;
            border-radius: 999px;
            margin-bottom: 1rem;
        }

        .error-title {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 800;
            margin-bottom: 0.75rem;
            letter-spacing: -0.02em;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
        }

        .error-text {
            font-size: 1.05rem;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.92);
            margin-bottom: 1.75rem;
        }

        .btn-agro-gold {
            background-color: #e9c46a;
            color: #1b4332;
            border: none;
            font-weight: 700;
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }

        .btn-agro-gold:hover {
            background-color: #f0d07e;
            color: #143326;
            transform: translateY(-1px);
        }

        .btn-agro-outline {
            background-color: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.45);
            font-weight: 600;
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            transition: background-color 0.2s ease;
        }

        .btn-agro-outline:hover {
            background-color: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
    </style>
</head>
<body>
    <section class="error-hero">
        <div class="error-content">
            <span class="error-badge">Error 403 &bull; Restricted Area</span>
            <h1 class="error-title">Locked Gate Ahead</h1>
            <p class="error-text">
                This area of Dr. Yilma Agro-farm is reserved for authorized staff.
                Your current role (<strong><?= htmlspecialchars($_SESSION['role'] ?? 'guest') ?></strong>)
                does not have permission to view this page.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= htmlspecialchars($dash_url) ?>" class="btn btn-agro-gold">
                    Go to My Dashboard &rarr;
                </a>
                <a href="<?= htmlspecialchars($home_url) ?>" class="btn btn-agro-outline">
                    Back to Storefront
                </a>
            </div>
        </div>
    </section>
</body>
</html>