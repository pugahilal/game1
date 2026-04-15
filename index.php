<?php
require_once __DIR__ . '/koneksi.php';

$games = dbFetchAll($conn, "SELECT * FROM kategori_game WHERE status = 1 ORDER BY urutan ASC, nama ASC");
$popularNames = ['Mobile Legends', 'Free Fire', 'PUBG Mobile', 'Valorant', 'Roblox'];
$setting = dbFetchOne($conn, "SELECT * FROM setting_api ORDER BY id DESC LIMIT 1");

$bannerTitle = trim((string)($setting['banner_title'] ?? 'Topup Game Otomatis dan Cepat'));
$bannerSubtitle = trim((string)($setting['banner_subtitle'] ?? 'Bayar via Midtrans, pesanan langsung diproses ke Digiflazz setelah pembayaran sukses.'));
$bannerImage = trim((string)($setting['banner_image_url'] ?? ''));
$bannerLink = trim((string)($setting['banner_link'] ?? (SITE_URL . '/topup.php')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(SITE_NAME) ?> - Topup Game Murah</title>
    <link rel="stylesheet" href="<?= e(SITE_URL) ?>/assets/css/style.css">
</head>
<body>
    <header class="container topbar">
        <div class="logo">Topup<span>Store</span></div>
        <nav>
            <a href="<?= e(SITE_URL) ?>/index.php">Home</a>
            <a href="<?= e(SITE_URL) ?>/topup.php">Topup</a>
            <a href="<?= e(SITE_URL) ?>/admin/login.php">Admin</a>
        </nav>
    </header>

    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div>
                    <h1><?= e($bannerTitle) ?></h1>
                    <p><?= e($bannerSubtitle) ?></p>
                    <a href="<?= e($bannerLink) ?>" class="btn btn-primary">Mulai Topup</a>
                </div>
                <?php if ($bannerImage !== ''): ?>
                    <img src="<?= e($bannerImage) ?>" alt="Banner Promo" class="hero-image">
                <?php endif; ?>
            </div>
        </div>
    </section>

    <main class="container">
        <section class="card">
            <h2>Promo Hari Ini</h2>
            <div class="banner">Diskon hingga 10% untuk topup game populer!</div>
        </section>

        <section class="card">
            <h2>Game Populer</h2>
            <div class="grid">
                <?php foreach ($popularNames as $name): ?>
                    <div class="game-pill"><?= e($name) ?></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <h2>Daftar Game</h2>
            <div class="game-list">
                <?php foreach ($games as $game): ?>
                    <a class="game-item" href="<?= e(SITE_URL) ?>/topup.php?game=<?= (int)$game['id'] ?>">
                        <?php if (!empty($game['image_url'])): ?>
                            <img src="<?= e($game['image_url']) ?>" alt="<?= e($game['nama']) ?>" class="game-thumb">
                        <?php else: ?>
                            <div class="game-icon"><?= e($game['icon'] ?: '🎮') ?></div>
                        <?php endif; ?>
                        <div>
                            <h3><?= e($game['nama']) ?></h3>
                            <p><?= e($game['deskripsi'] ?: 'Topup cepat dan aman') ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
                <?php if (empty($games)): ?>
                    <p>Belum ada game aktif. Tambahkan lewat panel admin.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
