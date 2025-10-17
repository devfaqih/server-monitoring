<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;

class UpdateProjectPassword extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:update-password {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update encrypted password for a specific project';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $id = $this->argument('id');

        $project = Project::find($id);

        if (!$project) {
            $this->error("Proyek dengan ID {$id} tidak ditemukan.");
            return 1;
        }

        // Meminta kata sandi secara interaktif dan menyembunyikannya dari terminal
        $plainTextPassword = $this->secret('Masukkan kata sandi database untuk proyek ' . $project->name);

        if (!$plainTextPassword) {
            $this->error("Kata sandi tidak boleh kosong.");
            return 1;
        }

        try {
            // Enkripsi kata sandi teks biasa
            $encryptedPassword = Crypt::encryptString($plainTextPassword);
            
            // Perbarui proyek di database
            $project->database_password = $encryptedPassword;
            $project->save();

            $this->info("✅ Kata sandi proyek '{$project->name}' berhasil dienkripsi dan diperbarui.");
            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Gagal memperbarui kata sandi: " . $e->getMessage());
            return 1;
        }
    }
}