<?php

// Pastikan file ini berada di root proyek Laravel Anda
// dan dijalankan dari terminal dengan 'php test_encryption.php'

require __DIR__.'/vendor/autoload.php';

// Muat .env untuk mendapatkan APP_KEY
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Dapatkan APP_KEY
$key = $_ENV['APP_KEY'];

// Periksa apakah APP_KEY ada
if (empty($key)) {
    die("Kesalahan: APP_KEY tidak ditemukan di file .env Anda.");
}

// Inisialisasi Encrypter
$encrypter = new \Illuminate\Encryption\Encrypter(base64_decode(substr($key, 7)), 'AES-256-CBC');

// Kata sandi yang ingin Anda uji
$password_to_encrypt = 'P@ssw0rd';

try {
    // Enkripsi kata sandi
    $encrypted_password = $encrypter->encrypt($password_to_encrypt);

    echo "=== HASIL ENKRIPSI ===\n\n";
    echo "Kata Sandi Asli: " . $password_to_encrypt . "\n";
    echo "Kata Sandi Terenkripsi: " . $encrypted_password . "\n\n";

    // Sekarang, coba dekripsi untuk verifikasi
    $decrypted_password = $encrypter->decrypt($encrypted_password);
    echo "Hasil Dekripsi: " . $decrypted_password . "\n\n";

    if ($decrypted_password === $password_to_encrypt) {
        echo "✅ Verifikasi berhasil! Proses enkripsi dan dekripsi berfungsi dengan benar.\n";
        echo "String terenkripsi di atas dapat Anda gunakan untuk memperbarui database secara manual atau dengan perintah Artisan.\n";
    } else {
        echo "❌ Verifikasi gagal. Ada masalah pada proses enkripsi/dekripsi.\n";
    }
} catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
    echo "❌ Terjadi kesalahan dekripsi: " . $e->getMessage() . "\n";
    echo "Ini kemungkinan besar menunjukkan APP_KEY yang salah atau data terenkripsi yang rusak.\n";
} catch (\Exception $e) {
    echo "❌ Terjadi kesalahan lain: " . $e->getMessage() . "\n";
}

?>
