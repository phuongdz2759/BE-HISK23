<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;

class TenantMigrate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:migrate
                            {tenant? : ID hoặc domain của tenant (để trống sẽ migrate tất cả)}
                            {--fresh : Drop tất cả tables và chạy lại migrations}
                            {--seed : Chạy seeders sau khi migrate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Chạy migrations cho tenant(s)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantId = $this->argument('tenant');

        if ($tenantId) {
            // Migrate cho 1 tenant cụ thể
            $tenant = Tenant::where('id', $tenantId)
                ->orWhere('domain', $tenantId)
                ->first();

            if (!$tenant) {
                $this->error("Không tìm thấy tenant với ID hoặc domain: {$tenantId}");
                return 1;
            }

            $this->migrateTenant($tenant);
        } else {
            // Migrate cho tất cả tenants
            $tenants = Tenant::where('is_active', true)->get();

            if ($tenants->isEmpty()) {
                $this->warn("Không có tenant nào để migrate!");
                return 0;
            }

            $this->info("Đang migrate cho {$tenants->count()} tenant(s)...");

            foreach ($tenants as $tenant) {
                $this->migrateTenant($tenant);
            }
        }

        return 0;
    }

    protected function migrateTenant(Tenant $tenant)
    {
        $this->info("Đang migrate cho tenant: {$tenant->name} ({$tenant->domain})...");

        $tenant->configureConnection();

        try {
            if ($this->option('fresh')) {
                $this->call('migrate:fresh', [
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
            } else {
                $this->call('migrate', [
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
            }

            $this->info("✅ Migrate thành công cho tenant: {$tenant->name}");

            if ($this->option('seed')) {
                $this->call('tenant:seed', ['tenant' => $tenant->id]);
            }
        } catch (\Exception $e) {
            $this->error("❌ Lỗi khi migrate tenant {$tenant->name}: " . $e->getMessage());
        }
    }
}
