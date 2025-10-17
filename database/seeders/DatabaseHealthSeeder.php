<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Project;

class DatabaseHealthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Ambil ID proyek berdasarkan nama yang sudah ada di tabel 'projects'.
        $project1 = Project::where('name', 'Web Server Production')->first();
        $project2 = Project::where('name', 'API Server')->first();
        $project3 = Project::where('name', 'Development Server')->first();

        // Cek apakah proyek-proyek tersebut sudah ada.
        if (!$project1 || !$project2 || !$project3) {
            $this->command->warn('Proyek yang dibutuhkan tidak ditemukan. Pastikan ProjectSeeder sudah dijalankan terlebih dahulu.');
            return;
        }

        // Hapus data lama untuk mencegah duplikasi
        DB::table('database_healths')->truncate();

        // Data dummy untuk database health
        $healthData = [
            [
                'project_id' => $project1->id,
                'is_connected' => true,
                'response_time' => 12.5,
                'active_connections' => 50,
                'max_connections' => 200,
                'database_size' => '1.2 GB',
                'slow_queries' => json_encode([
                    ['query' => 'SELECT * FROM users WHERE status = 0', 'duration' => 500, 'count' => 5],
                    ['query' => 'UPDATE products SET price = price * 1.1 WHERE category_id = 1', 'duration' => 300, 'count' => 2]
                ]),
                'version' => 'PostgreSQL 14.5',
                'cache_hit_ratio' => 0.95,
                'table_sizes' => json_encode([
                    ['table_name' => 'users', 'size' => '500 MB'],
                    ['table_name' => 'orders', 'size' => '200 MB']
                ]),
                'checked_at' => Carbon::now()->subMinutes(5),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'project_id' => $project2->id,
                'is_connected' => true,
                'response_time' => 25.8,
                'active_connections' => 80,
                'max_connections' => 200,
                'database_size' => '1.3 GB',
                'slow_queries' => json_encode([
                    ['query' => 'SELECT COUNT(*) FROM logs', 'duration' => 600, 'count' => 10]
                ]),
                'version' => 'PostgreSQL 14.5',
                'cache_hit_ratio' => 0.88,
                'table_sizes' => json_encode([
                    ['table_name' => 'logs', 'size' => '800 MB'],
                ]),
                'checked_at' => Carbon::now()->subMinutes(15),
                'created_at' => Carbon::now()->subMinutes(10),
                'updated_at' => Carbon::now()->subMinutes(10),
            ],
            [
                'project_id' => $project3->id,
                'is_connected' => false,
                'response_time' => 0.0,
                'active_connections' => 0,
                'max_connections' => 100,
                'database_size' => null,
                'slow_queries' => json_encode([]),
                'version' => 'MySQL 8.0',
                'cache_hit_ratio' => 0.0,
                'table_sizes' => json_encode([]),
                'checked_at' => Carbon::now()->subHours(1),
                'created_at' => Carbon::now()->subHours(1),
                'updated_at' => Carbon::now()->subHours(1),
            ],
        ];

        // Masukkan data ke dalam tabel
        DB::table('database_healths')->insert($healthData);
    }
}