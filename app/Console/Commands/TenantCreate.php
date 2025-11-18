<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TenantService;
use App\Models\Tenant;

class TenantCreate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create
                            {name : Tên tenant (ví dụ: Phòng khám ABC)}
                            {domain : Domain hoặc subdomain (ví dụ: abc)}
                            {--database= : Tên database (mặc định: phongkham_{domain})}
                            {--host= : Database host (mặc định từ .env)}
                            {--port= : Database port (mặc định từ .env)}
                            {--username= : Database username (mặc định từ .env)}
                            {--password= : Database password (mặc định từ .env)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tạo tenant mới với database riêng';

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
        $name = $this->argument('name');
        $domain = $this->argument('domain');
        $database = $this->option('database') ?: 'phongkham_' . strtolower($domain);

        // Kiểm tra tenant đã tồn tại chưa
        if (Tenant::where('domain', $domain)->exists()) {
            $this->error("Tenant với domain '{$domain}' đã tồn tại!");
            return 1;
        }

        if (Tenant::where('database', $database)->exists()) {
            $this->error("Database '{$database}' đã được sử dụng!");
            return 1;
        }

        $this->info("Đang tạo tenant: {$name} ({$domain})...");

        try {
            $tenant = $this->tenantService->createTenant([
                'name' => $name,
                'domain' => $domain,
                'database' => $database,
                'db_host' => $this->option('host') ?: env('DB_HOST', '127.0.0.1'),
                'db_port' => $this->option('port') ?: env('DB_PORT', '3306'),
                'db_username' => $this->option('username') ?: env('DB_USERNAME', 'root'),
                'db_password' => $this->option('password') ?: env('DB_PASSWORD', ''),
            ]);

            $this->info("✅ Tenant đã được tạo thành công!");
            $this->table(
                ['ID', 'Name', 'Domain', 'Database', 'Status'],
                [[$tenant->id, $tenant->name, $tenant->domain, $tenant->database, $tenant->is_active ? 'Active' : 'Inactive']]
            );

            // Hỏi có muốn chạy seeders không
            if ($this->confirm('Bạn có muốn chạy seeders cho tenant này không?', true)) {
                $this->call('tenant:seed', ['tenant' => $tenant->id]);
            }

            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Lỗi khi tạo tenant: " . $e->getMessage());
            return 1;
        }
    }
}
