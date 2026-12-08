<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

class SetupCommand extends Command
{
    protected $signature = 'app:setup
        {--fresh : Hapus SEMUA tabel lalu bangun ulang dari nol (data hilang)}
        {--no-demo : Jangan isi barang contoh}
        {--akun : Hanya sinkronkan akun login dari .env}';

    protected $description = 'Membuat database, seluruh struktur tabel, data awal, dan akun login dari .env';

    private const PLACEHOLDER_PASSWORD = 'GantiSandi123';

    public function handle(): int
    {
        if (! $this->accountsAreValid()) {
            return self::FAILURE;
        }

        if (! $this->option('akun')) {
            $this->createDatabaseIfMissing();
        }

        try {
            DB::purge();
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->components->error('Tidak bisa terhubung ke MySQL: '.strtok($e->getMessage(), "\n"));
            $this->line('Periksa DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env.');
            $this->line('Untuk MySQL cloud yang mewajibkan SSL, isi juga MYSQL_ATTR_SSL_CA.');

            return self::FAILURE;
        }

        if ($this->option('akun')) {
            if (! Schema::hasTable('users')) {
                $this->components->error('Tabel belum ada. Jalankan dulu: php artisan app:setup');

                return self::FAILURE;
            }
            $this->reportAccounts(User::syncFromConfig());

            return self::SUCCESS;
        }

        if ($this->option('fresh')) {
            if (! $this->confirm('Semua tabel dan datanya akan DIHAPUS lalu dibuat ulang. Lanjut?')) {
                return self::FAILURE;
            }
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        // Data awal: akun login, kategori, lokasi, dan (opsional) barang contoh
        config(['app.seed_demo' => ! $this->option('no-demo')]);
        $this->call('db:seed', ['--force' => true]);

        $this->newLine();
        $this->components->info('Struktur database siap dipakai.');
        $this->reportAccounts(User::where('role', '!=', '')->get()->mapWithKeys(fn ($u) => [$u->role => $u->username])->all());
        $this->line('Jalankan aplikasi dengan: php artisan serve  →  http://localhost:8000');

        return self::SUCCESS;
    }

    private function accountsAreValid(): bool
    {
        $c = config('accounts.admin');

        if (blank($c['username']) || blank($c['password'])) {
            $this->components->error('ADMIN_USERNAME dan ADMIN_PASSWORD di .env wajib diisi.');

            return false;
        }

        if (app()->isProduction() && $c['password'] === self::PLACEHOLDER_PASSWORD) {
            $this->components->error('Ganti ADMIN_PASSWORD di .env, jangan pakai nilai bawaan.');

            return false;
        }

        return true;
    }

    /** Membuat database kosong bila belum ada (butuh hak CREATE; jika ditolak, lanjut saja). */
    private function createDatabaseIfMissing(): void
    {
        $c = config('database.connections.mysql');

        try {
            $options = ($c['options'] ?? []) + [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
            $pdo = new PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password'], $options);
            $name = str_replace('`', '', (string) $c['database']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->components->info("Database `{$name}` siap.");
        } catch (Throwable $e) {
            $this->components->warn('Database tidak dibuat otomatis ('.strtok($e->getMessage(), "\n").'). Pastikan sudah dibuat manual.');
        }
    }

    private function reportAccounts(array $accounts): void
    {
        foreach ($accounts as $role => $username) {
            $this->components->twoColumnDetail($role === 'admin' ? 'Admin' : 'Staf RT', "username: {$username} (sandi sesuai .env)");
        }
    }
}
