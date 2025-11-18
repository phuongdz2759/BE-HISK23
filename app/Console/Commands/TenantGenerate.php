<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TenantService;
use App\Models\Tenant;

class TenantGenerate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:generate
                            {--count=20 : Số lượng tenant cần tạo}
                            {--migrate : Chạy migrations sau khi tạo}
                            {--seed : Chạy seeders sau khi tạo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tạo nhiều tenant với domain dạng số ngẫu nhiên (ví dụ: 3096-6229-75669)';

    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        parent::__construct();
        $this->tenantService = $tenantService;
    }

    /**
     * Generate random domain in format: XXXX-XXXX-XXXXX
     */
    protected function generateRandomDomain(): string
    {
        $part1 = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $part2 = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $part3 = str_pad(rand(10000, 99999), 5, '0', STR_PAD_LEFT);

        return "{$part1}-{$part2}-{$part3}";
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $runMigrate = $this->option('migrate');
        $runSeed = $this->option('seed');

        if ($count <= 0) {
            $this->error("Số lượng tenant phải lớn hơn 0!");
            return 1;
        }

        $this->info("Đang tạo {$count} tenant(s)...");
        $this->newLine();

        $created = 0;
        $failed = 0;
        $domains = [];

        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        for ($i = 1; $i <= $count; $i++) {
            try {
                // Tạo domain ngẫu nhiên và đảm bảo không trùng
                do {
                    $domain = $this->generateRandomDomain();
                } while (Tenant::where('domain', $domain)->exists() || in_array($domain, $domains));

                $domains[] = $domain;
                $database = 'phongkham_' . str_replace('-', '_', $domain);
                $name = "Phòng khám {$domain}";

                // Kiểm tra database đã tồn tại chưa
                if (Tenant::where('database', $database)->exists()) {
                    $database = $database . '_' . time() . '_' . $i;
                }

                $tenant = $this->tenantService->createTenant([
                    'name' => $name,
                    'domain' => $domain,
                    'database' => $database,
                ]);

                $created++;

                // Chạy migrations nếu được yêu cầu
                if ($runMigrate) {
                    $tenant->runMigrations();
                }

                // Chạy seeders nếu được yêu cầu
                if ($runSeed) {
                    $tenant->runSeeders();
                }
            } catch (\Exception $e) {
                $failed++;
                $this->newLine();
                $this->error("Lỗi khi tạo tenant {$i}: " . $e->getMessage());
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Hiển thị kết quả
        $this->info("✅ Hoàn thành!");
        $this->table(
            ['Thành công', 'Thất bại', 'Tổng cộng'],
            [[$created, $failed, $count]]
        );

        if ($created > 0) {
            $this->newLine();
            $this->info("Danh sách domain đã tạo:");
            $this->table(
                ['STT', 'Domain', 'Database', 'Name'],
                collect($domains)->map(function ($domain, $index) {
                    $tenant = Tenant::where('domain', $domain)->first();
                    return [
                        $index + 1,
                        $domain,
                        $tenant ? $tenant->database : 'N/A',
                        $tenant ? $tenant->name : 'N/A',
                    ];
                })->toArray()
            );
        }

        if ($failed > 0) {
            return 1;
        }

        return 0;
    }
}
