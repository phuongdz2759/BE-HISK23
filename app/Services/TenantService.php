<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cache;

class TenantService
{
    /**
     * Lấy tenant hiện tại từ request
     */
    public function getCurrentTenant(): ?Tenant
    {
        // Lấy từ cache nếu có
        $cacheKey = 'current_tenant_' . request()->getHost();

        return Cache::remember($cacheKey, 3600, function () {
            // Thử lấy từ subdomain
            $host = request()->getHost();
            $subdomain = $this->extractSubdomain($host);

            if ($subdomain) {
                return Tenant::findByDomain($subdomain);
            }

            // Thử lấy từ header X-Tenant-ID hoặc X-Tenant-Domain
            $tenantId = request()->header('X-Tenant-ID');
            $tenantDomain = request()->header('X-Tenant-Domain');

            if ($tenantId) {
                return Tenant::find($tenantId);
            }

            if ($tenantDomain) {
                return Tenant::findByDomain($tenantDomain);
            }

            // Thử lấy từ query parameter (cho testing)
            $tenantId = request()->query('tenant_id');
            $tenantDomain = request()->query('tenant_domain');

            if ($tenantId) {
                return Tenant::find($tenantId);
            }

            if ($tenantDomain) {
                return Tenant::findByDomain($tenantDomain);
            }

            return null;
        });
    }

    /**
     * Trích xuất subdomain từ host
     */
    private function extractSubdomain(string $host): ?string
    {
        // Loại bỏ port nếu có
        $host = explode(':', $host)[0];

        // Nếu là localhost hoặc IP, không có subdomain
        if ($host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $parts = explode('.', $host);

        // Nếu có ít hơn 2 phần, không phải domain hợp lệ
        if (count($parts) < 2) {
            return null;
        }

        // Nếu có 3 phần trở lên, phần đầu là subdomain
        if (count($parts) >= 3) {
            return $parts[0];
        }

        return null;
    }

    /**
     * Thiết lập connection cho tenant
     */
    public function setTenantConnection(?Tenant $tenant): void
    {
        if (!$tenant) {
            // Nếu không có tenant, dùng connection mặc định
            Config::set('database.default', env('DB_CONNECTION', 'mysql'));
            return;
        }

        $tenant->configureConnection();
    }

    /**
     * Tạo tenant mới
     */
    public function createTenant(array $data): Tenant
    {
        $tenant = Tenant::create([
            'name' => $data['name'],
            'domain' => $data['domain'],
            'database' => $data['database'] ?? 'phongkham_' . strtolower($data['domain']),
            'db_host' => $data['db_host'] ?? env('DB_HOST', '127.0.0.1'),
            'db_port' => $data['db_port'] ?? env('DB_PORT', '3306'),
            'db_username' => $data['db_username'] ?? env('DB_USERNAME', 'root'),
            'db_password' => $data['db_password'] ?? env('DB_PASSWORD', ''),
            'is_active' => $data['is_active'] ?? true,
            'settings' => $data['settings'] ?? [],
        ]);

        // Tạo database
        if (!$tenant->createDatabase()) {
            throw new \Exception("Failed to create database for tenant");
        }

        // Chạy migrations
        if (!$tenant->runMigrations()) {
            throw new \Exception("Failed to run migrations for tenant");
        }

        return $tenant;
    }

    /**
     * Xóa tenant và database của nó
     */
    public function deleteTenant(Tenant $tenant): bool
    {
        // Xóa database
        $tenant->dropDatabase();

        // Xóa tenant record
        return $tenant->delete();
    }

    /**
     * Làm mới cache tenant
     */
    public function clearTenantCache(?string $domain = null): void
    {
        if ($domain) {
            Cache::forget('current_tenant_' . $domain);
        } else {
            Cache::forget('current_tenant_' . request()->getHost());
        }
    }
}

