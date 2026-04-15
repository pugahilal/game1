# Topup Game Store (PHP Native)

## Stack
- PHP Native
- HTML/CSS/JavaScript
- MySQL
- Midtrans (payment gateway)
- Digiflazz (supplier topup)

## Setup Cepat
1. Buat database baru, misal `db_topup_game`.
2. Import file `sql/schema.sql`.
3. Edit `config.php`:
   - `SITE_URL`
   - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
   - kredensial Midtrans dan Digiflazz
4. Buka website: `SITE_URL/index.php`.
5. Login admin: `SITE_URL/admin/login.php`
   - default user: `admin`
   - default pass: `admin123`

## Alur Otomatis
1. User pilih game + nominal.
2. `bayar.php` membuat transaksi Midtrans Snap dan simpan transaksi lokal.
3. User bayar via Midtrans.
4. `callback.php` menerima callback sukses.
5. Sistem auto order ke Digiflazz.
6. Status transaksi terupdate dan bisa dilihat di `detail.php` / admin.

## Catatan Penting
- Aktifkan HTTPS di hosting jika tersedia.
- Untuk produksi, ganti `MIDTRANS_MODE` dan `DIGIFLAZZ_MODE` di `config.php`.
- Pastikan URL callback Midtrans mengarah ke `SITE_URL/callback.php`.
