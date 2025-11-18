<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TenantService;
use App\Models\Tenant;

class TenantDelete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:delete
                            {tenant : ID hoặc domain của tenant}
                            {--force : Xóa database luôn (mặc định chỉ soft delete)}
                            {--drop-db : Xóa database khi xóa tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xóa tenant (soft delete hoặc hard delete)';

    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        parent::__construct();
        $this->tenantService = $tenantService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantId = $this->argument('tenant');

        $tenant = Tenant::withTrashed()
            ->where('id', $tenantId)
            ->orWhere('domain', $tenantId)
            ->first();

        if (!$tenant) {
            $this->error("Không tìm thấy tenant với ID hoặc domain: {$tenantId}");
            return 1;
        }

        if ($this->option('force')) {
            // Hard delete
            if (!$this->confirm("⚠️  Bạn có chắc chắn muốn XÓA VĨNH VIỄN tenant '{$tenant->name}'? Hành động này không thể hoàn tác!", false)) {
                $this->info("Đã hủy.");
                return 0;
            }

            if ($this->option('drop-db')) {
                $this->info("Đang xóa database: {$tenant->database}...");
                $tenant->dropDatabase();
            }

            $tenant->forceDelete();
            $this->info("✅ Đã xóa vĩnh viễn tenant: {$tenant->name}");
        } else {
            // Soft delete
            if ($tenant->trashed()) {
                $this->warn("Tenant này đã bị xóa trước đó!");
                return 0;
            }

            if (!$this->confirm("Bạn có chắc chắn muốn xóa tenant '{$tenant->name}'?", false)) {
                $this->info("Đã hủy.");
                return 0;
            }

            $tenant->delete();
            $this->info("✅ Đã xóa tenant: {$tenant->name} (soft delete)");
        }

        // Xóa cache
        $this->tenantService->clearTenantCache($tenant->domain);

        return 0;
    }
}
