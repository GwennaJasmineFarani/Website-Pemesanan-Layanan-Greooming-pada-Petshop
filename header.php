
<?php
$page_title = $page_title ?? 'PawCare Grooming';

$user = $_SESSION['user'] ?? null;
$is_admin = $user && ($user['role'] ?? '') === 'admin';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($page_title) ?> - PawCare Grooming</title>

    <link rel="stylesheet" href="style.css?v=5">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap"
          rel="stylesheet">
</head>

<body>

<header class="site-header">

    <div class="nav">

        <a href="index.php" class="brand">
            <span class="brand-icon">🐾</span>
            PawCare
        </a>

        <nav class="main-nav">

            <?php if ($user): ?>

                <a href="index.php">Beranda</a>

                <?php if ($is_admin): ?>

                    <a href="admin.php">Dashboard Admin</a>
                    <a href="admin_bookings.php">Pengelolaan Pesanan</a>
                    <a href="admin_services.php">Pengelolaan Layanan</a>

                <?php else: ?>

                    <a href="my_bookings.php">Pesanan Saya</a>
                    <a href="booking.php">Booking</a>

                <?php endif; ?>

                <span class="nav-user">
                    Hai, <?= htmlspecialchars($user['name'] ?? 'Pengguna') ?>
                </span>

                <a href="logout.php" class="nav-cta">Keluar</a>

            <?php else: ?>

                <a href="index.php">Beranda</a>
                <a href="login.php">Masuk</a>
                <a href="register.php" class="nav-cta">Daftar</a>

            <?php endif; ?>

        </nav>

    </div>

</header>

<main class="container">
