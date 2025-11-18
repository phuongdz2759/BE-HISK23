<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class Tenant extends Model
{
    use SoftDeletes;

    protected $table = 'tenants';

    protected $connection = 'mysql'; // Luôn dùng connection chính để lưu thông tin tenant

    protected $fillable = [
        'name',
        'domain',
        'database',
        'db_host',
        'db_port',
        'db_username',
        'db_password',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * Tạo connection động cho tenant này
     */
    public function configureConnection(): void
    {
        // Lấy config mặc định từ config/database.php
        $defaultConfig = config('database.connections.tenant', []);

        // Merge với thông tin tenant cụ thể
        $connectionConfig = array_merge($defaultConfig, [
            'driver' => 'mysql',
            'host' => $this->db_host,
            'port' => $this->db_port,
            'database' => $this->database,
            'username' => $this->db_username,
            'password' => $this->db_password,
            'charset' => $defaultConfig['charset'] ?? 'utf8mb4',
            'collation' => $defaultConfig['collation'] ?? 'utf8mb4_unicode_ci',
            'prefix' => $defaultConfig['prefix'] ?? '',
            'prefix_indexes' => $defaultConfig['prefix_indexes'] ?? true,
            'strict' => $defaultConfig['strict'] ?? true,
            'engine' => $defaultConfig['engine'] ?? null,
            'options' => $defaultConfig['options'] ?? [],
        ]);

        // Đặt connection config
        Config::set('database.connections.tenant', $connectionConfig);

        // Xóa cache connection cũ
        DB::purge('tenant');

        // Kết nối tới database mới
        DB::reconnect('tenant');

        // Đặt connection mặc định
        Config::set('database.default', 'tenant');
    }

    /**
     * Tìm tenant theo domain
     */
    public static function findByDomain(string $domain): ?self
    {
        return static::where('domain', $domain)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Tạo database mới cho tenant
     */
    public function createDatabase(): bool
    {
        try {
            // Kết nối tới MySQL server (không chỉ định database)
            $connection = DB::connection('mysql');

            // Tạo database
            $connection->statement("CREATE DATABASE IF NOT EXISTS `{$this->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to create database for tenant {$this->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xóa database của tenant
     */
    public function dropDatabase(): bool
    {
        try {
            $connection = DB::connection('mysql');
            $connection->statement("DROP DATABASE IF EXISTS `{$this->database}`");
            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to drop database for tenant {$this->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Chạy migrations cho tenant
     */
    public function runMigrations(): bool
    {
        $this->configureConnection();

        try {
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations',
                '--force' => true,
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to run migrations for tenant {$this->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Chạy seeders cho tenant
     */
    public function runSeeders(array $seeders = []): bool
    {
        $this->configureConnection();

        try {
            if (empty($seeders)) {
                Artisan::call('db:seed', [
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
            } else {
                foreach ($seeders as $seeder) {
                    Artisan::call('db:seed', [
                        '--database' => 'tenant',
                        '--class' => $seeder,
                        '--force' => true,
                    ]);
                }
            }

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to run seeders for tenant {$this->id}: " . $e->getMessage());
            return false;
        }
    }
}
