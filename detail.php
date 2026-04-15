<?php
require_once __DIR__ . '/koneksi.php';

$ref = $conn->real_escape_string($_GET['ref'] ?? '');
$trx = null;
if ($ref !== '') {
    $trx = dbFetchOne($conn, "SELECT t.*, k.nama as nama_game FROM transaksi t JOIN produk p ON t.produk_id=p.id JOIN kategori_game k ON p.kategori_id=k.id WHERE t.ref_id='$ref' LIMIT 1");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan - <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(SITE_URL) ?>/assets/css/style.css">
</head>
<body>
<main class="container page">
    <h1>Status Pesanan</h1>
    <?php if (!$trx): ?>
        <section class="card"><p>Transaksi tidak ditemukan.</p></section>
    <?php else: ?>
        <section class="card">
            <p><strong>Ref:</strong> <?= e($trx['ref_id']) ?></p>
            <p><strong>Game:</strong> <?= e($trx['nama_game']) ?></p>
            <p><strong>Produk:</strong> <?= e($trx['nama_produk']) ?></p>
            <p><strong>Total:</strong> <?= rupiah((int)$trx['total_bayar']) ?></p>
            <p><strong>Status Pembayaran:</strong> <?= e($trx['status_bayar']) ?></p>
            <p><strong>Status Order:</strong> <?= e($trx['status_order']) ?></p>
            <p><strong>Keterangan:</strong> <?= e($trx['keterangan'] ?: '-') ?></p>
            <?php if (!empty($trx['payment_url']) && $trx['status_bayar'] === STATUS_BAYAR_UNPAID): ?>
                <a class="btn btn-primary" href="<?= e($trx['payment_url']) ?>" target="_blank">Bayar Sekarang</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
