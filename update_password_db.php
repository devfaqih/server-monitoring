<?php

// Pastikan file ini berada di root proyek Laravel Anda
// dan dijalankan dari terminal dengan 'php update_password_db.php'

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

// Muat .env untuk mendapatkan konfigurasi database
require __DIR__.'/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Dapatkan APP_KEY dari .env
$key = $_ENV['APP_KEY'];
if (empty($key)) {
    die("Kesalahan: APP_KEY tidak ditemukan di file .env Anda.");
}

// Inisialisasi Encrypter
$encrypter = new \Illuminate\Encryption\Encrypter(base64_decode(substr($key, 7)), 'AES-256-CBC');

// String terenkripsi yang berhasil dari uji coba sebelumnya
// GANTI ini dengan string terenkripsi yang dihasilkan oleh skrip test_encryption.php Anda
$encrypted_password = 'eyJpdiI6ImI2dmd0a2tVT1JuazN2SWh1NkU2enc9PSIsInZhbHVlIjoicHhERzV6OFdOUjhFblpUT3NIS2Z5QT09IiwibWFjIjoiNDg2ODc5MWY4N2Q0NTVkMzM3MGI2Y2NhNGNiMjZlNGNlOWVhMzExNGI3NWQ5Y2JkMDg3ZjU2NzdkZTU3NDBkYyIsInRhZyI6IiJ9';

// ID proyek yang ingin Anda perbarui.
// Anda dapat menemukan ID ini dari URL atau database (misalnya, /projects/1).
$project_id = 11; // GANTI INI dengan ID proyek yang benar

// Ganti detail database dengan milik Anda jika perlu
$database_config = [
    'driver' => 'pgsql',
    'host' => '127.0.0.1',
    'port' => '5432',
    'database' => 'server-monitoring', // GANTI dengan nama database Anda
    'username' => 'postgres',              // GANTI dengan nama pengguna database Anda
    'password' => 'postgres',                  // GANTI dengan kata sandi database Anda
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
];

try {
    // Buat koneksi database
    $capsule = new \Illuminate\Database\Capsule\Manager;
    $capsule->addConnection($database_config);
    $capsule->setAsGlobal();
    $capsule->bootEloquent();

    // Perbarui kolom 'password' di tabel 'projects'
    $affectedRows = DB::table('projects')
        ->where('id', $project_id)
        ->update(['password' => $encrypted_password]);

    if ($affectedRows > 0) {
        echo "✅ Berhasil! Kata sandi proyek dengan ID {$project_id} telah diperbarui di database.\n";
        echo "Silakan coba kembali menjalankan skrip pemantauan Anda.\n";
    } else {
        echo "⚠️ Peringatan: Tidak ada baris yang diperbarui. Pastikan ID proyek ({$project_id}) sudah benar.\n";
    }

} catch (\Exception $e) {
    die("❌ Terjadi kesalahan saat menghubungkan ke database atau memperbarui data: " . $e->getMessage() . "\n");
}
