<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // Tentukan semua tipe alert yang valid, termasuk yang baru
        $validTypes = [
            'server_down', 'high_cpu', 'high_memory', 'high_disk',
            'db_down', 'slow_response',
            'app_down', 'http_error', 'slow_app_response', 'php_fpm_down', 'redis_down'
        ];
        
        // Buat daftar nilai yang akan digunakan dalam SQL
        $validTypesString = "'" . implode("', '", $validTypes) . "'";
        
        // Hapus constraint lama jika ada
        DB::statement('ALTER TABLE alerts DROP CONSTRAINT IF EXISTS alerts_type_check;');

        // Tambahkan constraint baru dengan semua nilai yang valid
        DB::statement("ALTER TABLE alerts ADD CONSTRAINT alerts_type_check CHECK (type IN ($validTypesString));");
    }

    /**
     * Hapus migrasi.
     */
    public function down(): void
    {
        // Tentukan semua tipe alert yang valid sebelumnya
        $validTypes = [
            'server_down', 'high_cpu', 'high_memory', 'high_disk',
            'db_down', 'slow_response'
        ];
        $validTypesString = "'" . implode("', '", $validTypes) . "'";

        DB::statement('ALTER TABLE alerts DROP CONSTRAINT IF EXISTS alerts_type_check;');
        DB::statement("ALTER TABLE alerts ADD CONSTRAINT alerts_type_check CHECK (type IN ($validTypesString));");
    }
};
