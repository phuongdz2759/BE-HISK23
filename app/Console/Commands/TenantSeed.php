<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;

class TenantSeed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:seed
                            {tenant? : ID hoặc domain của tenant (để trống sẽ seed tất cả)}
                            {--class= : Tên seeder class cụ thể}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Chạy seeders cho tenant(s)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantId = $this->argument('tenant');

        if ($tenantId) {
            // Seed cho 1 tenant cụ thể
            $tenant = Tenant::where('id', $tenantId)
                ->orWhere('domain', $tenantId)
                ->first();

            if (!$tenant) {
                $this->error("Không tìm thấy tenant với ID hoặc domain: {$tenantId}");
                return 1;
            }

            $this->seedTenant($tenant);
        } else {
            // Seed cho tất cả tenants
            $tenants = Tenant::where('is_active', true)->get();

            if ($tenants->isEmpty()) {
                $this->warn("Không có tenant nào để seed!");
                return 0;
            }

            $this->info("Đang seed cho {$tenants->count()} tenant(s)...");

            foreach ($tenants as $tenant) {
                $this->seedTenant($tenant);
            }
        }

        return 0;
    }

    protected function seedTenant(Tenant $tenant)
    {
        $this->info("Đang seed cho tenant: {$tenant->name} ({$tenant->domain})...");

        $tenant->configureConnection();

        try {
            $seederClass = $this->option('class');

            if ($seederClass) {
                $this->call('db:seed', [
                    '--database' => 'tenant',
                    '--class' => $seederClass,
                    '--force' => true,
                ]);
            } else {
                $this->call('db:seed', [
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
            }

            $this->info("✅ Seed thành công cho tenant: {$tenant->name}");
        } catch (\Exception $e) {
            $this->error("❌ Lỗi khi seed tenant {$tenant->name}: " . $e->getMessage());
        }
    }
}
