<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;

class InstallApp extends Command
{
    protected $signature = 'app:install {--clean : Instalasi bersih (tanpa data contoh)}';

    protected $description = 'Pasang aplikasi: buat .env, kunci aplikasi, database, tabel, dan data awal';

    public function handle(): int
    {
        $env = base_path('.env');
        if (! file_exists($env) && file_exists($env.'.example')) {
            copy($env.'.example', $env);
            $this->info('File .env dibuat dari .env.example');
        }

        if (! preg_match('/^APP_KEY=base64:/m', (string) file_get_contents($env))) {
            $this->call('key:generate', ['--force' => true]);
        }

        // Muat ulang konfigurasi setelah .env berubah (DB_*)
        $conn = config('database.connections.mysql');
        $dbName = $conn['database'];

        try {
            $pdo = new PDO("mysql:host={$conn['host']};port={$conn['port']}", $conn['username'], $conn['password'] ?? '');
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->info("Database '{$dbName}' siap.");
        } catch (\Throwable $e) {
            $this->error('Tidak dapat terhubung ke MySQL: '.$e->getMessage());
            $this->line('Pastikan MySQL sudah menyala dan DB_USERNAME / DB_PASSWORD di file .env benar.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', array_filter(['--force' => true, '--class' => $this->option('clean') ? 'BaseSeeder' : null]));

        $this->newLine();
        $this->info('Selesai! Buka aplikasi di browser.');
        $this->line('Login: admin@nusaerp.id  /  admin123  (segera ganti password Anda)');

        return self::SUCCESS;
    }
}
