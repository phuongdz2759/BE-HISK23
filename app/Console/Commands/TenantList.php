<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;

class TenantList extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:list';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Liệt kê tất cả tenants';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenants = Tenant::withTrashed()->get();

        if ($tenants->isEmpty()) {
            $this->warn("Chưa có tenant nào!");
            return 0;
        }

        $data = $tenants->map(function ($tenant) {
            return [
                $tenant->id,
                $tenant->name,
                $tenant->domain,
                $tenant->database,
                $tenant->is_active ? '✅ Active' : '❌ Inactive',
                $tenant->deleted_at ? '🗑️ Deleted' : '✅ Active',
                $tenant->created_at->format('Y-m-d H:i:s'),
            ];
        })->toArray();

        $this->table(
            ['ID', 'Name', 'Domain', 'Database', 'Status', 'Deleted', 'Created At'],
            $data
        );

        $this->info("Tổng cộng: {$tenants->count()} tenant(s)");

        return 0;
    }
}
