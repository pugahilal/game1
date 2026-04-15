<?php
require_once __DIR__ . '/koneksi.php';

$selectedGameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$games = dbFetchAll($conn, "SELECT * FROM kategori_game WHERE status=1 ORDER BY urutan ASC, nama ASC");

$selectedGame = null;
if ($selectedGameId > 0) {
    $selectedGame = dbFetchOne($conn, "SELECT * FROM kategori_game WHERE id=$selectedGameId AND status=1 LIMIT 1");
}

$products = [];
if ($selectedGame) {
    $products = dbFetchAll($conn, "SELECT p.*, k.image_url AS game_image_url FROM produk p JOIN kategori_game k ON p.kategori_id=k.id WHERE p.kategori_id=" . (int)$selectedGame['id'] . " AND p.status=1 ORDER BY p.harga_jual ASC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Topup - <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(SITE_URL) ?>/assets/css/style.css">
</head>
<body>
<main class="container page">
    <h1>Topup Game</h1>

    <section class="card">
        <h2>1. Pilih Game</h2>
        <div class="grid">
            <?php foreach ($games as $game): ?>
                <a class="game-pill <?= $selectedGameId === (int)$game['id'] ? 'active' : '' ?>" href="?game=<?= (int)$game['id'] ?>">
                    <?= e($game['icon'] ?: '🎮') ?> <?= e($game['nama']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($selectedGame): ?>
        <section class="card">
            <h2>2. Isi Data & Pilih Nominal</h2>
            <form action="<?= e(SITE_URL) ?>/bayar.php" method="POST">
                <input type="hidden" name="game_id" value="<?= (int)$selectedGame['id'] ?>">

                <label><?= e($selectedGame['label_userid'] ?: 'User ID') ?></label>
                <input type="text" name="user_id_game" required maxlength="60">

                <?php if ((int)$selectedGame['butuh_zoneid'] === 1): ?>
                    <label><?= e($selectedGame['label_zoneid'] ?: 'Zone ID') ?></label>
                    <input type="text" name="zone_id_game" required maxlength="60">
                <?php endif; ?>

                <label>Email (opsional)</label>
                <input type="email" name="email" maxlength="120">

                <label>No HP (opsional)</label>
                <input type="text" name="no_hp" maxlength="20">

                <label>Pilih Nominal</label>
                <select name="produk_id" required>
                    <option value="">-- Pilih nominal --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int)$product['id'] ?>">
                            <?= e($product['nama']) ?> - <?= rupiah((int)$product['harga_jual']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($products)): ?>
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <?php $productImage = $product['image_url'] ?: $product['game_image_url']; ?>
                                <?php if (!empty($productImage)): ?>
                                    <img src="<?= e($productImage) ?>" alt="<?= e($product['nama']) ?>" class="product-image">
                                <?php else: ?>
                                    <div class="product-image-placeholder">🎮</div>
                                <?php endif; ?>
                                <div class="product-info">
                                    <strong><?= e($product['nama']) ?></strong>
                                    <span><?= rupiah((int)$product['harga_jual']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="banner">
                    Pembayaran diproses melalui Midtrans. Anda bisa memilih QRIS, e-wallet, virtual account, dan metode lain di halaman pembayaran Midtrans.
                </div>

                <button type="submit" class="btn btn-primary">Lanjut Bayar</button>
            </form>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
